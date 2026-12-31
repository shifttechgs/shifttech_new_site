@php
    $name = $client->company ?: rtrim($client->full_name, ' -');
    $person = rtrim($client->full_name, ' -');
    $cash = fn ($v, $code = 'ZAR') => (in_array($code, [null, '', 'ZAR'], true) ? 'R' : $code) . "\u{00A0}" . number_format((float) $v, 0, '.', "\u{00A0}");
    $words = fn ($s) => ucfirst(strtolower(\Illuminate\Support\Str::headline((string) $s)));
    $digits = preg_replace('/\D+/', '', (string) $client->phone_number);
    $wa = $digits ? (str_starts_with($digits, '0') ? '27' . substr($digits, 1) : $digits) : null;
    $new = fn ($what) => route("crm.$what.create", ['client_id' => $client->client_id]);
    $facts = [
        'Owes you'     => $f['owes'] ?? 'Nothing',
        'Every month'  => ($f['monthly'] ?? null) === null ? 'None' : ($f['monthly'] > 0 ? $cash($f['monthly']) : 'No amount set'),
        'Last invoice' => ($f['last'] ?? null)?->format('j M Y') ?? 'Never',
        'With you since' => $client->created_at->format('M Y'),
    ];
    $details = array_filter([
        'Contact'     => $client->company ? $person : null,
        'Email'       => $client->email,
        'Phone'       => $client->phone_number,
        'Prefers'     => $client->communication_preference ? (strtolower($client->communication_preference) === 'whatsapp' ? 'WhatsApp' : $words($client->communication_preference)) : null,
        'Address'     => implode(', ', array_filter([$client->street, $client->city, $client->province, $client->postal_code, $client->country])),
        'Came from'   => $client->lead_source ? $words($client->lead_source) : null,
        'Looked after by' => $client->assignedRep?->name,
        'Client ID'   => $client->client_id,
    ]);
    $parts = [
        ['label' => 'Paid', 'value' => $sums['paid'], 'color' => '#84b63a'], ['label' => 'Waiting', 'value' => $sums['waiting'], 'color' => '#020e09'],
        ['label' => 'Late', 'value' => $sums['late'], 'color' => '#c8483f'], ['label' => 'Draft', 'value' => $sums['draft'], 'color' => '#cdd4d0'],
    ];

    // the three lists: [title, link to add one, what an empty list says, rows of [name, small print, amount, status, is it late, date, url]]
    $lists = [
        ['Invoices', $new('invoices'), 'New invoice', 'No invoices yet.', $client->invoices->sortByDesc('invoice_date')->map(fn ($i) => [
            $i->invoice_id, null, $cash($i->total_amount, $i->currency),
            in_array($i->id, $lateIds) ? 'Late' : (['Sent' => 'Waiting', 'PartiallyPaid' => 'Part paid', 'Overdue' => 'Waiting'][$i->status] ?? $words($i->status)),
            in_array($i->id, $lateIds), $i->due_date ? 'Due ' . $i->due_date->format('j M Y') : 'No due date', route('crm.invoices.show', $i),
        ])],
        ['Quotes', $new('quotes'), 'New quote', 'No quotes yet.', $client->quotes->sortByDesc('quote_date')->map(fn ($q) => [
            $q->job_title ?: $q->quote_id, $q->job_title ? $q->quote_id : null, $cash($q->grand_total, $q->currency), $words($q->status), false, $q->quote_date?->format('j M Y') ?? 'No date', route('crm.quotes.show', $q),
        ])],
        ['Projects', $new('projects'), 'New project', 'No projects yet.', $client->jobs->sortByDesc('created_at')->map(fn ($j) => [
            $j->job_title ?: $j->job_id, $j->job_title ? $j->job_id : null, null, $words($j->job_status), false, $j->target_date ? 'Launch ' . $j->target_date->format('j M Y') : 'No launch date', route('crm.projects.show', $j),
        ])],
    ];
@endphp
<x-crm::layout title="{{ $name }}">
{{-- Styles: public/css/crm-dashboard.css (cards, circle) and crm-list.css. What the headline says: ClientController::show. --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush

<x-slot:heading>
    <span class="lx-hello"><small><a href="{{ route('crm.clients.index') }}">Back to clients</a></small><b>{{ $client->client_type }}</b></span>
</x-slot:heading>

<div class="dsh is-page" x-data="{ del: false }">
    <p class="dsh-hello"><small><a href="{{ route('crm.clients.index') }}">Back to clients</a></small>{{ $client->client_type }}</p>

    <section class="dsh-card dsh-money led-brief" aria-label="Where this client stands">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $name }}</span> <span data-b>{{ $says }}</span></h1>
            <dl class="led-facts">
                @foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd class="{{ $label === 'Owes you' && $lateIds ? 'is-late' : '' }}">{{ $value }}</dd></div>@endforeach
            </dl>
            <div class="dsh-decide led-reach">
                @if ($act)<a class="dsh-btn" href="{{ route('crm.invoices.show', $act) }}">{{ $lateIds ? 'Open late invoice' : 'Open draft invoice' }}</a>@endif
                <a class="dsh-btn {{ $act ? 'is-plain' : '' }}" href="{{ $new('quotes') }}">New quote</a>
                <a class="dsh-btn is-plain" href="{{ $new('invoices') }}">New invoice</a>
                <a class="dsh-btn is-plain" href="{{ $new('projects') }}">New project</a>
            </div>
        </div>
    </section>

    <section class="dsh-card dsh-leads is-money">
        <header><h2>Invoiced so far</h2>@if ($others)<span>{{ $currency === 'ZAR' ? 'Rand' : $currency }} only</span>@endif</header>
        @if (array_sum($sums) > 0)
            @include('crm.dashboard.donut', ['big' => $cash(array_sum($sums), $currency), 'small' => 'in total', 'parts' => array_map(fn ($p) => $p + ['text' => $cash($p['value'], $currency)], $parts)])
        @else
            <p class="led-note">Nothing invoiced yet.</p>
            <div class="led-acts"><a class="dsh-btn is-plain" href="{{ $new('invoices') }}">New invoice</a></div>
        @endif
    </section>

    <div class="led-col">
        @foreach ($lists as [$title, $add, $addLabel, $none, $rows])
            <section class="dsh-card" x-data="{ all: false }">
                <header><h2>{{ $title }}@if ($rows->count()) <span class="led-n">{{ $rows->count() }}</span>@endif</h2><a href="{{ $add }}">{{ $addLabel }}</a></header>
                @if ($rows->isEmpty())
                    <p class="led-note">{{ $none }}</p>
                @else
                    <table class="lds-table led-rows">
                        <thead class="lds-sr"><tr><th>Name</th><th>Status</th><th>Date</th><th>Amount</th></tr></thead>
                        <tbody>
                        @foreach ($rows->values() as $k => [$what, $id, $sum, $state, $isLate, $date, $url])
                            <tr @if ($k >= 5) x-show="all" x-cloak @endif>
                                <td class="lds-who"><span><a href="{{ $url }}">{{ $what }}</a>@if ($id)<small>{{ $id }}</small>@endif</span></td>
                                <td class="{{ $isLate ? 'is-late' : '' }}"><b>{{ $state }}</b></td>
                                <td class="is-extra">{{ $date }}</td>
                                <td class="led-sum">@if ($sum)<b>{{ $sum }}</b>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    @if ($rows->count() > 5)<button type="button" class="led-more" x-show="! all" @click="all = true">Show all {{ $rows->count() }}</button>@endif
                @endif
            </section>
        @endforeach
    </div>

    <div class="led-col">
        <section class="dsh-card">
            <header><h2>Details</h2><a href="{{ route('crm.clients.edit', $client) }}">Edit</a></header>
            <dl class="led-dl">
                @foreach ($details as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>@if ($label === 'Email')<a href="mailto:{{ $value }}">{{ $value }}</a>@elseif ($label === 'Phone')<a href="tel:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
                @endforeach
            </dl>
            @if ($wa || $client->email)
                <div class="led-acts">
                    @if ($wa)<a class="dsh-btn is-plain" href="tel:{{ $client->phone_number }}">Call</a><a class="dsh-btn is-plain" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                    @if ($client->email)<a class="dsh-btn is-plain" href="mailto:{{ $client->email }}">Email</a>@endif
                </div>
            @endif
        </section>

        @if ($recurring->isNotEmpty())
            <section class="dsh-card">
                <header><h2>Recurring</h2></header>
                <dl class="led-dl">
                    @foreach ($recurring as $r)
                        <div><dt><a href="{{ route('crm.recurring.edit', $r) }}">{{ $words($r->frequency) }}{{ $r->status === 'Paused' ? ', paused' : '' }}</a>@if ($r->status === 'Active' && $r->next_invoice_date)<small>Next {{ $r->next_invoice_date->format('j M Y') }}</small>@endif</dt><dd>{{ (float) $r->total_amount > 0 ? $cash($r->total_amount) : 'No amount set' }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        <section class="dsh-card">
            <header><h2>Notes</h2></header>
            <p class="{{ $client->notes ? 'led-msg' : 'led-note' }}">{{ $client->notes ?: 'No notes yet. Add them under Edit.' }}</p>
            <div class="led-acts"><button type="button" class="led-del" @click="del = true">Delete client</button></div>
        </section>
    </div>

    {{-- outside the frosted cards: a fixed box inside one would be trapped in it --}}
    <div x-show="del" x-cloak class="crm-modal-overlay" @click.self="del = false" @keydown.escape.window="del = false">
        <div class="crm-modal led-modal" role="dialog" aria-modal="true" aria-labelledby="del-title">
            <h2 id="del-title">Delete this client?</h2>
            <p>{{ $name }} will be removed from your clients. Their quotes, projects and invoices stay. If they stopped working with you, setting them to Inactive keeps them on file.</p>
            <div class="led-acts">
                <form method="POST" action="{{ route('crm.clients.destroy', $client) }}">@csrf @method('DELETE')<button type="submit" class="dsh-btn is-late">Delete client</button></form>
                <button type="button" class="dsh-btn is-plain" @click="del = false">Keep them</button>
            </div>
        </div>
    </div>
</div>
@include('crm.dashboard.donut-script')
</x-crm::layout>
