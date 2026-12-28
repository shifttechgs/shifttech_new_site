<?php

namespace App\Services\AiVisibility;

use DOMDocument;
use DOMXPath;

/**
 * Phase 1 of the AI visibility check: reads a business's homepage, robots.txt, sitemap.xml and
 * llms.txt and scores them in the six areas of config/ai-visibility-check.php.
 *
 * scan() does the fetching (through SafeFetcher) and hands the pages to analyse(), which does
 * no I/O, so the checks can be tested against fixture HTML.
 *
 * The result stores statuses and short details only; labels, reasons and fixes are read from
 * the config when the result is shown, so rewording a fix updates old results too.
 */
class SiteScanner
{
    private const STATUS_POINTS = ['pass' => 1.0, 'warn' => 0.5, 'fail' => 0.0];

    // schema.org types that describe a local business (LocalBusiness and its common subtypes)
    private const LOCAL_TYPES = ['LocalBusiness', 'ProfessionalService', 'HomeAndConstructionBusiness', 'Plumber', 'Electrician',
        'GeneralContractor', 'RoofingContractor', 'HVACBusiness', 'Locksmith', 'MovingCompany', 'HousePainter', 'Dentist',
        'MedicalBusiness', 'MedicalClinic', 'Physician', 'Restaurant', 'FoodEstablishment', 'CafeOrCoffeeShop', 'Store',
        'AutoRepair', 'AutomotiveBusiness', 'BeautySalon', 'HairSalon', 'HealthAndBeautyBusiness', 'DaySpa', 'LegalService',
        'Attorney', 'AccountingService', 'FinancialService', 'RealEstateAgent', 'ChildCare', 'Preschool', 'EducationalOrganization',
        'SportsActivityLocation', 'ExerciseGym', 'LodgingBusiness', 'Hotel', 'TravelAgency', 'EntertainmentBusiness',
        'EmploymentAgency', 'InsuranceAgency', 'VeterinaryCare', 'CleaningService', 'DryCleaningOrLaundry', 'SelfStorage'];

    private const ORG_TYPES = ['Organization', 'Corporation', 'NGO', 'OnlineBusiness', 'OnlineStore'];

    private const STOPWORDS = ['and', 'the', 'for', 'with', 'services', 'service', 'company', 'best', 'near', 'local', 'my', 'a', 'an', 'of', 'in'];

    public function __construct(private SafeFetcher $fetcher) {}

    /**
     * @param array{name?: ?string, service?: ?string, area?: ?string} $in the visitor's corrections, if any
     * @return array{ok: bool, error?: string, url?: string, identity?: array, checks?: array, areas?: array, score?: int, fixes?: array, crawlers?: array}
     */
    public function scan(string $url, array $in = []): array
    {
        $home = $this->fetcher->fetch($url);
        if (! $home['ok']) {
            return ['ok' => false, 'error' => $home['error'] ?: 'We could not open that page.'];
        }
        if (! str_contains(strtolower($home['headers']['content-type'] ?? 'text/html'), 'html')) {
            return ['ok' => false, 'error' => 'That address does not lead to a web page.'];
        }

        $origin = $this->origin($home['url']);
        $robots = $this->fetcher->fetch($origin . '/robots.txt');
        $sitemap = $this->fetcher->fetch($origin . '/sitemap.xml');
        $llms = $this->fetcher->fetch($origin . '/llms.txt');

        return $this->analyse(
            ['url' => $home['url'], 'html' => $home['body'], 'headers' => $home['headers']],
            [
                'robots'  => $robots['ok'] ? $robots['body'] : null,
                'sitemap' => $sitemap['ok'] ? $sitemap['body'] : null,
                'llms'    => $llms['ok'] && ! str_contains(strtolower($llms['headers']['content-type'] ?? ''), 'html') ? $llms['body'] : null,
            ],
            $in,
        );
    }

    /**
     * @param array{url: string, html: string, headers: array} $home
     * @param array{robots: ?string, sitemap: ?string, llms: ?string} $files
     * @param array{name?: ?string, service?: ?string, area?: ?string} $in the visitor's corrections; anything not
     *        given is read from the page (identify()), and the checks grade whether it could be
     */
    public function analyse(array $home, array $files, array $in = []): array
    {
        $cfg = config('ai-visibility-check');
        $doc = $this->dom($home['html']);
        $xp = new DOMXPath($doc);

        $title = trim($this->text($xp, '//title'));
        $h1s = $this->texts($xp, '//h1');
        $heads = $this->texts($xp, '//h2|//h3|//h4');
        $metaDesc = trim((string) $this->attr($xp, '//meta[translate(@name,"DESCRIPTION","description")="description"]', 'content'));
        $metaRobots = strtolower((string) $this->attr($xp, '//meta[translate(@name,"ROBOTS","robots")="robots"]', 'content'));
        $links = array_map(fn ($a) => trim($a->getAttribute('href')), iterator_to_array($xp->query('//a[@href]')));
        $body = $this->visibleText($doc);
        $words = str_word_count($body);
        $nodes = $this->jsonLd($xp);
        $types = array_merge(...array_map(fn ($n) => $n['@type'], $nodes ?: [['@type' => []]]));

        $local = array_values(array_filter($nodes, fn ($n) => array_intersect($n['@type'], self::LOCAL_TYPES)));
        $orgs = array_values(array_filter($nodes, fn ($n) => array_intersect($n['@type'], array_merge(self::ORG_TYPES, self::LOCAL_TYPES))));
        $crawlers = $this->crawlers($files['robots'], array_keys($cfg['crawlers']));
        $ogSite = trim((string) $this->attr($xp, '//meta[@property="og:site_name"]', 'content'));
        $id = $this->identify($nodes, $local, $orgs, $title, $h1s, $metaDesc, $ogSite, (string) parse_url($home['url'], PHP_URL_HOST), $in);
        [$name, $service, $area] = [$id['name']['value'], $id['service']['value'], $id['area']['value']];

        $c = [];

        // ---- technology ----
        $c['https'] = str_starts_with(strtolower($home['url']), 'https://')
            ? ['pass', 'Your site loads over HTTPS.'] : ['fail', 'Your site loads over plain http://.'];

        $noindex = str_contains($metaRobots, 'noindex') || str_contains(strtolower($home['headers']['x-robots-tag'] ?? ''), 'noindex');
        $c['indexable'] = $noindex ? ['fail', 'Your homepage tells search engines not to list it (noindex).'] : ['pass', 'Search engines may list your homepage.'];

        $blocked = array_keys(array_filter($crawlers, fn ($ok) => ! $ok));
        $c['ai_crawlers'] = match (true) {
            $files['robots'] === null => ['pass', 'No robots.txt found, so nothing blocks AI crawlers.'],
            ! $blocked => ['pass', 'robots.txt lets all six AI crawlers in.'],
            count($blocked) === count($crawlers) => ['fail', 'robots.txt blocks every AI crawler we checked.'],
            default => ['warn', 'robots.txt blocks ' . implode(', ', $blocked) . '.'],
        };

        $hasSitemap = ($files['sitemap'] !== null && preg_match('/<(urlset|sitemapindex)\b/i', $files['sitemap']))
            || ($files['robots'] !== null && preg_match('/^\s*sitemap\s*:/im', $files['robots']));
        $c['sitemap'] = $hasSitemap ? ['pass', 'A sitemap was found.'] : ['fail', 'No sitemap found at /sitemap.xml or in robots.txt.'];

        // ---- relevance ----
        $c['title_service'] = match (true) {
            $title === '' => ['fail', 'Your homepage has no page title.'],
            $service === null => ['fail', 'We could not tell what you do from your page title.'],
            default => match ($this->mentions($title, $service)) {
                'all' => ['pass', 'Your page title says what you do: ' . $service . '.'],
                'some' => ['warn', 'Your page title only partly says what you do (' . $service . ').'],
                default => ['fail', 'Your page title does not say what you do (' . $service . ').'],
            },
        };

        $h1 = implode(' ', $h1s);
        $c['h1_service'] = match (true) {
            ! $h1s => ['fail', 'Your homepage has no main heading (H1).'],
            $service !== null && $this->mentions($h1, $service) !== 'none' => ['pass', 'Your main heading says what you do.'],
            default => ['warn', 'Your main heading does not say what you do.'],
        };

        $c['text_content'] = match (true) {
            $words >= 300 => ['pass', "About {$words} words of readable text."],
            $words >= 100 => ['warn', "Only about {$words} words of readable text."],
            default => ['fail', "Only about {$words} words of readable text. Most of the page may be images or scripts."],
        };

        // ---- answers ----
        $questions = array_filter($heads, fn ($h) => str_ends_with(trim($h), '?')
            || preg_match('/^(how|what|why|when|where|who|which|can|do|does|is|are|should|will)\b/i', trim($h)));
        $c['question_headings'] = match (true) {
            count($questions) >= 2 => ['pass', count($questions) . ' headings answer questions.'],
            count($questions) === 1 || stripos($body, 'frequently asked') !== false => ['warn', 'Only one question is answered on the page.'],
            default => ['fail', 'No headings answer customer questions.'],
        };
        $c['faq_schema'] = in_array('FAQPage', $types, true) ? ['pass', 'FAQ structured data found.'] : ['fail', 'No FAQ structured data found.'];

        // ---- proof ----
        $reviewish = preg_match('/testimonial|what (our )?(clients|customers) say|google reviews?|\breviews?\b|★|\b5[- ]star/i', $body)
            || $xp->query('//*[contains(translate(@class,"TESTIMONIALREVIEW","testimonialreview"),"testimonial") or contains(translate(@class,"TESTIMONIALREVIEW","testimonialreview"),"review")]')->length > 0;
        $c['testimonials'] = $reviewish ? ['pass', 'Reviews or testimonials appear on the page.'] : ['fail', 'No reviews or testimonials found on the homepage.'];

        $rated = array_intersect(['AggregateRating', 'Review'], $types) || str_contains($home['html'], '"aggregateRating"');
        $c['rating_schema'] = $rated ? ['pass', 'Review structured data found.'] : ['fail', 'No review structured data found.'];

        $work = array_filter($links, fn ($h) => preg_match('#(^|/)(our-?)?(work|portfolio|projects?|case-?stud(y|ies)|gallery|clients)(/|$|\?|\#)#i', parse_url($h, PHP_URL_PATH) ?? ''));
        $c['work_links'] = $work ? ['pass', 'The homepage links to your work.'] : ['fail', 'No link to projects, a gallery or case studies.'];

        // ---- area ----
        $areaParts = array_values(array_filter(array_map('trim', preg_split('/[,\/]+/', (string) $area))));
        $areaFound = array_filter($areaParts, fn ($p) => stripos($body . ' ' . $title, $p) !== false);
        $c['area_on_page'] = match (true) {
            $area === null => ['fail', 'We could not tell which town or suburb you work in from your homepage.'],
            $areaParts && count($areaFound) === count($areaParts) => ['pass', $area . ' is mentioned on the page.'],
            (bool) $areaFound => ['warn', 'Only part of "' . $area . '" is mentioned on the page.'],
            default => ['fail', $area . ' is not mentioned on the homepage.'],
        };

        $tel = array_filter($links, fn ($h) => str_starts_with(strtolower($h), 'tel:'));
        $c['phone'] = match (true) {
            (bool) $tel => ['pass', 'A tappable phone number is on the page.'],
            (bool) preg_match('/(\+27|\b0)[\s-]?\(?\d{2}\)?[\s-]?\d{3}[\s-]?\d{4}\b/', $body) => ['warn', 'A phone number is shown, but it is not tappable.'],
            default => ['fail', 'No phone number found on the homepage.'],
        };

        $placed = fn ($n) => ! empty($n['address']) || ! empty($n['areaServed']) || ! empty($n['geo']);
        $c['local_schema'] = match (true) {
            (bool) array_filter($local, $placed) => ['pass', 'LocalBusiness structured data with your location found.'],
            (bool) $local => ['warn', 'LocalBusiness structured data found, but without an address or service area.'],
            (bool) array_filter($orgs, $placed) => ['warn', 'Your location is marked up, but not as a local business.'],
            default => ['fail', 'No structured data says where you work.'],
        };

        // ---- clarity ----
        $named = array_values(array_filter($orgs, fn ($n) => is_string($n['name'] ?? null) && trim($n['name']) !== ''));
        $c['org_schema'] = match (true) {
            (bool) $named => ['pass', 'Business structured data found, naming "' . $this->clip($named[0]['name']) . '".'],
            (bool) $orgs => ['warn', 'Business structured data found, but without your name.'],
            default => ['fail', 'No structured data identifies your business.'],
        };

        $nameHay = $this->norm($title . ' ' . $body . ' ' . implode(' ', array_map(fn ($n) => is_string($n['name'] ?? null) ? $n['name'] : '', $nodes)));
        $nameNorm = $this->norm((string) $name);
        $c['name_on_page'] = match (true) {
            $name === null => ['fail', 'We could not find your business name on your homepage.'],
            $nameNorm !== '' && str_contains($this->norm($title), $nameNorm) => ['pass', 'Your business name is in the page title.'],
            $nameNorm !== '' && str_contains($nameHay, $nameNorm) => ['warn', 'Your business name is on the page, but not in the page title.'],
            default => ['fail', 'We could not find "' . $name . '" on your homepage.'],
        };

        $len = mb_strlen($metaDesc);
        $c['meta_description'] = match (true) {
            $len === 0 => ['fail', 'No page summary (meta description).'],
            $len < 50 => ['warn', "The page summary is only {$len} characters."],
            $len > 170 => ['warn', "The page summary is {$len} characters, so it gets cut off."],
            default => ['pass', "A clear {$len}-character page summary."],
        };

        $sameAs = array_filter($nodes, fn ($n) => ! empty($n['sameAs']));
        $profiles = array_filter($links, fn ($h) => preg_match('#^https?://([a-z0-9-]+\.)*(facebook\.com|linkedin\.com|instagram\.com|x\.com|twitter\.com|youtube\.com|tiktok\.com|g\.page|maps\.app\.goo\.gl|google\.com/maps)#i', $h));
        $c['same_as'] = match (true) {
            $sameAs && $profiles => ['pass', 'Linked to your profiles, on the page and in structured data.'],
            $sameAs || $profiles => ['warn', $profiles ? 'Profile links on the page, but not in structured data.' : 'Profiles in structured data, but no links on the page.'],
            default => ['fail', 'No links to your business profiles.'],
        };

        $c['llms_txt'] = $files['llms'] !== null && trim($files['llms']) !== ''
            ? ['pass', 'An llms.txt file was found.'] : ['warn', 'No llms.txt file.'];

        // ---- scores ----
        $checks = [];
        $areas = array_fill_keys(array_keys($cfg['areas']), ['got' => 0.0, 'max' => 0.0]);
        $got = $max = 0.0;

        foreach ($cfg['checks'] as $key => $def) {
            [$status, $detail] = $c[$key];
            $checks[$key] = ['status' => $status, 'detail' => $detail];
            $points = self::STATUS_POINTS[$status] * $def['weight'];
            $areas[$def['area']]['got'] += $points;
            $areas[$def['area']]['max'] += $def['weight'];
            $got += $points;
            $max += $def['weight'];
        }

        $areaScores = array_map(fn ($a) => $a['max'] > 0 ? (int) round(100 * $a['got'] / $a['max']) : 0, $areas);

        // the first fixes: what did not pass, heaviest first, a missing check before a partial one
        $fixes = collect($checks)
            ->filter(fn ($r) => $r['status'] !== 'pass')
            ->sortBy(fn ($r, $k) => [-$cfg['checks'][$k]['weight'], $r['status'] === 'fail' ? 0 : 1])
            ->keys()->values()->all();

        return [
            'ok'       => true,
            'url'      => $home['url'],
            'identity' => $id,
            'checks'   => $checks,
            'areas'    => $areaScores,
            'score'    => $max > 0 ? (int) round(100 * $got / $max) : 0,
            'fixes'    => $fixes,
            'crawlers' => $crawlers,
            'page'     => $this->pageData($doc, $xp, $home, $title, $metaDesc, $body, $words, $types, $links, $profiles),
        ];
    }

    /**
     * Who the page says the business is, what it does and where, as a machine reading it would
     * work it out: structured data first, then the page's own words. The visitor's corrections
     * ($in) win. Each comes back with where it was found: 'you', 'schema', 'page', or null when
     * nothing was found, which is itself a finding.
     *
     * @return array{name: array{value: ?string, from: ?string}, service: array{value: ?string, from: ?string}, area: array{value: ?string, from: ?string}}
     */
    /** A country on its own, as sites name South Africa: not a place a customer searches near. */
    public static function isCountry(string $s): bool
    {
        return in_array(mb_strtolower(trim($s, " .")), ['south africa', 'za', 'rsa', 'sa', 'republic of south africa'], true);
    }

    public function identify(array $nodes, array $local, array $orgs, string $title, array $h1s, string $metaDesc, string $ogSite, string $host, array $in = []): array
    {
        $pick = fn (?string $v, string $from) => ($v = $this->tidy($v)) !== null ? ['value' => $v, 'from' => $from] : null;
        $none = ['value' => null, 'from' => null];
        // a place is a town, suburb or region: a country on its own ("South Africa") is not somewhere a
        // customer searches near, so it is dropped from the area, and an area that is only a country is unknown
        $place = function (?string $v, string $from) use ($pick) {
            $parts = array_filter(array_map('trim', preg_split('/,/', (string) $v)), fn ($p) => $p !== '' && ! self::isCountry($p));
            return $pick(implode(', ', $parts), $from);
        };
        $label = strtolower(preg_replace('/^www\./', '', explode('.', preg_replace('/^www\./i', '', $host))[0] ?? ''));
        $segments = array_values(array_filter(array_map('trim', preg_split('/\s*:\s+|\s+[|\-–—·•]\s+/u', $title))));

        // ---- name: the visitor, structured data, og:site_name, the title segment that matches the domain
        $name = $pick($in['name'] ?? null, 'you');
        foreach ($orgs as $n) {
            $name ??= is_string($n['name'] ?? null) ? $pick($n['name'], 'schema') : null;
        }
        $name ??= $pick($ogSite, 'page');
        foreach ($segments as $seg) {
            $squash = preg_replace('/[^a-z0-9]/', '', strtolower($seg));
            if ($label !== '' && $squash !== '' && (str_contains($squash, $label) || str_contains($label, $squash))) {
                $name ??= $pick($seg, 'page');
            }
        }
        $nameNorm = $this->norm($name['value'] ?? '');

        // ---- area: the visitor, the structured address or service area, then "in <Place>" on the page
        $area = $place($in['area'] ?? null, 'you');
        foreach (array_merge($local, $orgs) as $n) {
            $addr = $n['address'] ?? null;
            $addr = is_array($addr) && array_is_list($addr) ? ($addr[0] ?? null) : $addr;
            if (is_array($addr)) {
                $parts = array_unique(array_filter([$addr['addressLocality'] ?? null, $addr['addressRegion'] ?? null], 'is_string'));
                $area ??= $place(implode(', ', array_slice($parts, 0, 2)), 'schema');
            }
            $served = $n['areaServed'] ?? null;
            $served = is_array($served) && array_is_list($served) ? ($served[0] ?? null) : $served;
            $area ??= $place(is_array($served) ? ($served['name'] ?? null) : $served, 'schema');
        }
        foreach (array_merge($segments, $h1s, [$metaDesc]) as $text) {
            // "Cape Town's best plumber"
            if (preg_match('/(\p{Lu}[\p{L}]+(?:\s+\p{Lu}[\p{L}]+){0,2})[\'’]s\s+(?i:best|top|biggest|largest|leading|favourite|most|number|no|#1|trusted|premier)\b/u', $text, $m)) {
                $area ??= $place($m[1], 'page');
            }
            if (preg_match('/\b(?:in|near|across|serving|throughout|based in)\s+(\p{Lu}[\p{L}\'’-]+(?:(?:\s+|,\s*)\p{Lu}[\p{L}\'’-]+){0,3})/u', $text, $m)) {
                $area ??= $place($m[1], 'page');
            }
        }

        // ---- service: the visitor, a specific schema.org business type, then the title, heading and summary
        $service = $pick($in['service'] ?? null, 'you');
        $generic = ['LocalBusiness', 'ProfessionalService', 'Organization', 'Corporation', 'Store', 'OnlineBusiness', 'OnlineStore',
            'HomeAndConstructionBusiness', 'MedicalBusiness', 'FoodEstablishment', 'AutomotiveBusiness', 'HealthAndBeautyBusiness',
            'FinancialService', 'EntertainmentBusiness', 'SportsActivityLocation', 'EducationalOrganization', 'LodgingBusiness'];
        foreach ($local as $n) {
            foreach ($n['@type'] as $t) {
                if (! in_array($t, $generic, true)) {
                    $words = strtolower(preg_replace('/(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', ' ', $t));
                    $service ??= $pick(preg_replace('/\b(hvac)\b/', 'HVAC', $words), 'schema');
                }
            }
        }
        $lead = '/^(?:the\s+|your\s+|our\s+)?(?:\p{Lu}[\p{L}]+(?:\s+\p{Lu}[\p{L}]+){0,2}[\'’]s\s+)?(?:(?:best|top|biggest|largest|affordable|professional|reliable|local|trusted|most trusted|leading|expert|quality|premier|favourite|number one|no\.?\s*1|#1)\s+)*/iu';
        $bare = fn (string $s) => preg_replace('/^the /', '', $this->norm($s));
        $places = array_filter(array_map('trim', preg_split('/,/', (string) ($area['value'] ?? ''))));
        $strip = function (string $s) use ($lead, $nameNorm, $bare, $places) {
            $s = preg_replace($lead, '', trim($s));
            foreach ($places as $pl) {
                $s = preg_replace('/[\s,]*\b' . preg_quote($pl, '/') . '\b/iu', '', $s);   // "..., Cape Town" -> "..."
            }
            $s = preg_replace('/,\s*\p{Lu}[\p{L}]+(?:\s+\p{Lu}[\p{L}]+){0,2}$/u', '', trim($s));   // a trailing ", Cape Town"
            $s = preg_replace('/\s+(?:in|near|across|serving|throughout|for|based in)$/iu', '', trim($s, " ,.;:-|&"));   // "Plumbers in" -> "Plumbers"
            $s = trim($s, " ,.;:-|&");
            $b = $bare($s);
            if ($b === '' || ($nameNorm !== '' && (str_starts_with($b, $bare($nameNorm)) || str_starts_with($bare($nameNorm), $b)))) return '';
            return $s;
        };
        // title segments first, then the main heading, then the summary: the first that says what is
        // offered wins, without its "in <place>" ("Plumbers in Milnerton" -> "Plumbers")
        $texts = array_merge(array_map(fn ($t) => [$t, 'title'], $segments), array_map(fn ($t) => [$t, 'h1'], $h1s), [[$metaDesc, 'meta']]);
        foreach ($texts as [$text, $kind]) {
            $text = $strip($text);
            if ($text === '' || preg_match('/^(home|homepage|welcome|official site|official website)$/i', $text)) continue;
            // a slogan, not a service: "Where learning feels safe", "We build...", "Making life easier"
            if (preg_match('/^(where|when|why|how|what|who|we|we\'re|let|lets|let\'s|get|making|building|helping|bringing|because|your|you|together|welcome to)\b/i', $text)) continue;
            $cand = preg_match('/^(.{3,60}?)\s+(?:in|near|across|serving|throughout|for)\s+\p{Lu}/u', $text, $m) ? $strip($m[1])
                : ($kind === 'meta' ? '' : $text);
            $n = str_word_count($cand);
            if ($n >= 1 && $n <= ($kind === 'meta' ? 5 : 7)) {
                $service ??= $pick($cand, 'page');
            }
        }

        // last resort: what the name itself says, "Peekaboo Daycare & Preschool" -> "Daycare & Preschool"
        if ($service === null && $name !== null) {
            $rest = trim(preg_replace('/^\S+\s+/u', '', $name['value'], 1, $cut));
            $rest = trim(preg_replace('/\b(pty|ltd|cc|inc|llc|npc|group|holdings|global|international|solutions|enterprises?|company|co|sa|za|africa|south africa)\b\.?/iu', '', $rest), " &,.-()");
            if ($cut && $rest !== '' && str_word_count($rest) <= 5) $service = $pick($rest, 'page');
        }

        return ['name' => $name ?? $none, 'service' => $service ?? $none, 'area' => $area ?? $none];
    }

    private function tidy(mixed $v): ?string
    {
        if (! is_string($v)) return null;
        $v = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($v, ENT_QUOTES | ENT_HTML5))), " \t\n\r\0\x0B,.;:-|");

        return $v === '' || mb_strlen($v) > 80 ? null : $v;
    }

    /**
     * Whether each AI crawler may read the homepage under robots.txt: a crawler is blocked when
     * the group that applies to it (its own, or else "*") disallows the whole site.
     *
     * @return array<string, bool>
     */
    public function crawlers(?string $robots, array $bots): array
    {
        $allowed = array_fill_keys($bots, true);
        if ($robots === null) {
            return $allowed;
        }

        // groups of user-agents and the rules that follow them
        $groups = [];
        $agents = [];
        $rules = [];
        $inRules = false;
        foreach (preg_split('/\R/', $robots) as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if ($line === '' || ! str_contains($line, ':')) continue;
            [$field, $value] = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);

            if ($field === 'user-agent') {
                if ($inRules) {
                    $groups[] = [$agents, $rules];
                    $agents = $rules = [];
                    $inRules = false;
                }
                $agents[] = strtolower($value);
            } elseif (in_array($field, ['allow', 'disallow'], true)) {
                $inRules = true;
                $rules[] = [$field, $value];
            }
        }
        if ($agents) $groups[] = [$agents, $rules];

        foreach ($bots as $bot) {
            $mine = array_filter($groups, fn ($g) => in_array(strtolower($bot), $g[0], true));
            $apply = $mine ?: array_filter($groups, fn ($g) => in_array('*', $g[0], true));
            $rules = array_merge(...array_map(fn ($g) => $g[1], $apply ?: [[[], []]]));

            $rootBlocked = (bool) array_filter($rules, fn ($r) => $r[0] === 'disallow' && $r[1] === '/');
            $rootAllowed = (bool) array_filter($rules, fn ($r) => $r[0] === 'allow' && in_array($r[1], ['/', '/$'], true));
            $allowed[$bot] = ! $rootBlocked || $rootAllowed;
        }

        return $allowed;
    }

    /** 'all', 'some' or 'none' of the meaningful words of $needle appear in $hay (plural-tolerant). */
    public function mentions(string $hay, string $needle): string
    {
        $hay = mb_strtolower($hay);
        $words = array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($needle)), fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, self::STOPWORDS, true));
        if (! $words) return 'none';

        $found = array_filter($words, function ($w) use ($hay) {
            $stem = preg_replace('/(ies|es|s)$/u', '', $w);
            return str_contains($hay, mb_strlen($stem) >= 3 ? $stem : $w);
        });

        return count($found) === count($words) ? 'all' : ($found ? 'some' : 'none');
    }

    private function dom(string $html): DOMDocument
    {
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . ($html ?: '<html></html>'), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $doc;
    }

    /**
     * What a machine reads from the page, for "through ChatGPT's eyes" and the fix kit: the heading
     * outline, the start of the plain text, images without a description, structured data, contact
     * details, profile and menu links, question-and-answer pairs, and the website builder. Kept
     * small, since it is stored with every report.
     */
    private function pageData(DOMDocument $doc, DOMXPath $xp, array $home, string $title, string $metaDesc, string $body, int $words, array $types, array $links, array $profiles): array
    {
        $clip = fn (string $s, int $n) => mb_strimwidth(trim(preg_replace('/\s+/u', ' ', $s)), 0, $n, '…');
        $host = strtolower((string) parse_url($home['url'], PHP_URL_HOST));

        $outline = [];
        foreach ($xp->query('//h1|//h2|//h3') as $h) {
            $t = $clip($h->textContent, 90);
            if ($t !== '' && count($outline) < 16) $outline[] = ['level' => (int) substr($h->nodeName, 1), 'text' => $t];
        }

        // the first real paragraph, not the menu: a <p> outside nav, header and footer, 10+ words
        $lead = '';
        foreach ($xp->query('//body//p[not(ancestor::nav) and not(ancestor::header) and not(ancestor::footer)]') as $pn) {
            $t = trim(preg_replace('/\s+/u', ' ', $pn->textContent));
            if (str_word_count($t) >= 10) { $lead = $t; break; }
        }

        $imgs = iterator_to_array($xp->query('//body//img'));
        $noAlt = array_filter($imgs, fn ($i) => trim($i->getAttribute('alt')) === '' && $i->getAttribute('role') !== 'presentation' && $i->getAttribute('aria-hidden') !== 'true');

        // the phone number: a tel: link first, else a South African number written on the page
        $phone = null;
        foreach ($links as $h) {
            if (str_starts_with(strtolower($h), 'tel:')) { $phone = trim(rawurldecode(substr($h, 4))); break; }
        }
        $phoneLinked = $phone !== null;
        if (! $phone && preg_match('/(\+27|\b0)[\s-]?\(?\d{2}\)?[\s-]?\d{3}[\s-]?\d{4}\b/', $body, $m)) $phone = trim($m[0]);
        $email = null;
        foreach ($links as $h) {
            if (str_starts_with(strtolower($h), 'mailto:')) { $email = strtok(substr($h, 7), '?'); break; }
        }

        // menu links on the same site, with their words, for llms.txt
        $menu = [];
        foreach ($xp->query('//nav//a[@href] | //header//a[@href]') ?: [] as $a) {
            $href = trim($a->getAttribute('href'));
            $text = $clip($a->textContent, 40);
            if ($text === '' || $href === '' || preg_match('#^(\#|tel:|mailto:|javascript:)#i', $href)) continue;
            $abs = str_starts_with($href, 'http') ? $href : rtrim($this->origin($home['url']), '/') . '/' . ltrim($href, '/');
            if (strtolower((string) parse_url($abs, PHP_URL_HOST)) !== $host) continue;
            $menu[$abs] ??= $text;
            if (count($menu) >= 10) break;
        }

        // questions on the page with the text that follows them, for FAQ structured data
        $qa = [];
        foreach ($xp->query('//h2|//h3|//h4|//summary|//dt') as $h) {
            $q = $clip($h->textContent, 140);
            if (! str_ends_with($q, '?') || count($qa) >= 6) continue;
            $answer = '';
            for ($n = $h->nextSibling; $n && mb_strlen($answer) < 400; $n = $n->nextSibling) {
                if ($n instanceof \DOMElement && preg_match('/^(h[1-6]|summary|dt)$/', $n->nodeName)) break;
                $answer .= ' ' . $n->textContent;
            }
            if (trim($answer) === '' && $h->parentNode) {
                for ($n = $h->parentNode->nextSibling; $n && trim($answer) === ''; $n = $n->nextSibling) $answer .= ' ' . $n->textContent;
            }
            $answer = $clip($answer, 300);
            if ($answer !== '') $qa[] = ['q' => $q, 'a' => $answer];
        }

        $html = $home['html'];
        $gen = strtolower((string) $this->attr($xp, '//meta[@name="generator"]', 'content'));
        $platform = match (true) {
            str_contains($gen, 'wordpress') || str_contains($html, '/wp-content/') => 'WordPress',
            str_contains($gen, 'wix') || str_contains($html, 'static.wixstatic.com') => 'Wix',
            str_contains($gen, 'squarespace') || str_contains($html, 'squarespace.com') => 'Squarespace',
            str_contains($gen, 'webflow') || str_contains($html, 'webflow.com') => 'Webflow',
            str_contains($html, 'cdn.shopify.com') => 'Shopify',
            str_contains($gen, 'godaddy') || str_contains($html, 'img1.wsimg.com') => 'GoDaddy Website Builder',
            default => null,
        };

        return [
            'title'       => $clip($title, 120),
            'description' => $clip($metaDesc, 200),
            'outline'     => $outline,
            'text'        => $clip($body, 700),
            'lead'        => $clip($lead, 240),
            'words'       => $words,
            'images'      => count($imgs),
            'images_bare' => count($noAlt),
            'types'       => array_values(array_unique($types)),
            'phone'       => $phone,
            'phone_link'  => $phoneLinked,
            'email'       => $email,
            'profiles'    => array_values(array_slice(array_unique($profiles), 0, 6)),
            'menu'        => array_map(fn ($u, $t) => ['url' => $u, 'text' => $t], array_keys($menu), $menu),
            'qa'          => $qa,
            'platform'    => $platform,
        ];
    }

    private function visibleText(DOMDocument $doc): string
    {
        $clone = clone $doc;
        $xp = new DOMXPath($clone);
        foreach (iterator_to_array($xp->query('//script|//style|//noscript|//template|//svg|//head')) as $n) {
            $n->parentNode?->removeChild($n);
        }

        return trim(preg_replace('/\s+/u', ' ', $clone->textContent ?? ''));
    }

    /**
     * Every JSON-LD node on the page, flattened (@graph and nested objects), each with @type as
     * a list of plain type names.
     *
     * @return array<int, array>
     */
    private function jsonLd(DOMXPath $xp): array
    {
        $out = [];
        $walk = function ($v) use (&$walk, &$out) {
            if (! is_array($v)) return;
            if (array_is_list($v)) {
                foreach ($v as $x) $walk($x);
                return;
            }
            if (isset($v['@type'])) {
                $t = array_map(fn ($x) => preg_replace('#^https?://schema\.org/#', '', (string) $x), (array) $v['@type']);
                $out[] = array_merge($v, ['@type' => $t]);
            }
            foreach ($v as $k => $x) {
                if (is_array($x) && $k !== '@type') $walk($x);
            }
        };

        foreach ($xp->query('//script[@type="application/ld+json"]') as $s) {
            $walk(json_decode(trim($s->textContent), true));
        }

        return $out;
    }

    private function text(DOMXPath $xp, string $q): string
    {
        $n = $xp->query($q)->item(0);

        return $n ? trim(preg_replace('/\s+/u', ' ', $n->textContent)) : '';
    }

    private function texts(DOMXPath $xp, string $q): array
    {
        return array_values(array_filter(array_map(fn ($n) => trim(preg_replace('/\s+/u', ' ', $n->textContent)), iterator_to_array($xp->query($q)))));
    }

    private function attr(DOMXPath $xp, string $q, string $attr): ?string
    {
        $n = $xp->query($q)->item(0);

        return $n?->getAttribute($attr);
    }

    /** lower-case, "&" as "and", company suffixes and punctuation removed, for name matching */
    private function norm(string $s): string
    {
        $s = mb_strtolower(str_replace('&', ' and ', $s));
        $s = preg_replace('/\b(\(pty\)|pty|ltd|limited|cc|inc|llc|npc)\b/u', ' ', $s);
        $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);

        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private function origin(string $url): string
    {
        $p = parse_url($url);

        return $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    }

    private function clip(string $s): string
    {
        return mb_strimwidth(trim($s), 0, 60, '…');
    }
}
