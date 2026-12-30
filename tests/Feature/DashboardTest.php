<?php

namespace Tests\Feature;

use App\Models\BusinessClient;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The CRM dashboard: the recurring clients card and honest comparisons. */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'Admin', 'is_active' => true, 'business_id' => 'ST-001'])->save();

        return $u;
    }

    private function schedule(string $client, string $frequency, float $amount, array $over = []): void
    {
        RecurringInvoice::create($over + [
            'client_id' => $client, 'business_id' => 'ST-001', 'frequency' => $frequency, 'total_amount' => $amount,
            'status' => 'Active', 'start_date' => now()->subMonth(), 'next_invoice_date' => now()->addWeek(),
        ]);
    }

    public function test_recurring_value_is_spread_per_month_and_counts_each_client_once(): void
    {
        $a = BusinessClient::create(['client_id' => 'CLI-A', 'business_id' => 'ST-001', 'firstname' => 'Ann', 'lastname' => 'Example', 'company' => 'Alpha Test', 'email' => 'a@example.test']);
        $b = BusinessClient::create(['client_id' => 'CLI-B', 'business_id' => 'ST-001', 'firstname' => 'Ben', 'lastname' => 'Example', 'email' => 'b@example.test']);
        $this->schedule($a->client_id, 'Monthly', 1000);
        $this->schedule($a->client_id, 'Quarterly', 3000);
        $this->schedule($a->client_id, 'Weekly', 300);
        $this->schedule($b->client_id, 'Annually', 12000);
        $this->schedule($b->client_id, 'Monthly', 700, ['status' => 'Paused']);
        $this->schedule($b->client_id, 'Monthly', 9999, ['status' => 'Cancelled']);
        $this->schedule($b->client_id, 'Monthly', 8888, ['end_date' => now()->subDays(3)]);

        $r = $this->actingAs($this->staff())->get(route('crm.dashboard'))->assertOk()
            ->assertSee('Recurring clients')->assertSee('Alpha Test')->viewData('recurring');

        $this->assertEquals(4300, $r['month']);
        $this->assertEquals(51600, $r['year']);
        $this->assertSame(2, $r['count']);
        $this->assertEquals(700, $r['paused']);
        $this->assertSame('Alpha Test', $r['clients'][0]['name']);
        $this->assertEquals(3300, $r['clients'][0]['value']);
        $this->assertEquals(4300, $this->get(route('crm.recurring.index'))->assertOk()->viewData('monthly'));
    }

    public function test_an_empty_dashboard_opens_and_makes_no_growth_claim(): void
    {
        $this->actingAs($this->staff())->get(route('crm.dashboard'))->assertOk()
            ->assertSee('No active recurring invoices')->assertDontSee('100%');
    }

    public function test_money_ahead_counts_recurring_dates_and_keeps_other_currencies_apart(): void
    {
        $this->travelTo('2026-12-10 10:00:00');
        $a = BusinessClient::create(['client_id' => 'CLI-A', 'business_id' => 'ST-001', 'firstname' => 'Ann', 'lastname' => 'Example', 'company' => 'Alpha Test', 'email' => 'a@example.test']);
        $this->schedule($a->client_id, 'Monthly', 1000, ['next_invoice_date' => '2026-12-20']);
        $this->schedule($a->client_id, 'Quarterly', 600, ['next_invoice_date' => '2026-11-01']); // missed: counts now, then in March
        $this->schedule($a->client_id, 'Monthly', 0);
        $invoice = fn (string $id, string $status, float $amount, string $due, string $currency = 'ZAR', ?string $paid = null) => Invoice::create([
            'invoice_id' => $id, 'client_id' => $a->client_id, 'business_id' => 'ST-001', 'invoice_date' => '2026-11-15', 'due_date' => $due, 'status' => $status,
            'sub_total' => $amount, 'total_amount' => $amount, 'balance' => $status === 'Paid' ? 0 : $amount])->forceFill(['currency' => $currency, 'paid_at' => $paid])->saveQuietly();
        $invoice('INV-1', 'Paid', 5000, '2026-11-20', 'ZAR', '2026-11-20 09:00:00');
        $invoice('INV-2', 'Paid', 7000, '2026-12-02', 'ZAR', '2026-12-02 09:00:00');
        $invoice('INV-3', 'Sent', 300, '2026-12-01'); // late
        $invoice('INV-4', 'Sent', 400, '2027-01-05');
        $invoice('INV-5', 'Sent', 9999, '2026-12-15', 'USD');
        $invoice('INV-6', 'Paid', 8888, '2026-12-03', 'USD', '2026-12-03 09:00:00');

        $page = $this->actingAs($this->staff())->get(route('crm.dashboard'))->assertOk()
            ->assertSee('Chase Alpha Test for payment')->assertSee('Also owed in USD')->assertSee('Set the amount');
        $views = $page->viewData('views');
        $m = collect($views['month']['points'])->keyBy('key');

        $this->assertCount(10, $m);
        $this->assertEquals([5000, 7000], [$m['2026-11']['in'], $m['2026-12']['in']]);
        $this->assertEquals([300, 1600], [$m['2026-12']['open'], $m['2026-12']['rec']]);
        $this->assertEquals([400, 1000], [$m['2027-01']['open'], $m['2027-01']['rec']]);
        $this->assertEquals([0, 1600], [$m['2027-03']['open'], $m['2027-03']['rec']]);
        $this->assertStringContainsString('more than October', $m['2026-11']['b']);
        $this->assertStringContainsString('has come in this December', $m['2026-12']['a']);
    }

    public function test_month_quarter_and_year_compare_with_the_same_point_last_time(): void
    {
        $this->travelTo('2026-12-10 10:00:00');
        $a = BusinessClient::create(['client_id' => 'CLI-A', 'business_id' => 'ST-001', 'firstname' => 'Ann', 'lastname' => 'Example', 'company' => 'Alpha Test', 'email' => 'a@example.test']);
        foreach (['2026-12-02' => 700, '2026-11-05' => 400, '2026-11-25' => 5000, '2026-08-20' => 900, '2026-09-28' => 6000, '2025-06-01' => 1000, '2025-12-20' => 9000] as $paid => $amount) {
            Invoice::create(['invoice_id' => "INV-{$amount}", 'client_id' => $a->client_id, 'business_id' => 'ST-001', 'invoice_date' => $paid, 'due_date' => $paid, 'status' => 'Paid',
                'sub_total' => $amount, 'total_amount' => $amount, 'balance' => 0])->forceFill(['paid_at' => "{$paid} 09:00:00"])->saveQuietly();
        }
        Expense::create(['business_id' => 'ST-001', 'description' => 'Hosting', 'amount' => 1000, 'expense_date' => '2026-12-01']);

        $v = $this->actingAs($this->staff())->get(route('crm.dashboard'))->assertOk()->viewData('views');
        $says = fn (string $unit, string $part = 'b') => str_replace("\u{00A0}", ' ', $v[$unit]['now'][$part]);

        $this->assertSame('R 300 more than at this point last month.', $says('month'));    // 700 against 400, not 5 400
        $this->assertSame('R 6 100 has come in this quarter.', $says('quarter', 'a'));
        $this->assertSame('R 5 200 more than at this point last quarter.', $says('quarter')); // 900 by 10 September
        $this->assertSame('R 13 000 has come in this year.', $says('year', 'a'));
        $this->assertSame('R 12 000 more than at this point last year.', $says('year'));
        $this->assertSame('Check your spending', $v['month']['decision'][1]);              // spent 1000, collected 700
        $this->assertSame('Offer clients a care plan', $v['year']['decision'][1]);
        $this->assertContains('Kept after costs', array_column($v['quarter']['facts'], 0));
    }
}
