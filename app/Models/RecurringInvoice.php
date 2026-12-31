<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'recurring_invoice_id', 'business_id', 'client_id', 'job_id',
        'frequency', 'total_amount', 'balance', 'deposit_paid', 'payment_due',
        'status', 'internal_notes', 'client_message', 'created_by',
        'start_date', 'end_date', 'next_invoice_date', 'invoices_generated',
    ];

    protected $casts = [
        'start_date'          => 'date',
        'end_date'            => 'date',
        'next_invoice_date'   => 'date',
        'total_amount'        => 'decimal:2',
        'balance'             => 'decimal:2',
        'deposit_paid'        => 'decimal:2',
        'payment_due'         => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            if (empty($m->recurring_invoice_id)) {
                $m->recurring_invoice_id = 'REC-' . strtoupper(substr(uniqid(), -6));
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(BusinessClient::class, 'client_id', 'client_id');
    }

    /** Schedules that have not reached their end date. */
    public function scopeNotEnded($query)
    {
        return $query->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', now('Africa/Johannesburg')->toDateString()));
    }

    /** What this schedule is worth per month, whatever its frequency. */
    public function monthlyValue(): float
    {
        return round((float) $this->total_amount * match ($this->frequency) {
            'Weekly'    => 52 / 12,
            'Quarterly' => 1 / 3,
            'Annually'  => 1 / 12,
            default     => 1,
        }, 2);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecurringInvoiceItem::class);
    }

    /**
     * Makes one invoice from this schedule: a new invoice number, today's date, due in 3 working days,
     * with this schedule's lines. Used by the daily run (crm:recurring-invoices) and by
     * "Generate invoice now" in the CRM. When the schedule was due (next invoice date today or
     * earlier, or not set), it moves on to the next date so the daily run does not invoice twice;
     * an early, extra invoice leaves the schedule where it is. Sends nothing.
     */
    public function generateInvoice(): Invoice
    {
        $today = \Carbon\Carbon::today();
        $this->loadMissing('items');

        $invoice = \Illuminate\Support\Facades\DB::transaction(function () use ($today) {
            $invoice = Invoice::create([
                'business_id'          => $this->business_id,
                'client_id'            => $this->client_id,
                'job_id'               => $this->job_id,
                'recurring_invoice_id' => $this->recurring_invoice_id,
                'invoice_type'         => 'recurring',
                'invoice_date'         => $today,
                'due_date'             => Invoice::dueDateFrom($today),
                'status'               => 'Draft',
                'sub_total'            => $this->total_amount,
                'total_tax'            => 0,
                'total_amount'         => $this->total_amount,
                'balance'              => $this->total_amount,
                'internal_notes'       => "Generated from recurring schedule {$this->recurring_invoice_id}",
                'client_message'       => $this->client_message,
            ]);

            foreach ($this->items as $i => $item) {
                InvoiceItem::create([
                    'invoice_id'  => $invoice->invoice_id,
                    'description' => $item->description,
                    'quantity'    => $item->quantity,
                    'unit_price'  => $item->unit_price,
                    'line_total'  => round($item->quantity * $item->unit_price, 2),
                    'sort_order'  => $i,
                ]);
            }

            $due = ! $this->next_invoice_date || $this->next_invoice_date->lte($today);
            $this->update(array_filter([
                'next_invoice_date'  => $due ? match ($this->frequency) {
                    'Weekly'    => $today->copy()->addWeek(),
                    'Quarterly' => $today->copy()->addMonths(3),
                    'Annually'  => $today->copy()->addYear(),
                    default     => $today->copy()->addMonth(),
                } : null,
                'invoices_generated' => $this->invoices_generated + 1,
            ], fn ($v) => $v !== null));

            return $invoice;
        });

        return $invoice;
    }
}
