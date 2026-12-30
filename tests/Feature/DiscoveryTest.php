<?php

namespace Tests\Feature;

use App\Mail\DiscoveryMail;
use App\Models\Discovery;
use App\Models\Lead;
use App\Services\Discovery\DiscoveryService;
use App\Services\Discovery\Questionnaire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The client's side: link, answers, submission, emails, reminders. All data is made up. */
class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['mail.contact_to' => 'sales@example.test', 'mail.contact_cc' => []]);
    }

    private function lead(array $over = []): Lead
    {
        return Lead::create($over + ['source' => 'website', 'name' => 'Sarah Example', 'email' => 'sarah@example.test', 'company' => 'ABC Cleaning Services',
            'message' => 'We need a new website.', 'status' => 'New', 'priority' => 'Normal']);
    }

    private function discovery(array $over = []): Discovery
    {
        $d = app(DiscoveryService::class)->create($this->lead(), 'website');
        if ($over) $d->update($over);

        return $d;
    }

    private function open(Discovery $d): static
    {
        $this->get($d->link())->assertRedirect(route('discovery.show'));

        return $this;
    }

    private function send(Discovery $d, string $what, array $data = []): TestResponse
    {
        return $this->postJson("/discovery/$what", $data + ['ref' => $d->reference]);
    }

    private function fill(Discovery $d, array $answers): Discovery
    {
        $d->update(['answers' => $answers, 'started_at' => now()->subMinutes(6), 'status' => 'InProgress']);

        return $d;
    }

    // -------------------------------------------------------------- the link

    public function test_an_invitation_has_an_opaque_link_and_stores_only_its_hash_in_the_clear(): void
    {
        $d = $this->discovery();
        $token = basename($d->link());

        $this->assertSame(48, strlen($token));
        $this->assertStringNotContainsString((string) $d->lead_id, $d->link());
        $row = (array) \DB::table('discoveries')->first();
        $this->assertSame(hash('sha256', $token), $row['token_hash']);
        $this->assertStringNotContainsString($token, json_encode($row));
        $this->assertTrue($d->expires_at->isSameDay(now()->addDays(14)));
    }

    public function test_a_valid_link_opens_a_clean_private_page_and_changes_nothing(): void
    {
        $d = $this->discovery();
        $before = \DB::table('discoveries')->first();
        $page = $this->open($d)->get('/discovery')->assertOk()
            ->assertSee('Hi Sarah, let’s get to know ABC Cleaning Services.')->assertSee('We need a new website.')
            ->assertDontSee('googletagmanager')->assertDontSee(basename($d->link()));

        $this->assertEquals($before, \DB::table('discoveries')->first());   // a mail scanner opening it starts nothing
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $page->headers->get('Referrer-Policy'));
        $this->assertStringContainsString('noindex', $page->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString("default-src 'self'", $page->headers->get('Content-Security-Policy'));
    }

    public function test_invalid_expired_and_revoked_links_explain_themselves(): void
    {
        $this->get('/discovery/' . str_repeat('x', 48))->assertNotFound()->assertSee('We can’t find this link.');
        $this->get('/discovery/12')->assertNotFound();
        $this->get('/discovery')->assertNotFound()->assertSee('Please open your link again.');

        $d = $this->discovery(['expires_at' => now()->subMinute()]);
        $this->get($d->link())->assertStatus(410)->assertSee('This link has expired.')->assertDontSee('Sarah');
        $d->update(['expires_at' => now()->addDay(), 'revoked_at' => now()]);
        $this->get($d->link())->assertStatus(410)->assertSee('This link is no longer in use.');
    }

    public function test_expiry_or_revocation_part_way_stops_saving(): void
    {
        $d = $this->discovery();
        $this->open($d);
        $d->update(['expires_at' => now()->subMinute()]);
        $this->send($d, 'save', ['screen' => 'about', 'answers' => ['business_does' => 'Cleaning']])->assertStatus(409)->assertJson(['state' => 'expired']);
        $d->update(['expires_at' => now()->addDay()]);
        app(DiscoveryService::class)->revoke($d);
        $this->send($d, 'save', ['screen' => 'about', 'answers' => []])->assertStatus(409)->assertJson(['state' => 'revoked']);
        $this->assertNull($d->fresh()->answers);
    }

    public function test_a_new_link_ends_the_old_one_and_keeps_the_answers(): void
    {
        $d = $this->discovery();
        $old = $d->link();
        $this->open($d)->send($d, 'save', ['screen' => 'about', 'answers' => ['business_does' => 'Cleaning']])->assertOk();
        app(DiscoveryService::class)->regenerate($d->refresh());

        $this->get($old)->assertNotFound();
        $this->send($d, 'save', ['screen' => 'about', 'answers' => []])->assertUnauthorized();
        $this->open($d->fresh())->get('/discovery')->assertOk()->assertSee('Welcome back, Sarah.');
        $this->assertSame('Cleaning', $d->fresh()->answers['business_does']);
    }

    public function test_no_session_or_another_clients_session_cannot_read_or_write(): void
    {
        $a = $this->discovery();
        $b = app(DiscoveryService::class)->create($this->lead(['email' => 'b@example.test', 'name' => 'Ben Other']), 'website');
        foreach (['start', 'save', 'review', 'submit'] as $x) $this->send($a, $x, ['screen' => 'about', 'answers' => []])->assertUnauthorized();
        $this->open($b);
        $this->send($a, 'save', ['screen' => 'about', 'answers' => ['business_does' => 'Mine']])->assertUnauthorized();
        $this->assertNull($a->fresh()->answers);
        $this->assertNull($b->fresh()->answers);
    }

    // -------------------------------------------------------------- answering

    public function test_answers_save_as_they_type_and_resume_later(): void
    {
        $d = $this->discovery();
        $this->open($d)->send($d, 'start')->assertOk();
        $this->assertSame('Started', $d->fresh()->status);
        $this->send($d, 'save', ['screen' => 'about', 'answers' => ['business_does' => 'We clean offices']])->assertOk()->assertJson(['errors' => []]);

        $this->flushSession();
        $this->open($d)->get('/discovery')->assertSee('Welcome back, Sarah.')->assertSee('We clean offices');
        $this->send($d, 'start')->assertOk();
        $d->refresh();
        $this->assertSame('InProgress', $d->status);
        $this->assertSame('InProgress', $d->lead->discovery_status);
        $this->assertGreaterThan(0, $d->progress);
        $this->assertEqualsCanonicalizing(['created', 'discovery_started', 'discovery_saved', 'discovery_resumed'], $d->events->pluck('name')->all());
    }

    public function test_required_questions_count_on_continue_but_not_while_typing(): void
    {
        $d = $this->discovery();
        $this->open($d);
        $this->send($d, 'save', ['screen' => 'about', 'answers' => ['business_does' => ' ']])->assertJson(['errors' => []]);
        $this->send($d, 'save', ['screen' => 'about', 'answers' => ['business_does' => ' '], 'complete' => true])
            ->assertJsonStructure(['errors' => ['business_does', 'business_type']])->assertJsonMissingPath('errors.customers');
        $this->send($d, 'save', ['screen' => 'nope', 'answers' => []])->assertStatus(422);
    }

    public function test_only_known_values_are_stored(): void
    {
        $d = $this->discovery();
        $this->open($d);
        $this->send($d, 'save', ['screen' => 'about', 'answers' => ['business_type' => 'hacker', 'business_does' => '<script>alert(1)</script>', 'status' => 'Completed', 'trigger' => 'other screen']])->assertOk();
        $this->assertSame(['business_does' => '<script>alert(1)</script>'], $d->fresh()->answers);
        $this->get('/discovery')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_numbers_keep_unknown_apart_from_zero_and_read_local_formats(): void
    {
        $q = new Questionnaire(1);
        $this->assertSame(['basis' => 'unknown', 'value' => null], $q->clean('enquiries', ['basis' => 'unknown', 'value' => '9']));
        $this->assertSame(['basis' => 'exact', 'value' => 0], $q->clean('enquiries', ['basis' => 'exact', 'value' => '0']));
        $this->assertSame(1200.5, $q->clean('sale_value', ['value' => 'R 1 200,50'])['value']);
        $this->assertEquals(1200, $q->clean('sale_value', ['value' => '1,200'])['value']);
        $this->assertNull($q->clean('enquiries', ['value' => '-4']));
        $this->assertNull($q->clean('enquiries', ['value' => 'lots']));
        $this->assertArrayHasKey('enquiries_missed', $q->errors(['areas' => ['followup'], 'enquiries' => ['basis' => 'exact', 'value' => 5], 'enquiries_missed' => ['basis' => 'exact', 'value' => 9]], 'enquiries'));
        $this->assertSame([], $q->errors(['areas' => ['followup'], 'enquiries' => ['basis' => 'unknown', 'value' => null]], 'enquiries'));
    }

    public function test_the_questions_follow_the_answers(): void
    {
        $q = new Questionnaire(1);
        $screens = fn (array $a) => array_keys($q->visible($a));
        $this->assertContains('enquiries', $screens(['areas' => ['followup']]));
        $this->assertNotContains('task', $screens(['areas' => ['followup']]));
        $this->assertContains('task_time', $screens(['areas' => ['admin']]));
        $this->assertContains('struggle', $screens(['areas' => ['performance']]));
        $this->assertContains('demand', $screens(['areas' => ['product']]));
        $this->assertContains('own_words', $screens(['areas' => ['unsure']]));
        $this->assertContains('primary', $screens(['areas' => ['admin', 'found']]));
        $this->assertContains('website', $screens(['areas' => ['admin', 'found'], 'primary_area' => 'found']));
    }

    public function test_every_rule_points_at_a_real_question(): void
    {
        $q = new Questionnaire(1);
        foreach ($q->screens as $sk => $s) {
            $this->assertArrayHasKey($s['section'], $q->sections, $sk);
            foreach ([$s, ...array_values($s['fields'])] as $x) {
                foreach ($x['if'] ?? [] as $rule) {
                    if ($rule[0] === 'focus') { $this->assertSame([], array_diff($rule[2], array_keys($q->field('areas')['options']))); continue; }
                    $this->assertNotNull($f = $q->field($rule[0]), $rule[0]);
                    if (isset($rule[2])) $this->assertSame([], array_diff($rule[2], array_map('strval', array_keys($f['options']))));
                }
            }
        }
    }

    public function test_changing_an_answer_drops_what_no_longer_applies(): void
    {
        $d = $this->fill($this->discovery(), ['enquiries' => ['basis' => 'exact', 'value' => 120], 'enquiries_missed' => ['basis' => 'exact', 'value' => 60]] + DiscoveryScenarios::common() + ['areas' => ['followup']]);
        $this->open($d);
        $this->send($d, 'save', ['screen' => 'areas', 'answers' => ['areas' => ['unsure']], 'complete' => true])->assertOk();
        $this->send($d, 'save', ['screen' => 'own_words', 'answers' => ['own_words' => 'Finding paperwork'], 'complete' => true])->assertOk();
        $this->assertArrayHasKey('enquiries', $d->fresh()->answers);   // still there if they change back

        $this->send($d, 'submit')->assertJson(['errors' => []]);
        $d->refresh();
        $this->assertArrayNotHasKey('enquiries', $d->answers);
        $this->assertNotContains('enquiries', array_column($d->submission, 'key'));
        $this->assertSame([], $d->report->body['metrics']);
        $this->assertSame('further_discovery', $d->offer);
    }

    // -------------------------------------------------------------- submitting

    public function test_submitting_an_unfinished_one_points_to_the_first_gap(): void
    {
        $d = $this->fill($this->discovery(), ['business_does' => 'Cleaning', 'business_type' => 'services']);
        $this->open($d)->send($d, 'submit')->assertOk()->assertJson(['screen' => 'channels']);
        $this->assertNull($d->fresh()->completed_at);
        Mail::assertNothingSent();
    }

    public function test_submitting_twice_counts_once(): void
    {
        $d = $this->fill($this->discovery(), DiscoveryScenarios::all()['cleaning'][0]);
        $this->open($d);
        $this->send($d, 'review')->assertOk()->assertJsonFragment(['question' => 'How many enquiries did you get?', 'answer' => '120 enquiries last month (estimate)']);
        $this->send($d, 'submit')->assertOk()->assertJson(['errors' => [], 'screen' => null]);
        $this->send($d, 'submit')->assertOk();

        $d->refresh();
        $this->assertSame('Completed', $d->status);
        $this->assertSame('Completed', $d->lead->discovery_status);
        $this->assertSame(1, $d->reports()->count());
        $this->assertSame(1, $d->events()->where('name', 'discovery_completed')->count());
        Mail::assertSent(DiscoveryMail::class, 2);
        Mail::assertSent(DiscoveryMail::class, fn ($m) => $m->kind === 'confirmation' && $m->hasTo('sarah@example.test'));
        Mail::assertSent(DiscoveryMail::class, fn ($m) => $m->kind === 'internal' && $m->hasTo('sales@example.test'));

        // a completed one shows the thank-you and takes no more answers
        $this->send($d, 'save', ['screen' => 'about', 'answers' => ['business_does' => 'Changed']])->assertStatus(409);
        $this->get('/discovery')->assertOk()->assertSee('Thank you, Sarah.')->assertDontSee('Lead response');
        $this->assertNotSame('Changed', $d->fresh()->answers['business_does']);
    }

    public function test_the_client_never_sees_internal_findings(): void
    {
        $d = $this->fill($this->discovery(), DiscoveryScenarios::all()['cleaning'][0]);
        $this->open($d);
        $out = $this->send($d, 'submit')->getContent() . $this->get('/discovery')->getContent();
        foreach (config('discovery-offers.offers') as $o) $this->assertStringNotContainsString($o['name'], $out);
        $this->assertStringNotContainsString('confidence', $out);
    }

    // -------------------------------------------------------------- emails

    public function test_the_invitation_email(): void
    {
        $d = $this->discovery();
        app(DiscoveryService::class)->invite($d);
        Mail::assertSent(DiscoveryMail::class, function (DiscoveryMail $m) use ($d) {
            $m->assertHasSubject('Let’s understand your business, Sarah');
            $m->assertSeeInHtml($d->link());
            $m->assertSeeInText($d->link());
            $m->assertSeeInHtml('takes approximately 5–8 minutes');

            return $m->kind === 'invitation' && $m->hasTo('sarah@example.test');
        });
        $this->assertSame('Invited', $d->fresh()->status);
        $this->assertNotNull($d->fresh()->invited_at);
    }

    public function test_the_internal_email_links_to_the_report_without_the_answers(): void
    {
        $d = $this->fill($this->discovery(), DiscoveryScenarios::all()['cleaning'][0]);
        $m = new DiscoveryMail($d, 'internal');
        $m->assertSeeInHtml($d->reference)->assertSeeInHtml('Following up with customers')->assertSeeInHtml(route('crm.discovery.show', $d));
        $m->assertDontSeeInHtml($d->answers['trigger'])->assertDontSeeInHtml(basename($d->link()));
    }

    public function test_a_failed_email_is_visible_and_can_be_sent_again(): void
    {
        $d = $this->discovery();
        Mail::shouldReceive('to')->twice()->andThrow(new \RuntimeException('Connection refused'));
        app(DiscoveryService::class)->invite($d);
        $m = $d->messages()->first();
        $this->assertSame('failed', $m->status);
        $this->assertStringContainsString('Connection refused', $m->error);
        $this->assertNull($d->fresh()->invited_at);
        app(DiscoveryService::class)->retryEmails($d);
        $this->assertSame(1, $d->messages()->count());
    }

    public function test_two_reminders_then_no_more(): void
    {
        $d = $this->discovery();
        app(DiscoveryService::class)->invite($d);
        $kinds = fn () => $d->messages()->where('kind', 'like', 'reminder%')->where('status', 'sent')->reorder('id')->pluck('kind')->all();
        $at = function (int $hours) use ($d) { $this->travelTo($d->fresh()->created_at->addHours($hours)); $this->artisan('discovery:tick'); $this->artisan('discovery:tick'); };

        $at(47); $this->assertSame([], $kinds());
        $at(49); $this->assertSame(['reminder_1'], $kinds());
        $at(121); $this->assertSame(['reminder_1', 'reminder_2'], $kinds());
        $at(240); $this->assertCount(2, $kinds());
        $at(24 * 15); $this->assertCount(2, $kinds());
        $this->assertSame('Expired', $d->fresh()->status);
        $this->assertSame('Expired', $d->lead->fresh()->discovery_status);
    }

    public function test_no_reminder_after_completion_or_revocation(): void
    {
        foreach (['completed_at' => 'Completed', 'revoked_at' => 'Revoked'] as $col => $status) {
            $d = $this->discovery(['invited_at' => now()->subDays(6), 'status' => $status, $col => now()]);
            $this->artisan('discovery:tick');
            $this->assertSame(0, $d->messages()->count());

            // one already waiting in the queue is dropped as well
            app(DiscoveryService::class)->email($d, 'reminder_1');
            $this->assertSame('skipped', $d->messages()->first()->status);
        }
        Mail::assertNothingSent();
    }

    public function test_old_records_are_deleted_with_everything_attached(): void
    {
        $old = $this->discovery(['expires_at' => now()->subDays(91)]);
        $keep = $this->discovery(['expires_at' => now()->subDays(89)]);
        $done = $this->discovery(['expires_at' => now()->subYears(3), 'completed_at' => now()->subYears(3)]);
        $this->artisan('discovery:prune');
        $this->assertNull($old->fresh());
        $this->assertSame(0, \DB::table('discovery_events')->where('discovery_id', $old->id)->count());
        $this->assertNotNull($keep->fresh());
        $this->assertNotNull($done->fresh());   // completed ones wait for a decision
        config(['discovery.retention.completed_days' => 365]);
        $this->artisan('discovery:prune');
        $this->assertNull($done->fresh());
    }

    // -------------------------------------------------------------- the contact form

    private function contact(array $over = []): TestResponse
    {
        return $this->postJson(route('contact.submit'), $over + ['name' => 'Sarah Example', 'email' => 'sarah@example.test', 'message' => 'We need a website.', 'services' => ['Website'], 'form_start_time' => time() - 20, 'honeypot' => '']);
    }

    public function test_the_contact_form_works_as_before_while_auto_invite_is_off(): void
    {
        $this->contact()->assertSuccessful();
        $this->assertSame(1, Lead::count());
        $this->assertSame(0, Discovery::count());
    }

    public function test_the_contact_form_invites_once_when_switched_on(): void
    {
        config(['discovery.auto_invite' => true]);
        $this->contact()->assertSuccessful();
        $this->contact()->assertSuccessful();
        $this->assertSame(1, Discovery::count());
        $this->assertSame('Invited', Discovery::first()->status);
        Mail::assertSent(DiscoveryMail::class, 1);
    }

    public function test_a_discovery_problem_never_breaks_the_contact_form(): void
    {
        config(['discovery.auto_invite' => true]);
        $this->mock(DiscoveryService::class)->shouldReceive('inviteFromWebsite')->andThrow(new \RuntimeException('boom'));
        $this->contact()->assertSuccessful();
        $this->assertSame(1, Lead::count());
    }

    public function test_robots_and_sitemap_leave_discovery_out(): void
    {
        $this->get('/robots.txt')->assertSee('Disallow: /discovery');
        $this->get('/sitemap.xml')->assertDontSee('/discovery');
    }
}
