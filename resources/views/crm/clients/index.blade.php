<x-crm::layout title="Clients">
{{-- Styles: public/css/crm-dashboard.css (cards, circle) and crm-list.css (the list). Wording and order: ClientController. --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush
@php
    $money = fn ($v) => "R\u{00A0}" . number_format((float) $v, 0, '.', "\u{00A0}");
    $name = fn ($c) => $c->company ?: $c->full_name;
    $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84'];
    $tabs = ['' => 'All', 'Client' => 'Clients', 'owing' => 'Owe you money', 'recurring' => 'Pay every month', 'Lead' => 'Leads', 'Inactive' => 'Inactive'];
    $q = fn (array $extra) => route('crm.clients.index', array_filter(array_merge(request()->only('q', 'source', 'per_page', 'type'), $extra), fn ($v) => $v !== null && $v !== ''));
    $total = array_sum(array_column($income, 'value'));
    $n = $counts['Client']; $owing = $counts['owing']; $rec = $counts['recurring'];

    $a = match (true) {
        $counts[''] === 0 => 'No clients yet.',
        $owing > 0        => $owing === 1 ? 'One client owes you money.' : "{$owing} clients owe you money.",
        default           => 'Nobody owes you money.',
    };
    $b = match (true) {
        $counts[''] === 0 => 'Add one, or convert a lead.',
        $lateSum !== ''   => "{$lateSum} is late.",
        $owing > 0        => 'None of it is late.',
        $rec === 0        => 'Nobody pays you every month yet.',
        default           => $rec === 1 ? 'One pays you every month.' : "{$rec} pay you every month.",
    };
    $stats = [
        ['Clients', $n, null, $q(['type' => 'Client']), false],
        ['Owed to you', $owed ?: 'R 0', null, $q(['type' => 'owing']), $lateSum !== '' && $lateSum === $owed],
        ['Pay every month', $rec, $monthly > 0 ? $money($monthly) : null, $q(['type' => 'recurring']), false],
        ['Quiet for 6 months', $quiet->count(), null, null, false],
    ];
@endphp

<x-slot:heading>
    <span class="lx-hello"><small>Needs you first</small><b>Clients</b></span>
</x-slot:heading>

<div class="dsh is-page">
    <p class="dsh-hello"><small>Needs you first</small>Clients</p>

    <section class="dsh-card dsh-money" aria-label="Where your clients stand">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
            <ul class="dsh-facts">
                @foreach ($stats as [$label, $value, $note, $link, $late])
                    <li><a @if ($link) href="{{ $link }}" @endif><span>{{ $label }}</span><b class="{{ $late ? 'is-late' : '' }}">{{ $value }}</b>@if ($note)<em>{{ $note }}</em>@endif</a></li>
                @endforeach
            </ul>
            <div class="dsh-decide">
                @if ($chase)
                    <p>Start with {{ \Illuminate\Support\Str::limit($name($chase), 40) }}: payment was due {{ $facts[$chase->client_id]['late']->format('j F') }}.</p>
                    <a class="dsh-btn" href="{{ route('crm.clients.show', $chase) }}">Open this client</a>
                @elseif ($first = $quiet->first())
                    <p>Check in with {{ \Illuminate\Support\Str::limit($name($first), 40) }}: {{ ($last = $facts[$first->client_id]['last'] ?? null) ? 'no invoice since ' . $last->format('F Y') : 'never invoiced' }}.</p>
                    <a class="dsh-btn" href="{{ route('crm.clients.show', $first) }}">Open this client</a>
                @else
                    <p>{{ $n ? 'Everyone is up to date.' : 'Won some work? Add the client so you can quote and invoice them.' }}</p>
                    <a class="dsh-btn" href="{{ route('crm.clients.create') }}">Add client</a>
                @endif
            </div>
        </div>
    </section>

    <section class="dsh-card dsh-leads is-money">
        <header><h2>Who paid you</h2><span>Last 12 months</span></header>
        @if ($income)
            @include('crm.dashboard.donut', [
                'big' => $money($total), 'small' => 'in total',
                'parts' => array_map(fn ($p, $k) => $p + ['text' => $money($p['value']), 'color' => $hues[$k]], $income, array_keys($income)),
            ])
        @else
            <p class="led-note">No payments recorded in the last 12 months. Mark an invoice as paid and it shows here.</p>
        @endif
    </section>

    <section class="dsh-card lds" aria-label="Client list">
        <div class="lds-bar">
            <nav class="lds-tabs" aria-label="Show clients by group">
                @foreach ($tabs as $key => $label)
                    <a href="{{ $q(['type' => $key]) }}" @if ($type === $key) aria-current="page" @endif>{{ $label }} <em>{{ $counts[$key] }}</em></a>
                @endforeach
            </nav>
            <a href="{{ route('crm.clients.create') }}" class="dsh-btn">Add client</a>
        </div>

        <form method="GET" class="lds-tools" role="search">
            @foreach (request()->only('type', 'source', 'per_page') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <label class="lds-search">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, company, email or phone" aria-label="Search clients">
            </label>
            @if (request('q') || request('source'))<a class="lds-clear" href="{{ $q(['q' => null, 'source' => null]) }}">Clear</a>@endif
        </form>

        @if ($clients->isEmpty())
            <p class="lds-empty">
                @if (request('q') || request('source') || $type !== '')
                    No clients match. <a href="{{ route('crm.clients.index') }}">Show all clients</a>
                @else
                    No clients yet. <a href="{{ route('crm.clients.create') }}">Add your first client</a>
                @endif
            </p>
        @else
            <table class="lds-table">
                <thead><tr><th>Client</th><th>Next step</th><th class="is-extra">Owes you</th><th class="is-wide">Every month</th><th class="is-extra">Last invoice</th><th class="is-wide">Contact</th><th class="is-extra"><span class="lds-sr">Edit</span></th></tr></thead>
                <tbody>
                @foreach ($clients as $client)
                    @php
                        $f = $facts[$client->client_id] ?? ['late' => null, 'owes' => null, 'monthly' => null, 'last' => null];
                        [$step, $urgent, $fine] = $steps[$client->id];
                    @endphp
                    <tr>
                        <td><div class="lds-who">
                            <span class="lds-face" aria-hidden="true">{{ mb_strtoupper(mb_substr($client->firstname, 0, 1) . mb_substr(ltrim((string) $client->lastname, '- '), 0, 1)) }}</span>
                            <span><a href="{{ route('crm.clients.show', $client) }}">{{ $name($client) }}</a><small>{{ $client->company ? rtrim($client->full_name, ' -') : $client->client_id }}</small></span>
                        </div></td>
                        <td class="{{ $urgent ? 'is-late' : '' }} {{ $fine ? 'is-done' : '' }}"><b>{{ $step }}</b>@if ($client->client_type !== 'Client')<small>{{ $client->client_type }}</small>@endif</td>
                        <td class="is-extra {{ $f['late'] ? 'is-late' : '' }}">@if ($f['owes'])<b>{{ $f['owes'] }}</b>@else Nothing @endif</td>
                        <td class="is-wide">@if ($f['monthly'] > 0)<b>{{ $money($f['monthly']) }}</b>@elseif ($f['monthly'] !== null) No amount set @else None @endif</td>
                        <td class="is-extra">{{ $f['last'] ? $f['last']->format('j M Y') : 'Never' }}</td>
                        <td class="is-wide lds-contact">{{ $client->email ?: ($client->phone_number ?: 'Not given') }}@if ($client->email && $client->phone_number)<small>{{ $client->phone_number }}</small>@endif</td>
                        <td class="is-extra"><a class="lds-edit" href="{{ route('crm.clients.edit', $client) }}" aria-label="Edit {{ $name($client) }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $clients])
        @endif
    </section>
</div>
@include('crm.dashboard.donut-script')
</x-crm::layout>
