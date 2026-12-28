<?php

namespace Tests\Unit\AiVisibility;

use App\Models\AiVisibilityCheck;
use App\Services\AiVisibility\FixKit;
use App\Services\AiVisibility\SafeFetcher;
use App\Services\AiVisibility\SiteScanner;
use Tests\TestCase;

/** The fix kit is built from a scan; these run the scanner on sample pages, then the kit. */
class FixKitTest extends TestCase
{
    private function kitFor(string $html, array $files = [], array $in = []): array
    {
        $scanner = new SiteScanner(new SafeFetcher([], fn () => []));
        $r = $scanner->analyse(['url' => 'https://acme.example/', 'html' => $html, 'headers' => ['content-type' => 'text/html']],
            array_merge(['robots' => null, 'sitemap' => null, 'llms' => null], $files), $in);
        $check = new AiVisibilityCheck([
            'url' => $r['url'], 'domain' => 'acme.example', 'result' => $r, 'score' => $r['score'],
            'business_name' => $r['identity']['name']['value'], 'service' => $r['identity']['service']['value'], 'area' => $r['identity']['area']['value'],
        ]);

        return collect(FixKit::for($check))->keyBy('key')->all();
    }

    private function bare(): string
    {
        return '<html><head><title>Acme Plumbing | Plumbers in Milnerton, Cape Town</title></head>'
            . '<body><h1>Welcome</h1><p>Call 021 555 0123</p>'
            . '<h2>How fast can you come out?</h2><p>Usually within two hours across Milnerton.</p>'
            . '<nav><a href="/services">Services</a><a href="/contact">Contact</a><a href="tel:0215550123">Call</a></nav></body></html>';
    }

    public function test_a_bare_page_gets_the_text_and_code_it_is_missing(): void
    {
        $kit = $this->kitFor($this->bare());

        $this->assertArrayHasKey('description', $kit);
        $this->assertStringContainsString('Acme Plumbing offers plumbers in Milnerton, Cape Town', $kit['description']['content']);
        $this->assertArrayHasKey('localbusiness', $kit);
        $this->assertStringContainsString('"telephone": "+27215550123"', $kit['localbusiness']['content']);
        $this->assertStringContainsString('"addressLocality": "Milnerton"', $kit['localbusiness']['content']);
        $this->assertArrayHasKey('llms', $kit);
        $this->assertStringContainsString('- [Services](https://acme.example/services)', $kit['llms']['content']);
    }

    public function test_faq_code_is_built_from_the_questions_already_on_the_page(): void
    {
        $kit = $this->kitFor($this->bare());
        $this->assertStringContainsString('How fast can you come out?', $kit['faq']['content']);
        $this->assertStringContainsString('Usually within two hours across Milnerton.', $kit['faq']['content']);
        $this->assertStringContainsString('Built from the questions already on your homepage', $kit['faq']['note']);
    }

    public function test_blocked_crawlers_get_robots_lines_and_only_those(): void
    {
        $kit = $this->kitFor($this->bare(), ['robots' => "User-agent: GPTBot\nDisallow: /\n\nUser-agent: *\nAllow: /"]);
        $this->assertSame("User-agent: GPTBot\nAllow: /", $kit['robots']['content']);
    }

    public function test_nothing_is_offered_for_checks_that_passed(): void
    {
        $kit = $this->kitFor($this->bare());
        $this->assertArrayNotHasKey('robots', $kit);   // no robots.txt, so nothing is blocked
        $this->assertArrayNotHasKey('title', $kit);    // the title already names the service and the business
    }

    public function test_unknown_details_are_marked_as_placeholders(): void
    {
        $kit = $this->kitFor('<html><head><title>Home</title></head><body></body></html>');
        $this->assertStringContainsString('[WHAT YOU DO]', $kit['title']['content']);
        $this->assertStringContainsString('[YOUR PHONE NUMBER]', $kit['localbusiness']['content']);
        $this->assertStringContainsString('How much does it cost?', $kit['faq']['content']);
    }

    public function test_paste_steps_follow_the_website_builder(): void
    {
        $kit = $this->kitFor('<html><head><title>Home</title><link rel="stylesheet" href="/wp-content/themes/x/style.css"></head><body></body></html>');
        $this->assertStringContainsString('WordPress', $kit['localbusiness']['where']);
    }

    public function test_a_country_alone_is_not_used_as_the_town(): void
    {
        $kit = $this->kitFor('<html><head><title>Home</title></head><body><p>Call 021 555 0123</p></body></html>', [], ['area' => 'South Africa', 'service' => 'plumbing']);
        $this->assertStringContainsString('"addressLocality": "[YOUR SUBURB OR CITY]"', $kit['localbusiness']['content']);
        $this->assertStringNotContainsString('across South Africa', $kit['area']['content'] ?? '');
    }

    public function test_phone_numbers_are_written_in_international_form(): void
    {
        $this->assertSame('+27215550123', FixKit::intl('021 555 0123'));
        $this->assertSame('+27821234567', FixKit::intl('+27 82 123 4567'));
        $this->assertSame('+27821234567', FixKit::intl('27821234567'));
    }

    public function test_the_page_data_counts_images_without_a_description(): void
    {
        $scanner = new SiteScanner(new SafeFetcher([], fn () => []));
        $r = $scanner->analyse(['url' => 'https://acme.example/', 'headers' => [],
            'html' => '<html><body><h1>Hi</h1><img src="a.jpg"><img src="b.jpg" alt="A burst geyser"><img src="c.jpg" alt=""><img src="d.svg" aria-hidden="true"></body></html>'],
            ['robots' => null, 'sitemap' => null, 'llms' => null]);
        $this->assertSame(4, $r['page']['images']);
        $this->assertSame(2, $r['page']['images_bare']);
        $this->assertSame([['level' => 1, 'text' => 'Hi']], $r['page']['outline']);
    }
}
