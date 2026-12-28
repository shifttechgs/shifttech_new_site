<?php

namespace Tests\Unit\AiVisibility;

use App\Services\AiVisibility\SafeFetcher;
use App\Services\AiVisibility\SiteScanner;
use Tests\TestCase;

/** SiteScanner::analyse() against sample pages: no network. */
class SiteScannerTest extends TestCase
{
    private const IN = ['name' => 'Acme Plumbing', 'service' => 'plumber', 'area' => 'Milnerton, Cape Town'];

    private function scanner(): SiteScanner
    {
        return new SiteScanner(new SafeFetcher([], fn () => []));
    }

    private function analyse(string $html, array $files = [], string $url = 'https://acme.example/', array $in = self::IN): array
    {
        return $this->scanner()->analyse(
            ['url' => $url, 'html' => $html, 'headers' => ['content-type' => 'text/html']],
            array_merge(['robots' => null, 'sitemap' => null, 'llms' => null], $files),
            $in,
        );
    }

    private function goodPage(): string
    {
        $ld = json_encode(['@context' => 'https://schema.org', '@graph' => [
            ['@type' => 'Plumber', 'name' => 'Acme Plumbing', 'address' => ['addressLocality' => 'Milnerton'], 'sameAs' => ['https://facebook.com/acme'],
             'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => 4.9, 'reviewCount' => 40]],
            ['@type' => 'FAQPage', 'mainEntity' => []],
        ]]);
        $text = str_repeat('We fix burst pipes, geysers and blocked drains for homes across Milnerton and Cape Town. ', 30);

        return <<<HTML
        <html><head><title>Acme Plumbing | Plumbers in Milnerton, Cape Town</title>
        <meta name="description" content="Acme Plumbing fixes burst pipes, geysers and drains in Milnerton and Cape Town, with same-day call-outs and fixed quotes.">
        <script type="application/ld+json">{$ld}</script></head>
        <body><h1>Your Milnerton plumber, same day</h1><p>{$text}</p>
        <h2>How much does a plumber cost in Cape Town?</h2><h2>What should I do when a pipe bursts?</h2>
        <section class="testimonials">What our customers say</section>
        <a href="/our-work">Our work</a> <a href="tel:+27215550123">021 555 0123</a> <a href="https://facebook.com/acme">Facebook</a>
        </body></html>
        HTML;
    }

    public function test_a_well_built_page_passes_almost_everything(): void
    {
        $r = $this->analyse($this->goodPage(), [
            'robots' => "User-agent: *\nAllow: /\nSitemap: https://acme.example/sitemap.xml",
            'sitemap' => '<urlset></urlset>',
            'llms' => '# Acme Plumbing',
        ]);

        $failed = array_keys(array_filter($r['checks'], fn ($c) => $c['status'] !== 'pass'));
        $this->assertSame([], $failed, 'Not passing: ' . implode(', ', $failed));
        $this->assertSame(100, $r['score']);
        $this->assertSame([], $r['fixes']);
    }

    public function test_an_empty_page_scores_low_and_lists_the_heaviest_fixes_first(): void
    {
        $r = $this->analyse('<html><body><img src="hero.jpg"></body></html>', [], 'http://acme.example/');

        $this->assertLessThan(30, $r['score']);
        $this->assertSame('fail', $r['checks']['https']['status']);
        $this->assertSame('fail', $r['checks']['text_content']['status']);
        $weights = array_map(fn ($k) => config("ai-visibility-check.checks.$k.weight"), $r['fixes']);
        $sorted = $weights;
        rsort($sorted);
        $this->assertSame($sorted, $weights);
    }

    public function test_noindex_fails_indexable(): void
    {
        $r = $this->analyse('<html><head><meta name="robots" content="noindex, nofollow"></head><body></body></html>');
        $this->assertSame('fail', $r['checks']['indexable']['status']);
    }

    public function test_robots_blocking_some_ai_crawlers_is_a_warning_naming_them(): void
    {
        $r = $this->analyse($this->goodPage(), ['robots' => "User-agent: GPTBot\nDisallow: /\n\nUser-agent: *\nAllow: /"]);
        $this->assertSame('warn', $r['checks']['ai_crawlers']['status']);
        $this->assertStringContainsString('GPTBot', $r['checks']['ai_crawlers']['detail']);
        $this->assertFalse($r['crawlers']['GPTBot']);
        $this->assertTrue($r['crawlers']['ClaudeBot']);
    }

    public function test_robots_blocking_everyone_blocks_every_ai_crawler(): void
    {
        $r = $this->analyse($this->goodPage(), ['robots' => "User-agent: *\nDisallow: /"]);
        $this->assertSame('fail', $r['checks']['ai_crawlers']['status']);
    }

    public function test_a_crawler_with_its_own_allow_group_is_not_blocked_by_the_star_group(): void
    {
        $c = $this->scanner()->crawlers("User-agent: *\nDisallow: /\n\nUser-agent: PerplexityBot\nAllow: /", ['PerplexityBot', 'GPTBot']);
        $this->assertTrue($c['PerplexityBot']);
        $this->assertFalse($c['GPTBot']);
    }

    public function test_disallowing_one_folder_does_not_count_as_blocked(): void
    {
        $c = $this->scanner()->crawlers("User-agent: GPTBot\nDisallow: /admin/", ['GPTBot']);
        $this->assertTrue($c['GPTBot']);
    }

    public function test_service_matching_tolerates_plurals_and_ignores_filler_words(): void
    {
        $s = $this->scanner();
        $this->assertSame('all', $s->mentions('Plumbers in Milnerton', 'plumber'));
        $this->assertSame('all', $s->mentions('Emergency plumbing services', 'plumbing service'));
        $this->assertSame('some', $s->mentions('Wedding photos', 'wedding photographer'));
        $this->assertSame('none', $s->mentions('Welcome to our website', 'dentist'));
    }

    public function test_the_business_name_matches_without_company_suffixes_or_ampersands(): void
    {
        $r = $this->analyse('<html><head><title>Smith and Sons Plumbing</title></head><body></body></html>', [], 'https://acme.example/',
            ['name' => 'Smith & Sons Plumbing (Pty) Ltd', 'service' => 'plumber', 'area' => 'Cape Town']);
        $this->assertSame('pass', $r['checks']['name_on_page']['status']);
    }

    public function test_a_phone_number_that_is_not_a_link_is_a_warning(): void
    {
        $r = $this->analyse('<html><body><p>Call us on 021 555 0123</p></body></html>');
        $this->assertSame('warn', $r['checks']['phone']['status']);
    }

    public function test_part_of_the_area_is_a_warning(): void
    {
        $r = $this->analyse('<html><body><p>Serving all of Cape Town.</p></body></html>');
        $this->assertSame('warn', $r['checks']['area_on_page']['status']);
    }

    public function test_an_organization_without_a_location_does_not_pass_local_schema(): void
    {
        $ld = json_encode(['@type' => 'Organization', 'name' => 'Acme Plumbing']);
        $r = $this->analyse("<html><head><script type=\"application/ld+json\">{$ld}</script></head><body></body></html>");
        $this->assertSame('fail', $r['checks']['local_schema']['status']);
        $this->assertSame('pass', $r['checks']['org_schema']['status']);
    }

    public function test_broken_json_ld_and_broken_html_do_not_crash(): void
    {
        $r = $this->analyse('<html><head><script type="application/ld+json">{not json</script><title>Acme</title></head><body><div><p>unclosed');
        $this->assertTrue($r['ok']);
    }

    // ---- website only: what the check reads from the page itself ----

    private function readOnly(string $html, string $url = 'https://acme.example/'): array
    {
        return $this->analyse($html, [], $url, [])['identity'];
    }

    public function test_it_reads_name_service_and_area_from_structured_data(): void
    {
        $id = $this->readOnly($this->goodPage());
        $this->assertSame(['Acme Plumbing', 'schema'], [$id['name']['value'], $id['name']['from']]);
        $this->assertSame(['plumber', 'schema'], [$id['service']['value'], $id['service']['from']]);
        $this->assertSame(['Milnerton', 'schema'], [$id['area']['value'], $id['area']['from']]);
    }

    public function test_it_reads_them_from_the_title_when_there_is_no_structured_data(): void
    {
        $id = $this->readOnly('<html><head><title>Emergency Plumbers in Milnerton, Cape Town | Acme Plumbing</title></head><body><h1>Same-day plumbing</h1></body></html>');
        $this->assertSame('Acme Plumbing', $id['name']['value']);
        $this->assertSame('Emergency Plumbers', $id['service']['value']);
        $this->assertSame('Milnerton, Cape Town', $id['area']['value']);
    }

    public function test_it_drops_sales_words_and_a_trailing_place_from_the_service(): void
    {
        $id = $this->readOnly('<html><head><title>Acme | Cape Town\'s Best Electricians, Cape Town</title></head><body></body></html>');
        $this->assertSame('Electricians', $id['service']['value']);
        $this->assertSame('Cape Town', $id['area']['value']);
    }

    public function test_a_slogan_is_not_taken_as_the_service_and_the_name_is_used_instead(): void
    {
        $ld = json_encode(['@type' => 'LocalBusiness', 'name' => 'Peekaboo Daycare & Preschool']);
        $id = $this->readOnly("<html><head><title>Peekaboo | Where Learning Feels Safe</title><script type=\"application/ld+json\">{$ld}</script></head><body><h1>Where little ones grow</h1></body></html>");
        $this->assertSame('Daycare & Preschool', $id['service']['value']);
    }

    public function test_a_page_that_says_nothing_about_itself_is_graded_on_it(): void
    {
        $r = $this->analyse('<html><head><title>Home</title></head><body><p>Welcome to our website.</p></body></html>', [], 'https://acme.example/', []);
        $this->assertNull($r['identity']['service']['value']);
        $this->assertNull($r['identity']['area']['value']);
        $this->assertSame('fail', $r['checks']['title_service']['status']);
        $this->assertSame('fail', $r['checks']['area_on_page']['status']);
        $this->assertSame('fail', $r['checks']['name_on_page']['status']);
    }

    public function test_a_country_on_its_own_is_not_an_area(): void
    {
        $ld = json_encode(['@type' => 'Plumber', 'name' => 'Acme', 'address' => ['addressCountry' => 'ZA', 'addressRegion' => 'South Africa']]);
        $r = $this->analyse("<html><head><script type=\"application/ld+json\">{$ld}</script><title>Acme | Plumbers in South Africa</title></head><body><p>South Africa</p></body></html>", [], 'https://acme.example/', []);
        $this->assertNull($r['identity']['area']['value']);
        $this->assertSame('fail', $r['checks']['area_on_page']['status']);
        $this->assertStringNotContainsString('South Africa is not mentioned', $r['checks']['area_on_page']['note'] ?? $r['checks']['area_on_page']['msg'] ?? json_encode($r['checks']['area_on_page']));
    }

    public function test_a_country_after_the_town_is_dropped(): void
    {
        $id = $this->readOnly('<html><head><title>Plumbers in Milnerton, South Africa | Acme</title></head><body></body></html>');
        $this->assertSame('Milnerton', $id['area']['value']);
    }

    public function test_the_visitors_corrections_win_over_what_was_read(): void
    {
        $id = $this->readOnly($this->goodPage());
        $r = $this->analyse($this->goodPage(), [], 'https://acme.example/', ['service' => 'geyser repairs']);
        $this->assertSame(['geyser repairs', 'you'], [$r['identity']['service']['value'], $r['identity']['service']['from']]);
        $this->assertSame($id['area'], $r['identity']['area']);
    }

    public function test_every_configured_check_gets_a_result(): void
    {
        $r = $this->analyse('<html></html>');
        $this->assertSame(array_keys(config('ai-visibility-check.checks')), array_keys($r['checks']));
        $this->assertSame(array_keys(config('ai-visibility-check.areas')), array_keys($r['areas']));
    }
}
