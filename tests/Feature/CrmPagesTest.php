<?php

namespace Tests\Feature;

use App\Mail\TeamMemberInvite;
use App\Models\BusinessClient;
use App\Models\BusinessService;
use App\Models\ClientRequest;
use App\Models\Quote;
use App\Models\RecurringInvoice;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CrmPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->actingAs($this->me = User::factory()->create(['role' => 'Admin', 'is_active' => true]));
    }

    private function client(): BusinessClient
    {
        return BusinessClient::create(['client_id' => 'CLI-A', 'business_id' => 'ST-001', 'firstname' => 'Test', 'lastname' => 'Person', 'company' => 'Alpha', 'email' => 'a@example.test']);
    }

    private function quoteData(array $extra = []): array
    {
        return $extra + ['client_id' => 'CLI-A', 'job_title' => 'Site', 'quote_date' => '2026-12-01', 'expiry_date' => '2026-12-31', 'items' => [
            ['description' => 'Design', 'quantity' => 2, 'unit_price' => 500], ['description' => '', 'quantity' => 1, 'unit_price' => 0],
        ]];
    }

    public function test_every_page_opens_with_nothing_in_it(): void
    {
        foreach (['quotes.index', 'quotes.create', 'requests.index', 'requests.create', 'recurring.index', 'recurring.create', 'expenses.index', 'expenses.create', 'services.index', 'services.create',
            'team.index', 'team.create', 'users.index', 'users.create', 'notifications.index', 'settings', 'reports', 'calendar', 'pipeline', 'projects.index', 'projects.create', 'time.index'] as $page) {
            $this->assertSame(200, $this->get(route("crm.$page"))->status(), $page);
        }
    }

    public function test_a_quote_from_a_request_is_linked_to_it_and_blank_lines_are_dropped(): void
    {
        $this->client();
        $r = ClientRequest::create(['client_id' => 'CLI-A', 'title' => 'Booking', 'status' => 'New', 'priority' => 'High', 'business_id' => 'ST-001']);
        $this->post(route('crm.quotes.store'), $this->quoteData(['source_request_id' => $r->id]))->assertSessionHasNoErrors()->assertRedirect();
        $q = Quote::with('items')->firstOrFail();
        $this->assertSame($r->request_id, $q->request_id);
        $this->assertEquals(1000, $q->grand_total);
        $this->assertCount(1, $q->items);
        $this->assertSame('Quoted', $r->fresh()->status);
        Mail::assertNothingOutgoing();
        foreach (['show', 'edit'] as $page) {
            $this->get(route("crm.quotes.$page", $q))->assertOk();
        }
    }

    public function test_a_quote_that_ends_before_it_starts_is_refused(): void
    {
        $this->client();
        $this->post(route('crm.quotes.store'), $this->quoteData(['expiry_date' => '2026-11-01']))->assertSessionHasErrors('expiry_date');
        $this->assertSame(0, Quote::count());
    }

    public function test_requests_can_be_opened_changed_and_deleted(): void
    {
        $this->client();
        $r = ClientRequest::create(['client_id' => 'CLI-A', 'title' => 'Booking', 'status' => 'New', 'priority' => 'Urgent', 'business_id' => 'ST-001']);
        $this->get(route('crm.requests.index'))->assertOk()->assertSee('Read it now');
        $this->get(route('crm.requests.show', $r))->assertOk()->assertSee('Booking')->assertSee('Alpha');
        $this->get(route('crm.requests.edit', $r))->assertOk()->assertSee('Booking');
        $this->put(route('crm.requests.update', $r), ['title' => 'Online booking', 'status' => 'InReview', 'priority' => 'High'])->assertSessionHasNoErrors();
        $this->assertSame('Online booking', $r->fresh()->title);
        $this->delete(route('crm.requests.destroy', $r));
        $this->assertNull(ClientRequest::find($r->id));
    }

    public function test_team_members_can_be_edited_and_a_new_invite_changes_the_password(): void
    {
        $u = User::factory()->create(['role' => 'Engineer', 'is_active' => true]);
        $m = TeamMember::create(['user_id' => $u->id, 'role' => 'Engineer', 'is_active' => true, 'business_id' => 'ST-001']);
        $this->get(route('crm.team.edit', $m))->assertOk()->assertSee($u->email);
        $old = $u->password;
        $this->post(route('crm.team.invite', $m))->assertSessionHas('success');
        Mail::assertSent(TeamMemberInvite::class, fn ($mail) => $mail->hasTo($u->email) && str_contains($mail->render(), $mail->tempPassword) && \Illuminate\Support\Facades\Hash::check($mail->tempPassword, $u->fresh()->password));
        $this->assertNotSame($old, $u->fresh()->password);
        $this->put(route('crm.team.update', $m), ['role' => 'Support'])->assertSessionHasNoErrors();
        $this->assertSame('Support', $m->fresh()->role);
        $this->assertFalse((bool) $u->fresh()->is_active);
    }

    public function test_a_service_can_be_switched_off(): void
    {
        $s = BusinessService::create(['name' => 'Hosting', 'unit_type' => 'month', 'unit_price' => 100, 'is_active' => true, 'business_id' => 'ST-001']);
        $this->put(route('crm.services.update', $s), ['name' => 'Hosting', 'unit_type' => 'month', 'unit_price' => 100])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $s->fresh()->is_active);
    }

    public function test_you_cannot_lock_yourself_out(): void
    {
        $this->put(route('crm.users.update', $this->me), ['name' => 'Me', 'email' => $this->me->email, 'role' => 'Admin'])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $this->me->fresh()->is_active);
    }

    public function test_a_recurring_invoice_adds_up_its_lines(): void
    {
        $this->client();
        $this->post(route('crm.recurring.store'), ['client_id' => 'CLI-A', 'frequency' => 'Monthly', 'status' => 'Active', 'start_date' => now()->addDay()->toDateString(), 'items' => [['description' => 'Care plan', 'quantity' => 2, 'unit_price' => 175]]])->assertSessionHasNoErrors();
        $r = RecurringInvoice::firstOrFail();
        $this->assertEquals(350, $r->total_amount);
        $this->get(route('crm.recurring.show', $r))->assertOk()->assertDontSee('The lines add up');
        $this->get(route('crm.recurring.edit', $r))->assertOk();
    }
}
