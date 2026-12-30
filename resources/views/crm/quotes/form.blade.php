{{-- The new and edit form. $quote, $clients, $services, $requests, $clientId, $requestId. Live parts: public/js/crm-doc.js --}}
@php
    $new = ! $quote->exists;
    $val = fn ($k) => old($k, $quote->$k);
    $date = fn ($k) => old($k, $quote->$k?->format('Y-m-d'));
    $chosen = old('client_id', $clientId ?? $quote->client_id);
    $name = fn ($c) => $c ? ($c->company ?: rtrim($c->full_name, ' -')) : 'Deleted client';
    $doc = [
        'rows'     => old('items', $quote->items->map(fn ($i) => ['description' => $i->description, 'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price])->values()->all()),
        'currency' => $val('currency') ?: 'ZAR', 'discount' => (float) $val('discount'), 'deposit' => (float) $val('required_deposit'), 'status' => $val('status'),
        'client'   => $chosen, 'link' => old('source_request_id', ''), 'request' => $new && ! old('_token') ? ($requestId ?? null) : null,
        'clients'  => $new ? $clients->mapWithKeys(fn ($c) => [$c->client_id => ['name' => $name($c), 'email' => $c->email]]) : [$quote->client_id => ['name' => $name($quote->client), 'email' => $quote->client?->email]],
        'services' => $services->mapWithKeys(fn ($s) => [$s->service_id => ['name' => $s->name, 'price' => (float) $s->unit_price]]),
        'requests' => $requests, 'requestsUrl' => $new ? route('crm.quotes.ajax.requests', [], false) : null,
    ];
    $back = $new ? route('crm.quotes.index') : route('crm.quotes.show', $quote);
@endphp
<x-crm.page :title="$new ? 'New quote' : 'Edit ' . $quote->quote_id" :heading="$new ? 'New quote' : 'Edit quote'" :small="$new ? 'Back to quotes' : 'Back to ' . $quote->quote_id" :back="$back"
    :action="$new ? route('crm.quotes.store') : route('crm.quotes.update', $quote)" :method="$new ? 'POST' : 'PUT'" :data="'crmDoc(' . \Illuminate\Support\Js::from($doc) . ')'">
    <script src="{{ asset('js/crm-doc.js') }}?v={{ filemtime(public_path('js/crm-doc.js')) }}"></script>
    <div class="led-col">
        <section class="dsh-card">
            <div class="lfm">
                @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. Please check the fields marked in red.</p>@endif
                @if ($new)
                    <div class="lfm-row">
                        @include('crm.partials.client-pick')
                        <label x-show="requests.length" x-cloak>From one of their requests
                            <select name="source_request_id" data-native @change="pickRequest($event.target.value)">
                                <option value="">No request</option>
                                <template x-for="r in requests" :key="r.id"><option :value="r.id" x-text="r.title" :selected="String(r.id) === link"></option></template>
                            </select>
                        </label>
                    </div>
                @endif
                <label>What the quote is for
                    <input name="job_title" value="{{ $val('job_title') }}" required maxlength="255" placeholder="New website and booking form" autocomplete="off" @error('job_title') aria-invalid="true" @enderror>
                    @error('job_title')<span class="lfm-err">{{ $message }}</span>@enderror
                </label>
                <div class="lfm-row is-3">
                    <label>Quote date<input type="date" name="quote_date" value="{{ $date('quote_date') }}" required></label>
                    <label>Open until
                        <input type="date" name="expiry_date" value="{{ $date('expiry_date') }}" @error('expiry_date') aria-invalid="true" @enderror>
                        @error('expiry_date')<span class="lfm-err">{{ $message }}</span>@enderror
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
                    <label>Discount<input type="number" name="discount" x-model="discount" min="0" step="0.01"></label>
                    <label>Deposit to start<input type="number" name="required_deposit" x-model="deposit" min="0" step="0.01"></label>
                    @if (! $new)
                        <label>Status<select name="status" data-native x-model="status">@foreach (['Draft' => 'Draft, not sent yet', 'Sent' => 'Sent, waiting for an answer', 'Accepted' => 'Accepted', 'Declined' => 'Declined', 'Expired' => 'Expired'] as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></label>
                    @endif
                </div>
                <div class="lfm-row">
                    <label>Message to the client, sent with the quote<textarea name="client_notes" rows="3" placeholder="Thank you for the call. Here is what we agreed.">{{ $val('client_notes') }}</textarea></label>
                    <label>Notes, only your team sees these<textarea name="internal_notes" rows="3">{{ $val('internal_notes') }}</textarea></label>
                </div>
            </div>
        </section>
    </div>
    <div class="led-col">
        <section class="dsh-card dsh-money led-stick" aria-label="Total">
            <div class="dsh-view">
                <h2 class="dsh-money__say"><span x-text="who || 'Your new quote'">{{ $new ? 'Your new quote' : $name($quote->client) }}</span> <span data-b x-text="total ? money(total) : 'Nothing on it yet'"></span></h2>
                <dl class="ldt">
                    <div><dt>Lines</dt><dd x-text="money(sub)"></dd></div>
                    <div x-show="+discount" x-cloak><dt>Discount</dt><dd x-text="money(-discount)"></dd></div>
                    <div><dt>Total</dt><dd x-text="money(total)"></dd></div>
                    <div x-show="+deposit" x-cloak><dt>Deposit to start</dt><dd x-text="money(deposit)"></dd></div>
                </dl>
                <div class="led-save">
                    <p x-show="+deposit > total && total" x-cloak>The deposit is more than the total.</p>
                    @if ($new)
                        {{-- first in the page, so pressing Enter in a field never emails anyone --}}
                        <button type="submit" class="dsh-btn is-plain">Save as draft</button>
                        <button type="submit" class="dsh-btn" name="send_immediately" value="1" :disabled="! email || ! total">Save and send</button>
                        <p x-show="client && email" x-cloak>Send emails it to <span x-text="email"></span>.</p>
                        <p x-show="client && ! email" x-cloak>This client has no email address, so it can’t be sent from here.</p>
                    @else
                        <button type="submit" class="dsh-btn">Save changes</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a>
                        <p>Saving doesn’t email the client.</p>
                    @endif
                </div>
            </div>
        </section>
    </div>
</x-crm.page>
