<?php

namespace Tests\Feature;

use App\Models\Discovery;
use App\Models\Lead;
use App\Services\Discovery\Ai\AnalysisProvider;
use App\Services\Discovery\DiscoveryService;
use App\Services\Discovery\Metrics;
use App\Services\Discovery\OfferEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The report: sums, suggested offer, optional AI. */
class DiscoveryReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
    }

    private function submitted(string $scenario = 'cleaning'): Discovery
    {
        [$answers, , $request] = DiscoveryScenarios::all()[$scenario];
        $lead = Lead::create(['source' => 'website', 'name' => 'Sarah Example', 'email' => 'sarah@example.test', 'company' => 'Acme Private', 'message' => $request, 'status' => 'New']);
        $d = app(DiscoveryService::class)->create($lead, 'website');
        $d->update(['answers' => $answers, 'started_at' => now()->subMinutes(6), 'status' => 'InProgress']);
        $this->assertSame([], app(DiscoveryService::class)->submit($d)['errors']);

        return $d->fresh();
    }

    public static function scenarios(): array { return array_map(fn ($k) => [$k], array_combine($k = array_keys(DiscoveryScenarios::all()), $k)); }

    #[DataProvider('scenarios')]
    public function test_each_scenario_asks_the_right_questions_and_suggests_the_right_offer(string $name): void
    {
        [$answers, $screens, , $offer] = DiscoveryScenarios::all()[$name];
        $d = $this->submitted($name);
        $this->assertSame([], array_diff($screens, array_keys($d->questionnaire()->visible($answers))));
        $this->assertSame($offer, $d->offer);
        $this->assertSame($offer, $d->report->body['recommendation']['offer']);
        $this->assertNotEmpty($d->report->body['recommendation']['reasons']);
        $this->assertNotEmpty($d->report->body['questions']);
    }

    public function test_a_website_request_that_is_really_missed_enquiries(): void
    {
        $b = $this->submitted()->report->body;
        $this->assertSame('29.2%', $b['metrics']['unanswered_rate']['display']);
        $this->assertSame('process_change', $b['recommendation']['alternative']);
        $this->assertStringContainsString('asked about a website', implode(' ', $b['recommendation']['reasons']));
    }

    public function test_the_sums(): void
    {
        $n = fn ($v, $b = 'exact') => ['basis' => $b, 'value' => $v];
        $m = Metrics::from(['enquiries' => $n(120), 'enquiries_won' => $n(30), 'enquiries_missed' => $n(35), 'sale_value' => $n(2000), 'task_people' => $n(2), 'task_times' => $n(10), 'task_minutes' => $n(20, 'estimate')], 100);
        $this->assertEqualsWithDelta(29.1667, $m['unanswered_rate']['value'], .001);
        $this->assertSame('exact', $m['unanswered_rate']['basis']);
        $this->assertEqualsWithDelta(25, $m['conversion_rate']['value'], .001);
        $this->assertEqualsWithDelta(70000, $m['potential_value']['value'], .001);
        $this->assertEqualsWithDelta(17500, $m['recoverable_value']['value'], .001);
        $this->assertSame('estimate', $m['recoverable_value']['basis']);
        $this->assertEqualsWithDelta(28.889, $m['task_hours']['value'], .001);
        $this->assertSame('estimate', $m['task_hours']['basis']);
        $this->assertEqualsWithDelta(2888.9, $m['labour_cost']['value'], .1);
    }

    public function test_missing_unknown_and_zero_inputs_give_no_figure(): void
    {
        $u = ['basis' => 'unknown', 'value' => null];
        $n = fn ($v) => ['basis' => 'exact', 'value' => $v];
        $this->assertSame([], Metrics::from([]));
        $this->assertSame([], Metrics::from(['enquiries' => $n(0), 'enquiries_missed' => $n(0), 'enquiries_won' => $n(0), 'volume_normal' => $n(0), 'volume_busy' => $n(9)]));
        $this->assertSame([], Metrics::from(['enquiries' => $u, 'enquiries_missed' => $n(3), 'task_people' => $n(2), 'task_times' => $u, 'task_minutes' => $n(5)], 100));
        $this->assertArrayNotHasKey('labour_cost', Metrics::from(['task_people' => $n(1), 'task_times' => $n(1), 'task_minutes' => $n(60)]));   // never an assumed wage
    }

    public function test_a_bigger_budget_does_not_change_the_offer(): void
    {
        $a = DiscoveryScenarios::all()['basic'][0];
        $e = new OfferEngine;
        $this->assertSame($e->recommend($a, []), $e->recommend(['budget_state' => 'approved', 'budget_range' => ['currency' => 'ZAR', 'amount' => 5000000]] + $a, []));
    }

    public function test_every_offer_a_rule_can_name_exists(): void
    {
        preg_match_all("/'([a-z]+_[a-z_]+|nurture)'/", implode('', preg_grep('/\[\'|=> \[/', file(app_path('Services/Discovery/OfferEngine.php')))), $m);
        $offers = array_keys(config('discovery-offers.offers'));
        $named = array_intersect(array_unique($m[1]), ['further_discovery', 'business_website', 'existing_tools', 'search_visibility', 'process_change', 'workflow_automation', 'growth_website', 'operations_system', 'cloud_devops', 'paid_discovery', 'product_mvp', 'nurture']);
        $this->assertCount(12, $named);
        $this->assertSame([], array_diff($named, $offers));
    }

    // -------------------------------------------------------------- AI

    private function reply(array $over = []): array
    {
        return $over + ['summary' => 'Enquiries go unanswered.', 'problem' => [['text' => '35 of 120 enquiries got no reply.', 'kind' => 'estimate', 'evidence' => ['enquiries_missed']]], 'causes' => [], 'risks' => [],
            'questions' => ['Who read the inbox last week?'], 'offer' => 'workflow_automation', 'offer_reason' => 'One process.', 'alternative' => 'process_change', 'confidence' => 'medium'];
    }

    private function claude(mixed $body, int $status = 200): Discovery
    {
        config(['discovery.ai.provider' => 'claude', 'discovery.ai.claude.key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response($body, $status)]);

        return $this->submitted();
    }

    private static function message(string $text, string $stop = 'end_turn'): array { return ['stop_reason' => $stop, 'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => $text]]]; }

    public function test_ai_off_sends_nothing(): void
    {
        $this->assertSame('off', $this->submitted()->report->ai_status);
        Http::assertNothingSent();
    }

    public function test_a_good_analysis_is_kept_beside_the_report_and_no_contact_details_are_sent(): void
    {
        $r = $this->claude(self::message(json_encode($this->reply())))->report;
        $this->assertSame('done', $r->ai_status);
        $this->assertSame([], $r->ai['unverified']);
        Http::assertSent(function (HttpRequest $q) {
            foreach (['Sarah', 'sarah@example.test', 'Acme Private'] as $x) $this->assertStringNotContainsString($x, $q->body());

            return $q['model'] === 'claude-opus-5-6' && $q['output_config']['format']['type'] === 'json_schema' && $q->hasHeader('x-api-key', 'test-key');
        });
    }

    public function test_invented_figures_are_flagged_and_the_rules_still_pick_the_offer(): void
    {
        $d = $this->claude(self::message(json_encode($this->reply(['summary' => 'They lose R987 654 a year.', 'offer' => 'business_platform']))));
        $this->assertSame(['987654'], $d->report->ai['unverified']);
        $this->assertSame('workflow_automation', $d->offer);
    }

    public static function badReplies(): array
    {
        return [
            'server error'     => [['error' => 'x'], 500],
            'not json'         => [self::message('Sorry, here you go'), 200],
            'refusal'          => [self::message('', 'refusal'), 200],
            'cut off'          => [self::message('{"summary":', 'max_tokens'), 200],
            'missing parts'    => [self::message('{"summary":"x"}'), 200],
            'unknown offer'    => [self::message(json_encode(['offer' => 'yacht'] + ['summary' => 'x', 'problem' => [], 'causes' => [], 'risks' => [], 'questions' => [], 'offer_reason' => 'x', 'alternative' => 'process_change', 'confidence' => 'low'])), 200],
            'made-up evidence' => [self::message(json_encode(['problem' => [['text' => 'x', 'kind' => 'fact', 'evidence' => ['bank_balance']]], 'summary' => 'x', 'causes' => [], 'risks' => [], 'questions' => [], 'offer' => 'process_change', 'offer_reason' => 'x', 'alternative' => 'process_change', 'confidence' => 'low'])), 200],
        ];
    }

    #[DataProvider('badReplies')]
    public function test_a_failed_or_malformed_analysis_leaves_the_report_standing(array $body, int $status): void
    {
        $d = $this->claude($body, $status);
        $this->assertSame('Completed', $d->status);
        $this->assertSame('failed', $d->report->ai_status);
        $this->assertNotEmpty($d->report->ai_error);
        $this->assertNull($d->report->ai);
        $this->assertSame('workflow_automation', $d->offer);
    }

    public function test_another_provider_can_be_plugged_in(): void
    {
        config(['discovery.ai.provider' => 'other']);
        $this->app->bind(AnalysisProvider::class, fn () => new class($this->reply()) implements AnalysisProvider {
            public function __construct(private array $r) {}
            public function complete(string $system, string $input, array $schema): array { return $this->r; }
        });
        $this->assertSame('done', $this->submitted()->report->ai_status);
    }
}
