{{-- The new and edit form. $r, $clients, $services, $clientId when new. Live parts: public/js/crm-doc.js --}}
@php
    $new = ! $r->exists; $val = fn ($k) => old($k, $r->$k); $date = fn ($k) => old($k, $r->$k?->format('Y-m-d'));
    $chosen = old('client_id', $clientId ?? $r->client_id);
    $name = fn ($c) => $c ? ($c->company ?: rtrim($c->full_name, ' -')) : 'Deleted client';
    $doc = [
        'rows' => old('items', $r->items->map(fn ($i) => ['description' => $i->description, 'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price])->values()->all()),
        'client' => $chosen, 'frequency' => $val('frequency') ?: 'Monthly', 'status' => $val('status'),
        'clients' => $new ? $clients->mapWithKeys(fn ($c) => [$c->client_id => ['name' => $name($c), 'email' => $c->email]]) : [$r->client_id => ['name' => $name($r->client), 'email' => $r->client?->email]],
        'services' => $services->mapWithKeys(fn ($s) => [$s->service_id => ['name' => $s->name, 'price' => (float) $s->unit_price]]),
    ];
    $back = $new ? route('crm.recurring.index') : route('crm.recurring.show', $r);
@endphp
<x-crm.page :title="$new ? 'New recurring invoice' : 'Edit recurring invoice'" :small="$new ? 'Back to recurring' : 'Back to ' . $r->recurring_invoice_id" :back="$back" :action="$new ? route('crm.recurring.store') : route('crm.recurring.update', $r)" :method="$new ? 'POST' : 'PUT'" :data="'crmDoc(' . \Illuminate\Support\Js::from($doc) . ')'">
    <script src="{{ asset('js/crm-doc.js') }}?v={{ filemtime(public_path('js/crm-doc.js')) }}"></script>
    <div class="led-col">
        <section class="dsh-card"><div class="lfm">
            @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. Please check the fields marked in red.</p>@endif
            @if ($new)@include('crm.partials.client-pick')@endif
            <div class="lfm-row is-3">
                <label>How often<select name="frequency" data-native x-model="frequency">@foreach (['Weekly' => 'Every week', 'Monthly' => 'Every month', 'Quarterly' => 'Every three months', 'Annually' => 'Every year'] as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></label>
                <label>{{ $new ? 'First invoice' : 'Started' }}<input type="date" name="start_date" value="{{ $date('start_date') }}" required></label>
                @if (! $new)<label>Next invoice<input type="date" name="next_invoice_date" value="{{ $date('next_invoice_date') }}"></label>@endif
                <label>Stop after, if it ends<input type="date" name="end_date" value="{{ $date('end_date') }}" @error('end_date') aria-invalid="true" @enderror>@error('end_date')<span class="lfm-err">{{ $message }}</span>@enderror</label>
                @if ($new)<input type="hidden" name="status" value="Active">@else<label>Status<select name="status" data-native x-model="status">@foreach (['Active' => 'Running', 'Paused' => 'Paused', 'Cancelled' => 'Cancelled'] as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></label>@endif
            </div>
        </div></section>
        @include('crm.partials.lines')
        <section class="dsh-card"><div class="lfm"><div class="lfm-row">
            <label>Message to the client, on each invoice<textarea name="client_message" rows="2">{{ $val('client_message') }}</textarea></label>
            <label>Notes, only your team sees these<textarea name="internal_notes" rows="2">{{ $val('internal_notes') }}</textarea></label>
        </div></div></section>
    </div>
    <div class="led-col">
        <section class="dsh-card dsh-money led-stick" aria-label="Total"><div class="dsh-view">
            <h2 class="dsh-money__say"><span x-text="who || 'Your new schedule'">{{ $new ? 'Your new schedule' : $name($r->client) }}</span> <span data-b x-text="total ? money(total) + { Weekly: ' every week', Monthly: ' every month', Quarterly: ' every three months', Annually: ' every year' }[frequency] : 'No amount yet'"></span></h2>
            <dl class="ldt"><div><dt>In a year</dt><dd x-text="money(total * { Weekly: 52, Monthly: 12, Quarterly: 4, Annually: 1 }[frequency])"></dd></div></dl>
            <div class="led-save">
                <button type="submit" class="dsh-btn">{{ $new ? 'Start sending' : 'Save changes' }}</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a>
                <p x-show="email" x-cloak>Each invoice is made and emailed to <span x-text="email"></span> by itself.</p>
                <p x-show="client && ! email" x-cloak>This client has no email address. Invoices will be made but not emailed.</p>
            </div>
        </div></section>
    </div>
</x-crm.page>
