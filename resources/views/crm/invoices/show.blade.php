@php
    use App\Support\Money;
    $code = $invoice->currency;
    $cash = fn ($v) => Money::show($v, $code);
    $name = $invoice->client ? ($invoice->client->company ?: rtrim($invoice->client->full_name, ' -')) : 'Deleted client';
    $email = $invoice->client?->email;
    $late = $invoice->isLate();
    $owed = in_array($invoice->status, \App\Models\Invoice::OWED, true);
    $draft = $invoice->status === 'Draft';
    $today = \Illuminate\Support\Carbon::parse(now('Africa/Johannesburg')->toDateString());
    $days = $invoice->due_date ? (int) $today->diffInDays(\Illuminate\Support\Carbon::parse($invoice->due_date->toDateString()), false) : null;
    $count = fn ($n) => $n === 1 ? '1 day' : "$n days";
    $stale = $draft && $days !== null && $days < 0;
    $paid = max(0, (float) $invoice->total_amount - (float) $invoice->balance);
    $say = match (true) {
        $invoice->status === 'Paid'      => 'has paid ' . $cash($invoice->total_amount) . '.',
        $invoice->status === 'Cancelled' => 'This invoice was cancelled.',
        $draft                           => $cash($invoice->total_amount) . ' hasn’t been sent.',
        $late                            => $cash($invoice->balance) . ' is ' . ($days !== null && $days < 0 ? $count(-$days) . ' late.' : 'late.'),
        $days === 0                      => $cash($invoice->balance) . ' is due today.',
        default                          => $cash($invoice->balance) . ' is on its way.',
    };
    $facts = array_filter([
        'Total' => $cash($invoice->total_amount), 'Paid' => $paid > 0 && $invoice->status !== 'Draft' ? $cash($paid) : 'Nothing',
        'Due'   => $invoice->due_date?->format('j M Y') ?? 'No date', 'Paid on' => $invoice->paid_at?->format('j M Y'),
    ]);
    $sums = array_values(array_filter([
        (float) $invoice->discount || $paid ? ['Lines', $invoice->sub_total ?: $invoice->items->sum('line_total'), false] : null,
        (float) $invoice->discount ? ['Discount', -$invoice->discount, false] : null,
        ['Total', $invoice->total_amount, ! $paid],
        $paid ? ['Paid', -$paid, false] : null,
        $paid ? ['Still owed', $invoice->balance, true] : null,
    ]));
    $details = array_filter([
        'Invoice' => $invoice->invoice_id, 'Written' => $invoice->invoice_date?->format('j M Y'), 'Emailed to' => $email ?: 'No email address',
        'Paid by' => $paid ? $invoice->payment_method : null, 'Reference' => $invoice->payment_reference, 'Currency' => $code && $code !== 'ZAR' ? $code : null,
    ]);
@endphp
<x-crm.page :title="$invoice->invoice_id" :heading="$invoice->invoice_id" small="Back to invoices" :back="route('crm.invoices.index')" data="{ pay: null, send: null, del: null }">
    <section class="dsh-card dsh-money led-brief" aria-label="Where this invoice stands">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $name }}</span> <span data-b>{{ $say }}</span></h1>
            <dl class="led-facts">@foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd class="{{ $label === 'Due' && $late ? 'is-late' : '' }}">{{ $value }}</dd></div>@endforeach</dl>
            <div class="dsh-decide led-reach">
                @if ($owed)<button type="button" class="dsh-btn" @click="pay = 1">Record a payment</button>@endif
                @if (($owed || $draft) && $email)<button type="button" class="dsh-btn {{ $owed ? 'is-plain' : '' }}" @click="send = 1">{{ $draft ? 'Send invoice' : 'Send again' }}</button>@endif
                <a class="dsh-btn is-plain" href="{{ route('invoice.pdf', $invoice->invoice_id) }}" target="_blank" rel="noopener">PDF</a>
                <a class="dsh-btn is-plain" href="{{ route('crm.invoices.edit', $invoice) }}">Edit</a>
            </div>
        </div>
    </section>

    <section class="dsh-card dsh-leads is-money">
        <header><h2>Paid so far</h2></header>
        @if ((float) $invoice->total_amount > 0)
            @include('crm.dashboard.donut', ['big' => round($paid / $invoice->total_amount * 100) . '%', 'small' => 'paid', 'parts' => [
                ['label' => 'Paid', 'value' => $paid, 'text' => $cash($paid), 'color' => '#84b63a'],
                ['label' => $late ? 'Late' : ($draft ? 'Not sent' : 'Waiting'), 'value' => (float) $invoice->balance, 'text' => $cash($invoice->balance), 'color' => $late ? '#c8483f' : ($draft ? '#cdd4d0' : '#020e09')],
            ]])
        @else
            <p class="led-note">Nothing on this invoice yet. Add lines under Edit.</p>
        @endif
    </section>

    <div class="led-col">
        @include('crm.partials.doc-lines', ['items' => $invoice->items, 'code' => $code])
        @if ($invoice->client_message)<section class="dsh-card"><header><h2>Message to the client</h2></header><p class="led-msg">{{ $invoice->client_message }}</p></section>@endif
        @if ($invoice->internal_notes)<section class="dsh-card"><header><h2>Notes</h2><span>Only your team sees these</span></header><p class="led-msg">{{ $invoice->internal_notes }}</p></section>@endif
    </div>

    <div class="led-col">
        <section class="dsh-card">
            <header><h2>Details</h2></header>
            <dl class="led-dl">
                <div><dt>Client</dt><dd>@if ($invoice->client)<a href="{{ route('crm.clients.show', $invoice->client) }}">{{ $name }}</a>@else{{ $name }}@endif</dd></div>
                @if ($invoice->job)<div><dt>Project</dt><dd><a href="{{ route('crm.projects.show', $invoice->job) }}">{{ $invoice->job->job_title }}</a></dd></div>@endif
                @foreach ($details as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
            </dl>
            <div class="led-acts"><button type="button" class="led-del" @click="del = 1">Delete invoice</button></div>
        </section>
        @if ($invoice->view_token)@include('crm.partials.share-link', ['url' => route('client-hub.invoice', $invoice->view_token), 'note' => 'They can see and pay the invoice here, without signing in.'])@endif
    </div>

    @if ($owed)
        <x-crm.modal show="pay" title="Record a payment" yes="Save payment" :action="route('crm.invoices.payment', $invoice)">
            <div class="lfm">
                <div class="lfm-row">
                    <label>Amount in {{ $code && $code !== 'ZAR' ? $code : 'rand' }}<input type="number" name="amount" step="0.01" min="0.01" value="{{ (float) $invoice->balance }}" required></label>
                    <label>Date<input type="date" name="paid_at" value="{{ $today->toDateString() }}" required></label>
                </div>
                <div class="lfm-row">
                    <label>How they paid<select name="method" data-native>@foreach (['EFT', 'Cash', 'PayPal', 'Card', 'Cheque'] as $m)<option>{{ $m }}</option>@endforeach</select></label>
                    <label>Reference, if any<input name="reference" autocomplete="off"></label>
                </div>
            </div>
        </x-crm.modal>
    @endif
    @if (($owed || $draft) && $email)
        <x-crm.modal show="send" :title="$draft ? 'Send this invoice?' : 'Send it again?'" yes="Send invoice" no="Not yet" :action="route('crm.invoices.send', $invoice)">
            <p>{{ $invoice->invoice_id }} for {{ $cash($invoice->total_amount) }} will be emailed to {{ $email }}.</p>
            @if ($stale)<p>Its due date, {{ $invoice->due_date->format('j F') }}, has passed, so it will be late as soon as it arrives. <a href="{{ route('crm.invoices.edit', $invoice) }}">Change the date first</a></p>@endif
        </x-crm.modal>
    @endif
    <x-crm.modal show="del" title="Delete this invoice?" yes="Delete invoice" no="Keep it" method="DELETE" late :action="route('crm.invoices.destroy', $invoice)">
        <p>{{ $invoice->invoice_id }} for {{ $name }} will be removed from your invoices and totals. If it was sent by mistake, setting it to Cancelled under Edit keeps a record.</p>
    </x-crm.modal>
</x-crm.page>
