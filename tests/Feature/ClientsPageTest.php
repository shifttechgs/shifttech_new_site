<?php

namespace Tests\Feature;

use App\Models\BusinessClient;
use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The clients list: who owes, who pays every month, who has gone quiet. */
class ClientsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $u->forceFill(['role' => 'Admin', 'is_active' => true, 'business_id' => 'ST-001'])->save();
        $this->actingAs($u);
    }

    private function client(string $id, string $company, string $type = 'Client'): BusinessClient
    {
        return BusinessClient::create(['client_id' => $id, 'business_id' => 'ST-001', 'firstname' => 'Test', 'lastname' => $id, 'company' => $company, 'client_type' => $type]);
    }

    private function invoice(string $client, string $status, float $amount, int $issued, int $due, string $currency = 'ZAR'): void
    {
        Invoice::create(['client_id' => $client, 'business_id' => 'ST-001', 'status' => $status, 'currency' => $currency, 'total_amount' => $amount, 'balance' => $status === 'Paid' ? 0 : $amount,
            'invoice_date' => now()->addDays($issued), 'due_date' => now()->addDays($due), 'paid_at' => $status === 'Paid' ? now()->addDays($due) : null]);
    }

    public function test_an_empty_list_says_what_to_do(): void
    {
        $this->get(route('crm.clients.index'))->assertOk()->assertSee('No clients yet.')->assertSee('Add your first client');
    }

    public function test_late_payers_come_first_and_currencies_are_not_added_together(): void
    {
        $this->client('CLI-A', 'Alpha Test');
        $this->client('CLI-B', 'Beta Test');
        $this->client('CLI-C', 'Gamma Test');
        $this->invoice('CLI-A', 'Paid', 4000, -20, -10);
        $this->invoice('CLI-B', 'Sent', 1000, -20, -10);
        $this->invoice('CLI-B', 'Sent', 200, -20, -10, 'USD');
        $this->invoice('CLI-C', 'Sent', 500, -1, 9);

        $page = $this->get(route('crm.clients.index'))->assertOk()
            ->assertSee('2 clients owe you money.')->assertSee("R\u{00A0}1\u{00A0}000 and USD\u{00A0}200 is late.")
            ->assertSee('Start with Beta Test')->assertSee('Ask for payment');
        $this->assertSame(['Beta Test', 'Alpha Test', 'Gamma Test'], $page->viewData('clients')->pluck('company')->all());
        $this->assertSame(['Beta Test', 'Gamma Test'], $this->get(route('crm.clients.index', ['type' => 'owing']))->viewData('clients')->pluck('company')->all());
    }

    public function test_a_lead_who_has_been_invoiced_is_not_told_to_make_first_contact(): void
    {
        $this->client('CLI-A', 'Alpha Test', 'Lead');
        $this->get(route('crm.clients.index'))->assertSee('Make first contact');
        $this->invoice('CLI-A', 'Paid', 4000, -20, -10);
        $this->get(route('crm.clients.index'))->assertDontSee('Make first contact')->assertSee('Nothing needed');
    }

    public function test_quiet_clients_are_those_with_no_recent_invoice_and_nothing_recurring(): void
    {
        $this->client('CLI-A', 'Alpha Test');
        $this->client('CLI-B', 'Beta Test');
        $this->client('CLI-C', 'New Test');
        $this->invoice('CLI-A', 'Paid', 4000, -300, -290);
        $this->invoice('CLI-B', 'Paid', 4000, -300, -290);
        RecurringInvoice::create(['client_id' => 'CLI-B', 'business_id' => 'ST-001', 'frequency' => 'Monthly', 'total_amount' => 900, 'status' => 'Active', 'start_date' => now()->subMonth(), 'next_invoice_date' => now()->addWeek()]);

        $page = $this->get(route('crm.clients.index'))->assertSee('Nobody owes you money.')->assertSee('One pays you every month.')->assertSee('Check in with Alpha Test');
        $this->assertSame(['Alpha Test'], $page->viewData('quiet')->pluck('company')->all());
        $this->get(route('crm.clients.index', ['type' => 'recurring']))->assertSee('Beta Test')->assertViewHas('clients', fn ($c) => $c->total() === 1);
        $this->get(route('crm.clients.index', ['q' => 'nobody']))->assertSee('No clients match.');
    }

    public function test_the_client_page_leads_with_what_is_late_and_keeps_currencies_apart(): void
    {
        $c = $this->client('CLI-A', 'Alpha Test');
        $this->get(route('crm.clients.show', $c))->assertOk()->assertSee('Nothing needed right now.')->assertSee('Nothing invoiced yet.');

        $this->invoice('CLI-A', 'Paid', 4000, -20, -10);
        $this->invoice('CLI-A', 'Sent', 1000, -20, -10);
        $this->invoice('CLI-A', 'Sent', 300, -2, 8, 'USD');
        $this->invoice('CLI-A', 'Draft', 500, 0, 10);
        $page = $this->get(route('crm.clients.show', $c))->assertOk()->assertSee("R\u{00A0}1\u{00A0}000 is late")->assertSee('Open late invoice')->assertSee('Rand only');
        $this->assertSame(['paid' => 4000.0, 'waiting' => 0.0, 'late' => 1000.0, 'draft' => 500.0], $page->viewData('sums'));
        $this->get(route('crm.quotes.create', ['client_id' => 'CLI-A']))->assertViewHas('clientId', 'CLI-A');
    }

    public function test_saving_the_edit_form_unchanged_keeps_older_values(): void
    {
        $c = $this->client('CLI-A', 'Alpha Test');
        $c->update(['lead_source' => 'walk-in', 'communication_preference' => 'Carrier pigeon']);
        $html = $this->get(route('crm.clients.edit', $c))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option\s+selected>Walk-in</', $html);
        $this->assertMatchesRegularExpression('/<option\s+selected>Carrier pigeon</', $html);
    }

    public function test_the_form_adds_a_client_and_marks_mistakes(): void
    {
        $this->get(route('crm.clients.create'))->assertOk()->assertSee('value="South Africa"', false);
        $this->from(route('crm.clients.create'))->followingRedirects()->post(route('crm.clients.store'), ['firstname' => 'Ann', 'lastname' => '', 'client_type' => 'Client'])
            ->assertSee('Not saved yet.')->assertSee('value="Ann"', false);
        $this->post(route('crm.clients.store'), ['firstname' => 'Ann', 'lastname' => 'Example', 'client_type' => 'Client'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('business_clients', ['firstname' => 'Ann', 'client_type' => 'Client']);
    }
}
