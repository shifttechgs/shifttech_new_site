<?php

namespace App\Console\Commands;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\RecurringInvoice;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class ProcessRecurringInvoices extends Command
{
    protected $signature   = 'crm:recurring-invoices';
    protected $description = 'Generate invoices from active recurring invoice schedules';

    public function handle(): void
    {
        $today     = Carbon::today();
        $due       = RecurringInvoice::where('status', 'Active')
            ->where(function ($q) use ($today) {
                $q->whereNull('next_invoice_date')
                  ->orWhereDate('next_invoice_date', '<=', $today);
            })
            ->whereNull('deleted_at')
            ->get();

        foreach ($due as $rec) {
            // Skip if past end date
            if ($rec->end_date && $today->greaterThan($rec->end_date)) {
                $rec->update(['status' => 'Completed']);
                continue;
            }

            $invoice   = $rec->generateInvoice();
            $invoiceId = $invoice->invoice_id;
            $invoice->update(['status' => 'Sent']);   // the daily run emails it straight away, below

            // Send email to client
            try {
                $client = $rec->client;
                if ($client && $client->email) {
                    Mail::to($client->email)->send(new InvoiceMail($invoice));
                }
            } catch (\Throwable $e) {
                $this->warn("Email failed for {$rec->recurring_invoice_id}: {$e->getMessage()}");
            }

            $this->info("Generated {$invoiceId} from {$rec->recurring_invoice_id}");
        }

        $this->info("Done. Processed {$due->count()} recurring schedules.");
    }
}


