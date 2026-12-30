@php
    $r = $clientRequest;
    $name = $r->client ? ($r->client->company ?: rtrim($r->client->full_name, ' -')) : 'Deleted client';
    $names = ['New' => 'New', 'InReview' => 'Being priced', 'Quoted' => 'Quoted', 'Approved' => 'Approved', 'Closed' => 'Closed'];
    $facts = ['Stage' => $names[$r->status] ?? $r->status, 'Priority' => $r->priority ?: 'Not set', 'Came in' => $r->created_at->format('j M Y')];
@endphp
<x-crm.page :title="$r->title" heading="Client request" small="Back to requests" :back="route('crm.requests.index')" data="{ del: null }">
    <section class="dsh-card dsh-money" aria-label="Where this request stands">
        <div class="dsh-view led-brief">
            <h1 class="dsh-money__say"><span>{{ $r->title }}</span> <span data-b>{{ $r->status === 'Closed' ? 'This one is closed.' : $step['say'] . '.' }}</span></h1>
            <dl class="led-facts">@foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd class="{{ $label === 'Priority' && $value === 'Urgent' ? 'is-late' : '' }}">{{ $value }}</dd></div>@endforeach</dl>
            <div class="dsh-decide led-reach">
                @if ($quote)<a class="dsh-btn" href="{{ route('crm.quotes.show', $quote) }}">Open the quote</a>
                @elseif ($r->client && in_array($r->status, ['New', 'InReview']))<a class="dsh-btn" href="{{ route('crm.quotes.create', ['client_id' => $r->client_id, 'request' => $r->id]) }}">Write the quote</a>@endif
                <a class="dsh-btn is-plain" href="{{ route('crm.requests.edit', $r) }}">Edit</a>
            </div>
        </div>
    </section>
    <section class="dsh-card led-details">
        <header><h2>Details</h2></header>
        <dl class="led-dl">
            <div><dt>Client</dt><dd>@if ($r->client)<a href="{{ route('crm.clients.show', $r->client) }}">{{ $name }}</a>@else{{ $name }}@endif</dd></div>
            @foreach (array_filter(['Email' => $r->client?->email, 'Phone' => $r->client?->phone_number, 'Service' => $r->service?->name, 'Request' => $r->request_id]) as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
        </dl>
        <div class="led-acts"><button type="button" class="led-del" @click="del = 1">Delete request</button></div>
    </section>
    <div class="led-col"><section class="dsh-card"><header><h2>What they asked for</h2></header><p class="{{ $r->description ? 'led-msg' : 'led-note' }}">{{ $r->description ?: 'Nothing written down yet. Add it under Edit.' }}</p></section></div>
    <div class="led-col"><section class="dsh-card"><header><h2>Notes</h2><span>Only your team sees these</span></header><p class="{{ $r->assessment_notes ? 'led-msg' : 'led-note' }}">{{ $r->assessment_notes ?: 'No notes yet.' }}</p></section></div>
    <x-crm.modal show="del" title="Delete this request?" yes="Delete request" no="Keep it" method="DELETE" late :action="route('crm.requests.destroy', $r)"><p>“{{ $r->title }}” will be removed from your requests. Setting it to Closed under Edit keeps a record.</p></x-crm.modal>
</x-crm.page>
