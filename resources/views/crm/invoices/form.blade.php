{{-- The new and edit form. $invoice (a new Invoice, or the one being edited), $clientId, $jobId, $clients, $jobs, $services, $types. Live parts: public/js/crm-doc.js --}}
@php
    use App\Support\Money;
    $new = ! $invoice->exists;
    $val = fn ($k) => old($k, $invoice->$k);
    $date = fn ($k) => old($k, $invoice->$k?->format('Y-m-d'));
    $chosen = old('client_id', $clientId ?? $invoice->client_id);
    $name = fn ($c) => $c ? ($c->company ?: rtrim($c->full_name, ' -')) : 'Deleted client';
    $line = fn ($i) => ['description' => $i->description, 'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price];
    $doc = [
        'rows'     => old('items', $invoice->items->map($line)->values()->all()),
        'currency' => $val('currency') ?: 'ZAR', 'discount' => (float) $val('discount'), 'paid' => (float) $val('deposit_paid'), 'status' => $val('status'),
        'client'   => $chosen, 'link' => old('job_id', $jobId ?? ''), 'fill' => $new && ! old('items') && ($jobId ?? null),
        'repeat'   => (bool) old('is_recurring'), 'frequency' => old('recur_frequency', 'Monthly'),
        'clients'  => $clients->mapWithKeys(fn ($c) => [$c->client_id => ['name' => $name($c), 'email' => $c->email]])->when(! $new, fn ($m) => $m->put($invoice->client_id, ['name' => $name($invoice->client), 'email' => $invoice->client?->email])),
        'services' => $services->mapWithKeys(fn ($s) => [$s->service_id => ['name' => $s->name, 'price' => (float) $s->unit_price]]),
        'jobs'     => $new ? $jobs->map(fn ($j) => ['id' => $j->job_id, 'client' => $j->client_id, 'title' => $j->job_title ?: $j->job_id, 'deposit' => (float) ($j->quote?->deposit_received ? $j->quote->required_deposit : 0), 'rows' => $j->items->map($line)->values()])->values() : [],
    ];
    $states = ['Draft' => 'Draft, not sent yet', 'Sent' => 'Sent, waiting for payment', 'PartiallyPaid' => 'Part paid', 'Paid' => 'Paid', 'Overdue' => 'Overdue', 'Cancelled' => 'Cancelled'];
    if ($val('status') !== 'Overdue') { unset($states['Overdue']); }   // late is worked out from the due date
    $type = $val('invoice_type') ?: 'project';
    $back = $new ? route('crm.invoices.index') : route('crm.invoices.show', $invoice);
@endphp
<x-crm.page :title="$new ? 'New invoice' : 'Edit ' . $invoice->invoice_id" :heading="$new ? 'New invoice' : 'Edit invoice'" :small="$new ? 'Back to invoices' : 'Back to ' . $invoice->invoice_id" :back="$back"
    :action="$new ? route('crm.invoices.store') : route('crm.invoices.update', $invoice)" :method="$new ? 'POST' : 'PUT'" :data="'crmDoc(' . \Illuminate\Support\Js::from($doc) . ')'">
    <script src="{{ asset('js/crm-doc.js') }}?v={{ filemtime(public_path('js/crm-doc.js')) }}"></script>

    <div class="led-col">
        <section class="dsh-card">
            <div class="lfm">
                @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. Please check the fields marked in red.</p>@endif
                <div class="lfm-row is-3">
                    @if ($new)
                        @include('crm.partials.client-pick')
                        <label x-show="clientJobs.length" x-cloak>Project, if it’s for one
                            <select name="job_id" data-native @change="pickJob($event.target.value)">
                                <option value="">No project</option>
                                <template x-for="j in clientJobs" :key="j.id"><option :value="j.id" x-text="j.title" :selected="j.id === link"></option></template>
                            </select>
                        </label>
                    @endif
                    <label>Type of work
                        <select name="invoice_type" data-native>@foreach ($types + [$type => ucfirst($type)] as $k => $label)<option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>@endforeach</select>
                    </label>
                    <label>Invoice date
                        <input type="date" name="invoice_date" value="{{ $date('invoice_date') }}" required @error('invoice_date') aria-invalid="true" @enderror>
                        @error('invoice_date')<span class="lfm-err">{{ $message }}</span>@enderror
                    </label>
                    <label>Due
                        <input type="date" name="due_date" value="{{ $date('due_date') }}" required @error('due_date') aria-invalid="true" @enderror>
                        @error('due_date')<span class="lfm-err">{{ $message }}</span>@enderror
                    </label>
                    <label>Currency
                        <select name="currency" data-native x-model="currency">@foreach (['ZAR' => 'Rand (ZAR)', 'USD' => 'US dollar (USD)', 'EUR' => 'Euro (EUR)', 'GBP' => 'Pound (GBP)'] as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
                    </label>
                </div>
            </div>
        </section>

        @include('crm.partials.lines')

        <section class="dsh-card">
            <div class="lfm">
                <div class="lfm-row is-3">
                    <label>Discount
                        <input type="number" name="discount" x-model="discount" min="0" step="0.01">
                    </label>
                    <label>Already paid
                        <input type="number" name="deposit_paid" x-model="paid" min="0" step="0.01">
                    </label>
                    <label>Status
                        <select name="status" data-native x-model="status">@foreach ($states as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
                    </label>
                    <label x-show="status === 'Paid'" x-cloak>Paid on
                        <input type="date" name="paid_at" value="{{ $date('paid_at') }}" :disabled="status !== 'Paid'">
                    </label>
                </div>
                <div class="lfm-row">
                    <label>Message to the client, printed on the invoice
                        <textarea name="client_message" rows="2" placeholder="Thank you for your business.">{{ $val('client_message') }}</textarea>
                    </label>
                    <label>Notes, only your team sees these
                        <textarea name="internal_notes" rows="2">{{ $val('internal_notes') }}</textarea>
                    </label>
                </div>
                @if ($new)
                    <div x-show="currency === 'ZAR'">
                        <label class="lfm-tick"><input type="checkbox" name="is_recurring" value="1" x-model="repeat" :disabled="currency !== 'ZAR'"> Send this again automatically</label>
                        <div class="lfm-row" x-show="repeat" x-cloak style="margin-top: 1rem">
                            <label>How often
                                <select name="recur_frequency" data-native x-model="frequency">@foreach (['Weekly' => 'Every week', 'Monthly' => 'Every month', 'Quarterly' => 'Every three months', 'Annually' => 'Every year'] as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
                            </label>
                            <label>Stop after, if it ends
                                <input type="date" name="recur_end_date" value="{{ old('recur_end_date') }}" @error('recur_end_date') aria-invalid="true" @enderror>
                                @error('recur_end_date')<span class="lfm-err">{{ $message }}</span>@enderror
                            </label>
                        </div>
                        <p class="led-note" x-show="repeat" x-cloak>This is the first one. The next ones are made and emailed to the client for you.</p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="led-col">
        <section class="dsh-card dsh-money led-stick" aria-label="Total">
            <div class="dsh-view">
                <h2 class="dsh-money__say"><span x-text="who || 'Your new invoice'">{{ $new ? 'Your new invoice' : $name($invoice->client) }}</span> <span data-b x-text="owed ? 'owes ' + money(owed) : (total ? 'Nothing left to pay' : 'Nothing on it yet')"></span></h2>
                <dl class="ldt">
                    <div><dt>Lines</dt><dd x-text="money(sub)"></dd></div>
                    <div x-show="+discount" x-cloak><dt>Discount</dt><dd x-text="money(-discount)"></dd></div>
                    <div><dt>Total</dt><dd x-text="money(total)"></dd></div>
                    <div x-show="+paid" x-cloak><dt>Already paid</dt><dd x-text="money(-paid)"></dd></div>
                </dl>
                <div class="led-save">
                    @if ($new)
                        {{-- first in the page, so pressing Enter in a field never emails anyone --}}
                        <button type="submit" class="dsh-btn is-plain" x-text="status === 'Draft' ? 'Save as draft' : 'Save, don’t send'">Save as draft</button>
                        <button type="submit" class="dsh-btn" name="send_immediately" value="1" x-show="status !== 'Paid' && status !== 'Cancelled'" :disabled="! email || ! total">Save and send</button>
                        <p x-show="client && email && status !== 'Paid' && status !== 'Cancelled'" x-cloak>Send emails it to <span x-text="email"></span>.</p>
                        <p x-show="client && ! email" x-cloak>This client has no email address, so it can’t be sent from here.</p>
                    @else
                        <button type="submit" class="dsh-btn">Save changes</button>
                        <a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a>
                        <p>Saving doesn’t email the client.</p>
                    @endif
                    <p x-show="['Sent', 'PartiallyPaid', 'Overdue'].includes(status) && total && ! owed" x-cloak>Nothing is left to pay, so it will be saved as Paid.</p>
                    <p x-show="status === 'Paid' && owed" x-cloak>Saving it as Paid means the full amount has come in.</p>
                    @error('is_recurring')<p class="lfm-err">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>
    </div>
</x-crm.page>
