<?php

namespace Tests\Feature;

use App\Models\BusinessClient;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PayPal charges in US dollars, so only dollar invoices may reach it. */
class PayPalTest extends TestCase
{
    use RefreshDatabase;

    private function invoice(string $currency): Invoice
    {
        BusinessClient::firstOrCreate(['client_id' => 'CLI-A'], ['business_id' => 'ST-001', 'firstname' => 'Test', 'lastname' => 'Person', 'company' => 'Alpha', 'email' => 'a@example.test']);

        return Invoice::create(['client_id' => 'CLI-A', 'business_id' => 'ST-001', 'job_title' => 'Site', 'invoice_date' => now(), 'due_date' => now()->addDays(3),
            'status' => 'Sent', 'currency' => $currency, 'sub_total' => 350, 'total_amount' => 350, 'balance' => 350, 'paypal_order_id' => "ORDER-$currency"]);
    }

    public function test_only_dollar_invoices_show_paypal(): void
    {
        $this->get(route('client-hub.invoice', $this->invoice('USD')->view_token))->assertOk()->assertSee('Pay with PayPal');

        foreach (['ZAR', 'EUR', 'GBP'] as $c) {
            $this->get(route('client-hub.invoice', $this->invoice($c)->view_token))->assertOk()
                ->assertDontSee('Pay with PayPal')->assertDontSee('/pay"', false);
        }
    }

    public function test_the_payment_links_refuse_other_currencies_and_charge_nothing(): void
    {
        foreach (['ZAR', 'EUR', 'GBP'] as $c) {
            $inv = $this->invoice($c);
            $hub = route('client-hub.invoice', $inv->view_token);
            $this->get(route('client-hub.payment.checkout', $inv->view_token))->assertRedirect($hub)->assertSessionHas('info');
            $this->get(route('client-hub.payment.success', $inv->view_token) . "?token=ORDER-$c")->assertRedirect($hub)->assertSessionHas('info');
            $this->postJson(route('paypal.webhook'), ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => "ORDER-$c"]])->assertOk();

            $inv->refresh();
            $this->assertSame('Sent', $inv->status);
            $this->assertEquals(350, $inv->balance);
            $this->assertNull($inv->paypal_capture_id);
        }
    }
}
