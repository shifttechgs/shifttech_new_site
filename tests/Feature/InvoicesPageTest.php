<?php

namespace Tests\Feature;

use App\Mail\InvoiceMail;
use App\Models\BusinessClient;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvoicesPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $user->forceFill(['role' => 'Admin', 'is_active' => true, 'business_id' => 'ST-001'])->save();
        $this->actingAs($user);
        BusinessClient::create(['client_id' => 'CLI-A', 'business_id' => 'ST-001', 'firstname' => 'Test', 'lastname' => 'Person', 'company' => 'Alpha Test', 'email' => 'a@example.test']);
    }

    private function invoice(string $id, string $status, float $total, ?int $due, string $currency = 'ZAR', ?float $balance = null): Invoice
    {
        return Invoice::create([
            'invoice_id' => $id, 'client_id' => 'CLI-A', 'business_id' => 'ST-001', 'status' => $status, 'currency' => $currency, 'total_amount' => $total,
            'balance' => $balance ?? ($status === 'Paid' ? 0 : $total), 'invoice_date' => now()->subDays(20), 'due_date' => $due === null ? null : now('Africa/Johannesburg')->addDays($due)->toDateString(),
            'paid_at' => $status === 'Paid' ? now() : null,
        ]);
    }

    public function test_late_comes_first_and_currencies_are_not_added(): void
    {
        $this->invoice('INV-PAID', 'Paid', 9000, -5);
        $this->invoice('INV-WAIT', 'Sent', 1000, 5);
        $this->invoice('INV-DRAFT', 'Draft', 500, 5);
        $this->invoice('INV-LATE', 'Sent', 700, -3);
        $this->invoice('INV-USD', 'PartiallyPaid', 350, -9, 'USD', 175);

        $page = $this->get(route('crm.invoices.index'))->assertOk()
            ->assertSee("R\u{00A0}700 and USD\u{00A0}175 is late.")->assertSee("R\u{00A0}500 hasn’t been sent.")->assertSee('3 days late')->assertSee('Part paid, 9 days late');
        $this->assertSame(['INV-USD', 'INV-LATE', 'INV-DRAFT', 'INV-WAIT', 'INV-PAID'], $page->viewData('invoices')->pluck('invoice_id')->all());
        $this->assertSame(['' => 5, 'late' => 2, 'waiting' => 1, 'Draft' => 1, 'Paid' => 1, 'Cancelled' => 0], $page->viewData('counts'));
    }

    public function test_due_today_is_not_late_and_filters_split_late_from_waiting(): void
    {
        $this->invoice('INV-TODAY', 'Sent', 100, 0);
        $this->invoice('INV-NODATE', 'Sent', 100, null);
        $this->invoice('INV-LATE', 'Sent', 100, -1);
        $ids = fn ($s) => $this->get(route('crm.invoices.index', ['status' => $s]))->assertOk()->viewData('invoices')->pluck('invoice_id')->sort()->values()->all();

        $this->assertSame(['INV-LATE'], $ids('late'));
        $this->assertSame(['INV-LATE'], $ids('Overdue'));
        $this->assertSame(['INV-NODATE', 'INV-TODAY'], $ids('waiting'));
        foreach (Invoice::all() as $i) {
            $this->assertSame($i->isLate(), Invoice::late()->whereKey($i->getKey())->exists());
        }
    }

    public function test_a_draft_past_its_due_date_says_so_and_empty_and_deleted_clients_work(): void
    {
        $this->get(route('crm.invoices.index'))->assertOk()->assertSee('No invoices yet.');
        $this->invoice('INV-OLD', 'Draft', 500, -30);
        $this->get(route('crm.invoices.index'))->assertSee('Change due date, then send');
        BusinessClient::first()->delete();
        $this->get(route('crm.invoices.index'))->assertOk()->assertSee('Deleted client');
        $this->get(route('crm.invoices.index', ['q' => 'zzz']))->assertOk()->assertSee('No invoices match.');
    }

    private function form(array $extra = []): array
    {
        return $extra + ['client_id' => 'CLI-A', 'invoice_date' => '2026-12-01', 'due_date' => '2026-12-20', 'status' => 'Draft', 'currency' => 'ZAR',
            'items' => [['description' => 'Website', 'quantity' => 2, 'unit_price' => 500], ['description' => '', 'quantity' => 1, 'unit_price' => 0]]];
    }

    public function test_a_new_invoice_is_a_draft_until_it_is_sent(): void
    {
        Mail::fake();
        $this->get(route('crm.invoices.create', ['client_id' => 'CLI-A']))->assertOk()->assertSee('Save as draft');
        $this->post(route('crm.invoices.store'), $this->form())->assertSessionHasNoErrors();
        $draft = Invoice::first();
        $this->assertSame(['Draft', 1000.0, 1000.0, 1], [$draft->status, (float) $draft->total_amount, (float) $draft->balance, $draft->items()->count()]);
        Mail::assertNothingSent();

        $this->post(route('crm.invoices.store'), $this->form(['send_immediately' => 1]))->assertSessionHas('success', 'Invoice sent to a@example.test.');
        Mail::assertSent(InvoiceMail::class, 1);
        $this->assertSame('Sent', Invoice::latest('id')->first()->status);

        BusinessClient::first()->update(['email' => null]);
        $this->post(route('crm.invoices.store'), $this->form(['send_immediately' => 1]))->assertSessionHas('error');
        $this->assertSame('Draft', Invoice::latest('id')->first()->status);
        Mail::assertSent(InvoiceMail::class, 1);
        $this->post(route('crm.invoices.store'), $this->form(['client_id' => 'CLI-NOPE', 'due_date' => '2026-11-01']))->assertSessionHasErrors(['client_id', 'due_date']);
    }

    public function test_editing_keeps_what_was_paid_and_paid_means_settled(): void
    {
        $this->post(route('crm.invoices.store'), $this->form(['status' => 'Sent']));
        $i = Invoice::first();
        $this->post(route('crm.invoices.payment', $i), ['amount' => 400, 'method' => 'EFT'])->assertSessionHas('success');
        $this->assertSame(['PartiallyPaid', 600.0], [$i->refresh()->status, (float) $i->balance]);
        $this->get(route('crm.invoices.show', $i))->assertOk()->assertSee('40%');

        $this->put(route('crm.invoices.update', $i), $this->form(['status' => 'PartiallyPaid']))->assertSessionHasNoErrors();
        $this->assertSame(['PartiallyPaid', 600.0, 400.0], [$i->refresh()->status, (float) $i->balance, (float) $i->deposit_paid]);

        $this->put(route('crm.invoices.update', $i), $this->form(['status' => 'Paid', 'paid_at' => '2026-12-05']));
        $this->assertSame(['Paid', 0.0, '2026-12-05'], [$i->refresh()->status, (float) $i->balance, $i->paid_at->toDateString()]);
        $this->put(route('crm.invoices.update', $i), $this->form(['status' => 'Draft', 'deposit_paid' => 0]));
        $this->assertSame([1000.0, null], [(float) $i->refresh()->balance, $i->paid_at]);
    }

    public function test_sending_again_keeps_part_paid_and_paying_the_rest_settles_it(): void
    {
        Mail::fake();
        $i = $this->invoice('INV-USD', 'PartiallyPaid', 350, -9, 'USD', 175);
        $i->update(['deposit_paid' => 175]);
        $i->items()->create(['description' => 'Site', 'quantity' => 1, 'unit_price' => 350, 'line_total' => 350, 'sort_order' => 0]);
        $this->post(route('crm.invoices.send', $i));
        $this->assertSame('PartiallyPaid', $i->refresh()->status);
        $this->post(route('crm.invoices.payment', $i), ['amount' => 175, 'method' => 'EFT', 'paid_at' => '2026-12-02'])->assertSessionHas('success', "USD\u{00A0}175 recorded. This invoice is paid.");
        $this->assertSame(['Paid', '2026-12-02'], [$i->refresh()->status, $i->paid_at->toDateString()]);
    }

    public function test_clients_see_the_invoice_currency_and_a_deleted_client_does_not_break_the_page(): void
    {
        $i = $this->invoice('INV-USD', 'Sent', 350, 5, 'USD');
        $i->items()->create(['description' => 'Site', 'quantity' => 1, 'unit_price' => 350, 'line_total' => 350, 'sort_order' => 0]);
        $html = (new InvoiceMail($i->load('client', 'items')))->render();
        $this->assertStringContainsString('$&nbsp;350.00', $html);
        $this->assertStringNotContainsString('R&nbsp;', $html);
        BusinessClient::first()->delete();
        $this->get(route('crm.invoices.show', $i))->assertOk()->assertSee('Deleted client');
        $this->get(route('crm.invoices.edit', $i))->assertOk();
    }

    public function test_a_repeating_invoice_makes_a_schedule_in_rand_only(): void
    {
        $this->post(route('crm.invoices.store'), $this->form(['is_recurring' => 1, 'recur_frequency' => 'Monthly', 'currency' => 'USD']))->assertSessionHasErrors('is_recurring');
        $this->post(route('crm.invoices.store'), $this->form(['is_recurring' => 1, 'recur_frequency' => 'Monthly']))->assertSessionHasNoErrors();
        $r = \App\Models\RecurringInvoice::first();
        $this->assertSame(['2027-01-01', 1000.0, 1], [$r->next_invoice_date->toDateString(), (float) $r->total_amount, $r->items()->count()]);
    }
}
