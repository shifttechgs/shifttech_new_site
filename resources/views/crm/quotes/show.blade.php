@php
    use App\Support\Money;
    $code = $quote->currency;
    $cash = fn ($v) => Money::show($v, $code);
    $name = $quote->client ? ($quote->client->company ?: rtrim($quote->client->full_name, ' -')) : 'Deleted client';
    $email = $quote->client?->email;
    $open = in_array($quote->status, ['Draft', 'Sent', 'Expired'], true);
    $job = $quote->job->first();
    $say = match (true) {
        $step['key'] === 'start'       => 'said yes to ' . $cash($quote->grand_total) . '. Start the project.',
        $quote->status === 'Accepted'  => 'said yes to ' . $cash($quote->grand_total) . '.',
        $quote->status === 'Declined'  => 'said no to this one.',
        $quote->status === 'Expired'   => 'This quote ran out.',
        $quote->status === 'Draft'     => (float) $quote->grand_total > 0 ? $cash($quote->grand_total) . ' hasn’t been sent.' : 'This quote has no prices yet.',
        $step['late']                  => $step['say'] . '.',
        default                        => $cash($quote->grand_total) . ' is waiting for an answer.',
    };
    $facts = array_filter([
        'Total' => $cash($quote->grand_total), 'Deposit' => (float) $quote->required_deposit ? $cash($quote->required_deposit) : 'None',
        'Written' => $quote->quote_date?->format('j M Y'), $quote->accepted_at ? 'Accepted' : 'Open until' => ($quote->accepted_at ?? $quote->expiry_date)?->format('j M Y') ?? 'No end date',
    ]);
    $sums = array_values(array_filter([
        (float) $quote->discount ? ['Lines', $quote->sub_total, false] : null, (float) $quote->discount ? ['Discount', -$quote->discount, false] : null,
        ['Total', $quote->grand_total, true], (float) $quote->required_deposit ? ['Deposit to start', $quote->required_deposit, false] : null,
    ]));
    $details = array_filter(['Quote' => $quote->quote_id, 'Status' => $quote->status, 'Emailed to' => $email ?: 'No email address', 'Written by' => $quote->salesRep?->name, 'Currency' => $code && $code !== 'ZAR' ? $code : null]);
@endphp
<x-crm.page :title="$quote->job_title ?: $quote->quote_id" :heading="$quote->quote_id" small="Back to quotes" :back="route('crm.quotes.index')" data="{ send: null, del: null }">
    <section class="dsh-card dsh-money" aria-label="Where this quote stands">
        <div class="dsh-view led-brief">
            <h1 class="dsh-money__say"><span>{{ $name }}</span> <span data-b>{{ $say }}</span></h1>
            <dl class="led-facts">@foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
            <div class="dsh-decide led-reach">
                @if ($step['key'] === 'start')<form method="POST" action="{{ route('crm.quotes.convert-to-job', $quote) }}">@csrf<button type="submit" class="dsh-btn">Start the project</button></form>
                @elseif ($job)<a class="dsh-btn" href="{{ route('crm.projects.show', $job) }}">Open the project</a>@endif
                @if ($open && $email)<button type="button" class="dsh-btn" @click="send = 1">{{ $quote->status === 'Draft' ? 'Send quote' : 'Send again' }}</button>@endif
                <a class="dsh-btn is-plain" href="{{ route('quote.pdf', $quote->quote_id) }}" target="_blank" rel="noopener">PDF</a>
                <a class="dsh-btn is-plain" href="{{ route('crm.quotes.edit', $quote) }}">Edit</a>
            </div>
        </div>
    </section>
    <section class="dsh-card led-details">
        <header><h2>Details</h2></header>
        <dl class="led-dl">
            <div><dt>Client</dt><dd>@if ($quote->client)<a href="{{ route('crm.clients.show', $quote->client) }}">{{ $name }}</a>@else{{ $name }}@endif</dd></div>
            @foreach ($details as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
        </dl>
    </section>
    <div class="led-col">
        @include('crm.partials.doc-lines', ['items' => $quote->items, 'code' => $code])
        @if ($quote->client_notes)<section class="dsh-card"><header><h2>Message to the client</h2></header><p class="led-msg">{{ $quote->client_notes }}</p></section>@endif
    </div>
    <div class="led-col">
        @if ($quote->accepted_token)@include('crm.partials.share-link', ['url' => route('client-hub.quote', $quote->accepted_token), 'note' => 'They can read the quote and say yes here, without signing in.'])@endif
        <section class="dsh-card">
            <header><h2>Notes</h2><span>Only your team sees these</span></header>
            <p class="{{ $quote->internal_notes ? 'led-msg' : 'led-note' }}">{{ $quote->internal_notes ?: 'No notes yet. Add them under Edit.' }}</p>
            <div class="led-acts"><button type="button" class="led-del" @click="del = 1">Delete quote</button></div>
        </section>
    </div>
    @if ($open && $email)
        <x-crm.modal show="send" :title="$quote->status === 'Draft' ? 'Send this quote?' : 'Send it again?'" yes="Send quote" no="Not yet" :action="route('crm.quotes.send', $quote)">
            <p>{{ $quote->quote_id }} for {{ $cash($quote->grand_total) }} will be emailed to {{ $email }}.</p>
            @if ((float) $quote->grand_total <= 0)<p>It has no prices on it yet. <a href="{{ route('crm.quotes.edit', $quote) }}">Add them first</a></p>
            @elseif ($quote->expiry_date && $quote->expiry_date->toDateString() < now('Africa/Johannesburg')->toDateString())<p>It ran out on {{ $quote->expiry_date->format('j F') }}. <a href="{{ route('crm.quotes.edit', $quote) }}">Change the date first</a></p>@endif
        </x-crm.modal>
    @endif
    <x-crm.modal show="del" title="Delete this quote?" yes="Delete quote" no="Keep it" method="DELETE" late :action="route('crm.quotes.destroy', $quote)">
        <p>{{ $quote->quote_id }} for {{ $name }} will be removed from your quotes. If they said no, setting it to Declined under Edit keeps a record.</p>
    </x-crm.modal>
</x-crm.page>
