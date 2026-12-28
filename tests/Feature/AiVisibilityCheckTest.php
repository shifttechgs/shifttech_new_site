<?php

namespace Tests\Feature;

use App\Mail\ContactFormNotification;
use App\Models\AiVisibilityCheck;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AiVisibilityCheckTest extends TestCase
{
    use RefreshDatabase;

    private function check(array $over = []): AiVisibilityCheck
    {
        $checks = collect(config('ai-visibility-check.checks'))->map(fn () => ['status' => 'pass', 'detail' => 'ok'])->all();
        $checks['faq_schema'] = ['status' => 'fail', 'detail' => 'No FAQ structured data found.'];

        return AiVisibilityCheck::create(array_merge([
            'url' => 'https://acme.example/', 'domain' => 'acme.example', 'business_name' => 'Acme Plumbing',
            'service' => 'plumber', 'area' => 'Milnerton', 'score' => 97,
            'result' => ['ok' => true, 'url' => 'https://acme.example/', 'checks' => $checks,
                'areas' => array_fill_keys(array_keys(config('ai-visibility-check.areas')), 90),
                'score' => 97, 'fixes' => ['faq_schema'], 'crawlers' => ['GPTBot' => true]],
        ], $over));
    }

    public function test_the_page_and_a_saved_result_render(): void
    {
        $this->get('/ai-visibility-check')->assertOk()->assertSee('Assistants name')->assertSee('they can read.')->assertSee('Six places a homepage loses the recommendation')->assertSee('An example. The businesses are made up.');

        $check = $this->check();
        $this->get("/ai-visibility-check/{$check->id}")->assertOk()
            ->assertSee('97')
            ->assertSee('Who is the best plumber in Milnerton?')
            ->assertSee('noindex, nofollow', false);
    }

    public function test_a_result_with_nothing_read_leaves_out_the_questions_it_cannot_ask(): void
    {
        $check = $this->check(['business_name' => null, 'service' => null, 'area' => null]);
        $this->assertSame([], $check->prompts());
        $this->assertSame('acme.example', $check->label());
        $this->get("/ai-visibility-check/{$check->id}")->assertOk()->assertSee('service unclear')->assertSee('Tell us, and check again');
    }

    public function test_a_run_needs_only_the_website(): void
    {
        $this->postJson('/ai-visibility-check/run', ['honeypot' => '', 'form_start_time' => time() - 10])
            ->assertStatus(422)->assertJsonValidationErrors('url')->assertJsonMissingValidationErrors(['name', 'service', 'area']);
    }

    public function test_an_unknown_result_is_not_found(): void
    {
        $this->get('/ai-visibility-check/00000000-0000-0000-0000-000000000000')->assertNotFound();
    }

    public function test_a_review_request_creates_a_lead_and_emails_sales(): void
    {
        Mail::fake();
        $check = $this->check();

        $this->postJson("/ai-visibility-check/{$check->id}/review", [
            'name' => 'Thandi M', 'email' => 'thandi@example.com', 'phone' => '0215550123',
            'honeypot' => '', 'form_start_time' => time() - 20,
        ])->assertOk()->assertJson(['success' => true]);

        $lead = Lead::firstOrFail();
        $this->assertSame('Acme Plumbing', $lead->company);
        $this->assertSame(['Visibility'], $lead->services_interested);
        $this->assertStringContainsString('AI visibility check: 97/100', $lead->message);
        $this->assertStringContainsString('FAQ marked up for machines', $lead->message);
        $this->assertSame($lead->lead_id, $check->fresh()->lead_id);
        Mail::assertSent(ContactFormNotification::class);
    }

    public function test_a_review_sent_too_fast_is_treated_as_a_bot(): void
    {
        Mail::fake();
        $check = $this->check();

        $this->postJson("/ai-visibility-check/{$check->id}/review", [
            'name' => 'Bot', 'email' => 'bot@example.com', 'honeypot' => '', 'form_start_time' => time(),
        ])->assertStatus(422);

        $this->assertSame(0, Lead::count());
        Mail::assertNothingSent();
    }

    public function test_the_speed_score_is_saved_once(): void
    {
        $check = $this->check();
        $this->postJson("/ai-visibility-check/{$check->id}/speed", ['score' => 64])->assertOk();
        $this->postJson("/ai-visibility-check/{$check->id}/speed", ['score' => 99])->assertOk();
        $this->assertSame(64, $check->fresh()->speed);
    }

    public function test_a_run_refuses_an_internal_address_without_fetching_it(): void
    {
        $this->postJson('/ai-visibility-check/run', [
            'url' => 'http://127.0.0.1/', 'honeypot' => '', 'form_start_time' => time() - 10,
        ])->assertStatus(422)->assertJsonValidationErrors('url');

        $this->assertSame(0, AiVisibilityCheck::count());
    }

    public function test_old_results_are_pruned_unless_a_review_was_requested(): void
    {
        $old = $this->check();
        $kept = $this->check(['lead_id' => 'LEA-TEST0001']);
        $fresh = $this->check();
        AiVisibilityCheck::whereIn('id', [$old->id, $kept->id])->update(['created_at' => now()->subDays(91)]);

        $this->artisan('aivis:prune')->assertSuccessful();

        $this->assertNull(AiVisibilityCheck::find($old->id));
        $this->assertNotNull(AiVisibilityCheck::find($kept->id));
        $this->assertNotNull(AiVisibilityCheck::find($fresh->id));
    }
}
