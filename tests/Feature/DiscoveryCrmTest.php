<?php

namespace Tests\Feature;

use App\Mail\DiscoveryMail;
use App\Models\BusinessClient;
use App\Models\Discovery;
use App\Models\Lead;
use App\Models\User;
use App\Services\Discovery\CrmGateway;
use App\Services\Discovery\DiscoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The staff side: access, invitations by hand, review, CRM updates. */
class DiscoveryCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function user(array $over = []): User
    {
        $u = User::factory()->create();
        $u->forceFill($over + ['role' => 'Admin', 'is_active' => true, 'business_id' => 'ST-001'])->save();

        return $u;
    }

    private function completed(): Discovery
    {
        $lead = Lead::create(['source' => 'website', 'name' => 'Sarah Example', 'email' => 'sarah@example.test', 'company' => 'ABC Cleaning', 'message' => 'Website please', 'status' => 'New']);
        $d = app(DiscoveryService::class)->create($lead, 'website');
        $d->update(['answers' => DiscoveryScenarios::all()['cleaning'][0], 'started_at' => now()->subMinutes(6), 'invited_at' => now()->subHour()]);
        app(DiscoveryService::class)->submit($d);

        return $d->fresh();
    }

    public function test_only_allowed_active_staff_get_in(): void
    {
        $d = $this->completed();
        $this->get('/luminii/discovery')->assertRedirect();
        foreach ([['role' => 'Technician'], ['role' => 'Accountant']] as $who) {
            $this->actingAs($this->user($who))->get('/luminii/discovery')->assertForbidden();
            $this->get("/luminii/discovery/{$d->reference}")->assertForbidden();
            $this->patch("/luminii/discovery/{$d->reference}", ['outcome' => 'qualified'])->assertForbidden();
        }
        $this->actingAs($this->user(['role' => 'Admin', 'is_active' => false]))->get('/luminii/discovery')->assertRedirect('/useluminii/login');
        $this->actingAs($this->user(['role' => 'SalesRep']))->get('/luminii/discovery')->assertOk()->assertSee('ABC Cleaning');
    }

    public function test_another_business_cannot_see_or_change_it(): void
    {
        $d = $this->completed();
        $this->actingAs($this->user(['business_id' => 'OTHER-1']));
        $this->get('/luminii/discovery')->assertOk()->assertDontSee('ABC Cleaning');
        $this->get("/luminii/discovery/{$d->reference}")->assertNotFound();
        $this->patch("/luminii/discovery/{$d->reference}", ['outcome' => 'qualified'])->assertNotFound();
        $this->post("/luminii/discovery/{$d->reference}/link")->assertNotFound();
        $this->assertNull($d->fresh()->outcome);
    }

    public function test_the_pages_render_and_escape_answers(): void
    {
        $d = $this->completed();
        $d->update(['notes' => '<b>x</b>', 'submission' => array_merge($d->submission, [['key' => 'x', 'screen' => 'about', 'section' => 'S', 'question' => 'Q', 'answer' => '<img src=x onerror=1>', 'basis' => null]])]);
        $this->actingAs($this->user());
        foreach (['active', 'review', 'pending', 'all', 'Expired'] as $s) $this->get("/luminii/discovery?status=$s&q=ABC")->assertOk();
        $this->get('/luminii/discovery/create')->assertOk();
        $this->get("/luminii/discovery/{$d->reference}")->assertOk()->assertSee('29.2%')->assertSee('Still unknown')
            ->assertDontSee('<img src=x', false)->assertDontSee(basename($d->link()));
        $this->get(route('crm.leads.show', $d->lead))->assertOk()->assertSee('Review answers');
    }

    public function test_staff_invite_someone_new_an_existing_client_and_a_lead(): void
    {
        $this->actingAs($this->user());
        $this->post('/luminii/discovery', ['who' => 'new', 'name' => 'Ben New', 'email' => 'ben@example.test', 'channel' => 'whatsapp', 'send' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $d = Discovery::latest('id')->first();
        $this->assertSame(['whatsapp', 'Invited', 'manual'], [$d->channel, $d->status, $d->lead->source]);
        Mail::assertSent(DiscoveryMail::class, 1);

        $this->post('/luminii/discovery', ['who' => 'lead', 'lead_id' => $d->lead_id, 'send' => 0])->assertRedirect();
        $this->assertSame('NotSent', Discovery::latest('id')->first()->status);

        $c = BusinessClient::create(['firstname' => 'Cara', 'lastname' => 'Client', 'email' => 'cara@example.test', 'company' => 'Cara Co', 'client_type' => 'Client', 'user_id' => auth()->id()]);
        $this->post('/luminii/discovery', ['who' => 'client', 'client_id' => $c->client_id])->assertRedirect();
        $d = Discovery::latest('id')->first();
        $this->assertSame(['client', $c->client_id, null], [$d->channel, $d->client_id, $d->lead_id]);
        $this->get("/luminii/discovery/{$d->reference}")->assertOk()->assertSee('Cara Co');

        $this->post('/luminii/discovery', ['who' => 'new', 'channel' => 'pigeon'])->assertSessionHasErrors(['name', 'channel']);
    }

    public function test_link_actions(): void
    {
        $this->actingAs($this->user());
        $lead = Lead::create(['source' => 'call', 'name' => 'Ben Call', 'phone' => '021', 'status' => 'New']);
        $d = app(DiscoveryService::class)->create($lead, 'call');
        $act = fn ($a) => $this->post("/luminii/discovery/{$d->reference}/$a");

        $act('resend')->assertSessionHas('error');   // no email address
        $act('link')->assertOk()->assertJson(['link' => $d->link()]);
        $this->assertSame('Invited', $d->fresh()->status);
        $act('revoke');
        $this->assertSame('Revoked', $d->fresh()->status);
        $act('link')->assertStatus(409);
        $act('regenerate');
        $this->assertSame('open', $d->fresh()->linkState());
        $this->assertNotSame($d->link(), $d->fresh()->link());
        $act('nonsense')->assertNotFound();
    }

    public function test_qualifying_moves_the_lead_and_starts_a_proposal_without_winning_it(): void
    {
        $d = $this->completed();
        $this->actingAs($this->user());
        $this->post("/luminii/discovery/{$d->reference}/proposal")->assertSessionHas('error');
        $this->patch("/luminii/discovery/{$d->reference}", ['outcome' => 'qualified', 'approved_offer' => 'workflow_automation', 'notes' => 'Good fit'])->assertSessionHas('success');
        $d->refresh();
        $this->assertSame(['Reviewed', 'Qualified', 'Reviewed'], [$d->status, $d->lead->status, $d->lead->discovery_status]);
        $this->assertNotNull($d->reviewed_at);

        $this->post("/luminii/discovery/{$d->reference}/proposal")->assertRedirect(route('crm.quotes.create', ['client_id' => BusinessClient::first()->client_id]));
        $this->post("/luminii/discovery/{$d->reference}/proposal");
        $this->assertSame(1, BusinessClient::count());
        $this->assertSame('Qualified', $d->lead->fresh()->status);

        $d->lead->fresh()->update(['status' => 'Converted']);
        $this->assertSame(1, $d->events()->where('name', 'deal_won')->count());
        $this->get('/luminii/discovery?status=all')->assertOk();
    }

    public function test_qualifying_never_moves_a_lead_backwards(): void
    {
        $d = $this->completed();
        $d->lead->update(['status' => 'Proposal Sent']);
        $this->actingAs($this->user())->patch("/luminii/discovery/{$d->reference}", ['outcome' => 'qualified']);
        $this->assertSame('Proposal Sent', $d->lead->fresh()->status);
    }

    public function test_reports_are_kept_by_version_and_staff_cost_makes_a_new_one(): void
    {
        $d = $this->completed();
        $this->actingAs($this->user())->post("/luminii/discovery/{$d->reference}/report")->assertSessionHas('success');
        $this->patch("/luminii/discovery/{$d->reference}", ['hourly_cost' => 120]);
        $this->assertSame([3, 2, 1], $d->reports()->pluck('version')->all());
        $this->get("/luminii/discovery/{$d->reference}?v=1")->assertOk();
        $this->get("/luminii/discovery/{$d->reference}?v=9")->assertNotFound();
    }

    public function test_a_crm_failure_keeps_the_answers_shows_up_and_can_be_retried(): void
    {
        $this->mock(CrmGateway::class)->shouldReceive('sync')->andThrow(new \RuntimeException('CRM is down'));
        $d = $this->completed();
        $this->assertSame(['Completed', 'failed'], [$d->status, $d->crm_state]);
        $this->assertStringContainsString('CRM is down', $d->crm_error);
        $this->assertNotNull($d->report);
        $this->actingAs($this->user())->get("/luminii/discovery/{$d->reference}")->assertSee('The lead could not be updated');

        $this->app->bind(CrmGateway::class, \App\Services\Discovery\LuminiiCrm::class);
        $this->post("/luminii/discovery/{$d->reference}/sync")->assertSessionHas('success');
        $this->assertSame(['synced', 'Completed'], [$d->fresh()->crm_state, $d->lead->fresh()->discovery_status]);
    }
}
