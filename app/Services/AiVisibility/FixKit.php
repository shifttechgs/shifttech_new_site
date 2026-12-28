<?php

namespace App\Services\AiVisibility;

use App\Models\AiVisibilityCheck;

/**
 * The fix kit on an AI visibility report: the actual text and code that fix what did not pass,
 * filled in with the business's details, ready to paste or to send to a developer.
 *
 * Built when the report is shown (not stored), from the saved scan and the business details, so a
 * correction ("not right? change it") updates it too. An item appears only when a check it fixes
 * did not pass. Anything we could not know is left as a clearly marked [PLACEHOLDER].
 *
 * Each item: key, title, fixes (check keys), kind (text | html | code), lang, content, where, note.
 */
class FixKit
{
    private const GENERIC_TYPES = ['LocalBusiness', 'Organization', 'Corporation', 'WebSite', 'WebPage', 'FAQPage', 'Person',
        'ImageObject', 'BreadcrumbList', 'ListItem', 'Question', 'Answer', 'PostalAddress', 'GeoCoordinates', 'SearchAction',
        'AggregateRating', 'Review', 'Rating', 'OpeningHoursSpecification', 'ContactPoint', 'Offer', 'Place', 'SiteNavigationElement',
        'ReadAction', 'EntryPoint', 'PropertyValueSpecification', 'Thing', 'CreativeWork', 'Brand', 'ProfessionalService'];

    public static function for(AiVisibilityCheck $check): array
    {
        $r = $check->result;
        $status = fn (string $k) => $r['checks'][$k]['status'] ?? 'fail';
        $open = fn (string ...$keys) => (bool) array_filter($keys, fn ($k) => $status($k) !== 'pass');
        $page = $r['page'] ?? [];
        $where = self::where($page['platform'] ?? null);

        $name = $check->business_name ?: '[YOUR BUSINESS NAME]';
        $service = $check->serviceWords();
        $Service = $service ? self::ucfirst($service) : '[WHAT YOU DO]';
        $serviceText = $service ?: '[what you do]';
        // a country alone ("South Africa") is not a place a customer searches near: treat it as unknown
        $areaParts = array_values(array_filter(array_map('trim', explode(',', (string) $check->area)),
            fn ($p) => $p !== '' && ! in_array(mb_strtolower($p), ['south africa', 'za', 'rsa'], true)));
        $area = $areaParts ? implode(', ', $areaParts) : '[YOUR SUBURB OR CITY]';
        $phone = $page['phone'] ?? null;
        $url = rtrim($check->url, '/') . '/';

        $items = [];

        // ---- the page title
        if ($open('title_service', 'name_on_page')) {
            $t = "{$Service} in {$area} | {$name}";
            if (mb_strlen($t) > 60 && count($areaParts) > 1) $t = "{$Service} in {$areaParts[0]} | {$name}";
            $items[] = ['key' => 'title', 'title' => 'Your homepage title', 'fixes' => ['title_service', 'name_on_page'], 'kind' => 'text', 'lang' => 'text',
                'content' => $t, 'where' => $where['title'],
                'note' => 'What you do, where, then your name. Keep it under 60 characters so it is not cut off.'];
        }

        // ---- the page summary
        if ($open('meta_description')) {
            $d = "{$name} offers {$serviceText} in {$area}. " . ($phone ? "Call {$phone} for a quote." : 'Get in touch for a free quote.');
            $items[] = ['key' => 'description', 'title' => 'Your page summary (meta description)', 'fixes' => ['meta_description'], 'kind' => 'text', 'lang' => 'text',
                'content' => $d, 'where' => $where['description'],
                'note' => 'Between 120 and 160 characters works best. Add what makes you different if there is room.'];
        }

        // ---- the main heading
        if ($open('h1_service')) {
            $items[] = ['key' => 'h1', 'title' => 'Your main heading', 'fixes' => ['h1_service'], 'kind' => 'text', 'lang' => 'text',
                'content' => "{$Service} in {$area}", 'where' => $where['h1'],
                'note' => 'Use it as the one big heading at the top of your homepage. Your slogan can sit underneath it.'];
        }

        // ---- where you work, in words
        if ($open('area_on_page')) {
            $list = count($areaParts) > 1 ? implode(' and ', [implode(', ', array_slice($areaParts, 0, -1)), end($areaParts)]) : $area;
            $items[] = ['key' => 'area', 'title' => 'A line that says where you work', 'fixes' => ['area_on_page'], 'kind' => 'text', 'lang' => 'text',
                'content' => "We work across {$list} and the surrounding areas. [ADD THE SUBURBS YOU COVER MOST, FOR EXAMPLE: Milnerton, Table View, Parklands]",
                'where' => 'On your homepage, near the top or in the footer, as normal text (not only in a map or an image).',
                'note' => 'Name real suburbs. "Near me" questions are answered with places, so spell them out.'];
        }

        // ---- a tappable phone number
        if ($open('phone') && $phone) {
            $intl = self::intl($phone);
            $items[] = ['key' => 'phone', 'title' => 'Your phone number as a tappable link', 'fixes' => ['phone'], 'kind' => 'code', 'lang' => 'html',
                'content' => '<a href="tel:' . $intl . '">' . $phone . '</a>', 'where' => $where['html'],
                'note' => 'On a phone, one tap starts the call.'];
        }

        // ---- LocalBusiness structured data
        if ($open('local_schema', 'org_schema', 'same_as')) {
            $type = collect($page['types'] ?? [])->first(fn ($t) => ! in_array($t, self::GENERIC_TYPES, true)) ?? 'LocalBusiness';
            $ld = array_filter([
                '@context'   => 'https://schema.org',
                '@type'      => $type,
                'name'       => $name,
                'url'        => $url,
                'telephone'  => $phone ? self::intl($phone) : '[YOUR PHONE NUMBER]',
                'email'      => $page['email'] ?? null,
                'address'    => array_filter([
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => '[YOUR STREET ADDRESS, OR DELETE THIS LINE IF YOU WORK FROM HOME]',
                    'addressLocality' => $areaParts[0] ?? '[YOUR SUBURB OR CITY]',
                    'addressRegion'   => $areaParts[1] ?? null,
                    'addressCountry'  => 'ZA',
                ]),
                'areaServed' => $areaParts ?: ['[THE AREAS YOU SERVE]'],
                'sameAs'     => ($page['profiles'] ?? []) ?: ['[LINK TO YOUR GOOGLE BUSINESS PROFILE]', '[LINK TO YOUR FACEBOOK OR LINKEDIN PAGE]'],
            ]);
            $items[] = ['key' => 'localbusiness', 'title' => 'Business details for machines (LocalBusiness)', 'fixes' => ['local_schema', 'org_schema', 'same_as'], 'kind' => 'code', 'lang' => 'html',
                'content' => self::script($ld), 'where' => $where['head'],
                'note' => 'Replace anything in [BRACKETS] before you publish, and make the details match your Google Business Profile exactly.'];
        }

        // ---- FAQ structured data: from the questions on the page, or a starter set
        if ($open('faq_schema', 'question_headings')) {
            $qa = $page['qa'] ?? [];
            $fromPage = (bool) $qa;
            if (! $fromPage) {
                $qa = [
                    ['q' => 'How much does it cost?', 'a' => '[YOUR ANSWER: A PRICE RANGE, OR WHAT THE PRICE DEPENDS ON]'],
                    ['q' => 'Which areas do you cover?', 'a' => "[YOUR ANSWER, FOR EXAMPLE: We cover {$area} and the surrounding suburbs.]"],
                    ['q' => 'How quickly can you help?', 'a' => '[YOUR ANSWER: YOUR USUAL WAITING TIME]'],
                ];
            }
            $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($p) => [
                '@type' => 'Question', 'name' => $p['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $p['a']],
            ], $qa)];
            $items[] = ['key' => 'faq', 'title' => 'Your questions and answers for machines (FAQ)', 'fixes' => ['faq_schema', 'question_headings'], 'kind' => 'code', 'lang' => 'html',
                'content' => self::script($ld), 'where' => $where['head'],
                'note' => $fromPage
                    ? 'Built from the questions already on your homepage. The answers must match the text on the page.'
                    : 'These are starter questions. Put the same questions and answers on your page as visible text too, then replace every [ANSWER] here to match.'];
        }

        // ---- robots.txt: let the blocked AI crawlers in
        $blocked = array_keys(array_filter($r['crawlers'] ?? [], fn ($ok) => ! $ok));
        if ($blocked) {
            $items[] = ['key' => 'robots', 'title' => 'Let the AI crawlers in (robots.txt)', 'fixes' => ['ai_crawlers'], 'kind' => 'code', 'lang' => 'text',
                'content' => implode("\n\n", array_map(fn ($b) => "User-agent: {$b}\nAllow: /", $blocked)),
                'where' => 'Add these lines to the robots.txt file at ' . $url . 'robots.txt, and remove any "Disallow: /" lines for these crawlers.',
                'note' => 'This only lets them read your site. It does not let anyone change it.'];
        }

        // ---- llms.txt
        if ($open('llms_txt')) {
            $lines = ["# {$name}", '', "> {$name} offers {$serviceText} in {$area}.", '', '## Contact', '', "- Website: {$url}"];
            if ($phone) $lines[] = "- Phone: {$phone}";
            if (! empty($page['email'])) $lines[] = "- Email: {$page['email']}";
            $menu = $page['menu'] ?? [];
            if ($menu) {
                array_push($lines, '', '## Key pages', '');
                foreach ($menu as $m) $lines[] = "- [{$m['text']}]({$m['url']})";
            }
            $items[] = ['key' => 'llms', 'title' => 'A plain summary for AI tools (llms.txt)', 'fixes' => ['llms_txt'], 'kind' => 'code', 'lang' => 'text',
                'content' => implode("\n", $lines),
                'where' => 'Save it as a file called llms.txt at the root of your site, so it opens at ' . $url . 'llms.txt.',
                'note' => 'A small help, not a trick. Add a line or two about what makes you different.'];
        }

        return $items;
    }

    /** where to paste things, in the words of the visitor's website builder when we know it */
    private static function where(?string $platform): array
    {
        $head = 'In the <head> of your homepage.';
        return match ($platform) {
            'WordPress' => [
                'title' => 'WordPress: edit your homepage, then the SEO title in Yoast or Rank Math (under the editor).',
                'description' => 'WordPress: edit your homepage, then the meta description in Yoast or Rank Math.',
                'h1' => 'WordPress: edit your homepage and make this the first heading block (Heading 1).',
                'html' => 'WordPress: in the header or footer, using a Custom HTML block.',
                'head' => $head . ' On WordPress, a free plugin like WPCode adds it: Code Snippets, Add Snippet, HTML, "Site Wide Header".',
            ],
            'Wix' => [
                'title' => 'Wix: Pages menu, your homepage, SEO basics, Title tag.',
                'description' => 'Wix: Pages menu, your homepage, SEO basics, Meta description.',
                'h1' => 'Wix: edit the top text box on your homepage and set its style to Heading 1.',
                'html' => 'Wix: Add, Embed code, Embed HTML.',
                'head' => $head . ' On Wix: Settings, Custom code, Add code, "Head", load on your homepage.',
            ],
            'Squarespace' => [
                'title' => 'Squarespace: Pages, the homepage gear icon, SEO, SEO title.',
                'description' => 'Squarespace: Pages, the homepage gear icon, SEO, SEO description.',
                'h1' => 'Squarespace: edit the top text block on your homepage and set it to Heading 1.',
                'html' => 'Squarespace: add a Code block where you want the number.',
                'head' => $head . ' On Squarespace: Pages, the homepage gear icon, Advanced, Page header code injection.',
            ],
            default => [
                'title' => "In your website builder's SEO settings for the homepage (often called SEO title or title tag).",
                'description' => "In your website builder's SEO settings for the homepage (often called meta description).",
                'h1' => 'As the one main heading (Heading 1) at the top of your homepage.',
                'html' => 'In your site header or footer, wherever your phone number is shown now.',
                'head' => $head . ' Most website builders have a "custom code" or "header code" setting; a developer can add it in minutes.',
            ],
        };
    }

    private static function script(array $ld): string
    {
        return "<script type=\"application/ld+json\">\n" . json_encode($ld, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n</script>";
    }

    /** "021 555 0123" -> "+27215550123" */
    public static function intl(string $phone): string
    {
        $d = preg_replace('/[^\d+]/', '', $phone);
        if (str_starts_with($d, '+')) return $d;
        if (str_starts_with($d, '27')) return '+' . $d;
        if (str_starts_with($d, '0')) return '+27' . substr($d, 1);

        return $d;
    }

    private static function ucfirst(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
    }
}
