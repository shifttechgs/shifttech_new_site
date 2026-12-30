@php
    use App\Support\Money;
    $r = $recurringInvoice;
    $name = $r->client ? ($r->client->company ?: rtrim($r->client->full_name, ' -')) : 'Deleted client';
    $often = ['Weekly' => 'every week', 'Monthly' => 'every month', 'Quarterly' => 'every three months', 'Annually' => 'every year'][$r->frequency] ?? $r->frequency;
    $lines = (float) $r->items->sum('line_total');
    $say = match (true) { (float) $r->total_amount <= 0 => 'No amount is set, so it can’t invoice yet.', $step['live'] => 'pays ' . Money::show($r->total_amount) . " $often.", default => $step['say'] . '. ' . Money::show($r->total_amount) . " $often." };
    $facts = ['Next invoice' => $step['live'] ? ($r->next_invoice_date?->format('j M Y') ?? 'Next run') : 'None', 'In a year' => Money::show(round($r->monthlyValue() * 12)), 'Started' => $r->start_date?->format('j M Y') ?? 'No date', 'Ends' => $r->end_date?->format('j M Y') ?? 'No end'];
@endphp
<x-crm.page :title="$name" :heading="$r->recurring_invoice_id" small="Back to recurring" :back="route('crm.recurring.index')" data="{ del: null }">
    <section class="dsh-card dsh-money" aria-label="Where this schedule stands">
        <div class="dsh-view led-brief">
            <h1 class="dsh-money__say"><span>{{ $name }}</span> <span data-b>{{ $say }}</span></h1>
            <dl class="led-facts">@foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd class="{{ $label === 'Next invoice' && $step['rank'] === 1 ? 'is-late' : '' }}">{{ $value }}</dd></div>@endforeach</dl>
            <div class="dsh-decide led-reach">
                @if ($r->items->isNotEmpty() && (float) $r->total_amount > 0)<form method="POST" action="{{ route('crm.recurring.generate', $r) }}">@csrf<button type="submit" class="dsh-btn">Make an invoice now</button></form>@endif
                <a class="dsh-btn {{ (float) $r->total_amount > 0 ? 'is-plain' : '' }}" href="{{ route('crm.recurring.edit', $r) }}">Edit</a>
            </div>
        </div>
    </section>
    <section class="dsh-card led-details">
        <header><h2>Invoices it made</h2></header>
        @if ($made->isEmpty())<p class="led-note">None yet. They show here once one is made.</p>
        @else<dl class="led-dl">@foreach ($made as $i)<div><dt><a href="{{ route('crm.invoices.show', $i) }}">{{ $i->invoice_date?->format('j M Y') ?? $i->invoice_id }}</a><small>{{ $i->isLate() ? 'Late' : (['Sent' => 'Waiting', 'PartiallyPaid' => 'Part paid'][$i->status] ?? $i->status) }}</small></dt><dd>{{ Money::show($i->total_amount, $i->currency) }}</dd></div>@endforeach</dl>@endif
    </section>
    <div class="led-col">
        @include('crm.partials.doc-lines', ['items' => $r->items, 'code' => 'ZAR', 'sums' => [['Each invoice', $r->total_amount, true]]])
        @if (abs($lines - (float) $r->total_amount) > .009)<section class="dsh-card"><p class="lfm-err">The lines add up to {{ Money::show($lines) }}, but {{ Money::show($r->total_amount) }} is saved. Open Edit and save it to correct this.</p></section>@endif
    </div>
    <div class="led-col">
        <section class="dsh-card">
            <header><h2>Notes</h2><span>Only your team sees these</span></header>
            <p class="{{ $r->internal_notes ? 'led-msg' : 'led-note' }}">{{ $r->internal_notes ?: 'No notes yet.' }}</p>
            @if ($r->client_message)<p class="led-want"><b>On each invoice:</b> {{ $r->client_message }}</p>@endif
            <div class="led-acts"><button type="button" class="led-del" @click="del = 1">Delete schedule</button></div>
        </section>
    </div>
    <x-crm.modal show="del" title="Delete this schedule?" yes="Delete schedule" no="Keep it" method="DELETE" late :action="route('crm.recurring.destroy', $r)"><p>No more invoices will go out to {{ $name }} from it. Invoices it already made stay. To stop for a while, set it to Paused under Edit.</p></x-crm.modal>
</x-crm.page>
