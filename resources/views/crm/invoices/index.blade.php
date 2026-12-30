<x-crm::layout title="Invoices">
{{-- Styles: public/css/crm-dashboard.css (cards, circle) and crm-list.css (the list). Order and sums: InvoiceController. What counts as late: Invoice::isLate. --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush
@php
    // cents only when there are any
    $cash = fn ($v, $code = 'ZAR') => (in_array($code, [null, '', 'ZAR'], true) ? 'R' : $code) . "\u{00A0}" . number_format((float) $v, fmod(round((float) $v, 2), 1) ? 2 : 0, '.', "\u{00A0}");
    $who = fn ($i) => $i->client ? ($i->client->company ?: rtrim($i->client->full_name, ' -')) : 'Deleted client';
    $today = \Illuminate\Support\Carbon::parse(now('Africa/Johannesburg')->toDateString());
    $days = fn ($i) => $i->due_date ? (int) $today->diffInDays(\Illuminate\Support\Carbon::parse($i->due_date->toDateString()), false) : null;
    $count = fn ($n) => $n === 1 ? '1 day' : "{$n} days";
    $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84'];
    $tabs = array_filter(['' => 'All', 'late' => 'Late', 'waiting' => 'Waiting', 'Draft' => 'Drafts', 'Paid' => 'Paid', 'Cancelled' => 'Cancelled'], fn ($k) => $k !== 'Cancelled' || $counts[$k] || $status === $k, ARRAY_FILTER_USE_KEY);
    $q = fn (array $extra) => route('crm.invoices.index', array_filter(array_merge(request()->only('q', 'type', 'per_page', 'status'), $extra), fn ($v) => $v !== null && $v !== ''));

    $a = match (true) {
        $counts[''] === 0    => 'No invoices yet.',
        $counts['late'] > 0  => $sums['late'] . ' is late.',
        $counts['waiting'] > 0 => $sums['waiting'] . ' is on its way.',
        default              => 'Nobody owes you money.',
    };
    $b = match (true) {
        $counts[''] === 0     => 'Send one and it shows here.',
        $counts['Draft'] > 0  => $sums['draft'] . ' hasn’t been sent.',
        $counts['late'] > 0   => $counts['waiting'] ? $sums['waiting'] . ' more is on its way.' : 'Everything else is paid.',
        $counts['waiting'] > 0 => 'None of it is late.',
        default               => 'Everything is paid.',
    };
    $stats = [
        ['Late', $sums['late'] ?: 'Nothing', $q(['status' => 'late']), $counts['late'] > 0],
        ['Waiting', $sums['waiting'] ?: 'Nothing', $q(['status' => 'waiting']), false],
        ['Not sent yet', $sums['draft'] ?: 'Nothing', $q(['status' => 'Draft']), false],
        ['Paid this year', $sums['paid'] ?: 'Nothing', $q(['status' => 'Paid']), false],
    ];
@endphp

<x-slot:heading>
    <span class="lx-hello"><small>Late ones first</small><b>Invoices</b></span>
</x-slot:heading>

<div class="dsh is-page" x-data="{ send: null }">
    <p class="dsh-hello"><small>Late ones first</small>Invoices</p>

    <section class="dsh-card dsh-money" aria-label="Where your invoices stand">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
            <ul class="dsh-facts is-sums">
                @foreach ($stats as [$label, $value, $link, $late])
                    <li><a href="{{ $link }}"><span>{{ $label }}</span><b class="{{ $late ? 'is-late' : '' }}">{{ $value }}</b></a></li>
                @endforeach
            </ul>
            <div class="dsh-decide">
                @if ($first && $first->status !== 'Draft')
                    <p>Start with {{ \Illuminate\Support\Str::limit($who($first), 40) }}: {{ $cash($first->balance, $first->currency) }}{{ $first->due_date ? ', due ' . $first->due_date->format('j F') : '' }}.</p>
                    <a class="dsh-btn" href="{{ route('crm.invoices.show', $first) }}">Open this invoice</a>
                @elseif ($first)
                    <p>Start with {{ \Illuminate\Support\Str::limit($who($first), 40) }}: written {{ $first->invoice_date?->format('j F') ?? 'earlier' }}, not sent.</p>
                    <a class="dsh-btn" href="{{ route('crm.invoices.show', $first) }}">Open this draft</a>
                @else
                    <p>{{ $counts[''] ? 'Nothing to chase today.' : 'Finished some work? Invoice it.' }}</p>
                    <a class="dsh-btn" href="{{ route('crm.invoices.create') }}">New invoice</a>
                @endif
            </div>
        </div>
    </section>

    <section class="dsh-card dsh-leads is-money">
        <header><h2>What you billed for</h2><span>Last 12 months</span></header>
        @if ($work)
            @include('crm.dashboard.donut', [
                'big' => $cash(array_sum(array_column($work, 'value'))), 'small' => 'in total',
                'parts' => array_map(fn ($p, $k) => $p + ['text' => $cash($p['value']), 'color' => $hues[$k]], $work, array_keys($work)),
            ])
        @else
            <p class="led-note">Nothing sent in the last 12 months.</p>
        @endif
    </section>

    <section class="dsh-card lds" aria-label="Invoice list">
        <div class="lds-bar">
            <nav class="lds-tabs" aria-label="Show invoices by status">
                @foreach ($tabs as $key => $label)
                    <a href="{{ $q(['status' => $key]) }}" @if ($status === (string) $key) aria-current="page" @endif>{{ $label }} <em>{{ $counts[$key] }}</em></a>
                @endforeach
            </nav>
            <a href="{{ route('crm.invoices.create') }}" class="dsh-btn">New invoice</a>
        </div>

        <form method="GET" class="lds-tools" role="search">
            @foreach (request()->only('status', 'per_page') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <label class="lds-search">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search client or invoice number" aria-label="Search invoices">
            </label>
            <select name="type" data-native aria-label="What it was for" onchange="this.form.submit()">
                <option value="">All work</option>
                @foreach ($types as $k => $label)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $label }}</option>@endforeach
            </select>
            @if (request('q') || request('type'))<a class="lds-clear" href="{{ $q(['q' => null, 'type' => null]) }}">Clear</a>@endif
        </form>

        @if ($invoices->isEmpty())
            <p class="lds-empty">
                @if (request('q') || request('type') || $status !== '')
                    No invoices match. <a href="{{ route('crm.invoices.index') }}">Show all invoices</a>
                @else
                    No invoices yet. <a href="{{ route('crm.invoices.create') }}">Write your first invoice</a>
                @endif
            </p>
        @else
            <table class="lds-table">
                <thead><tr><th>Client</th><th>Next step</th><th class="is-extra">Due</th><th class="is-wide">For</th><th class="lds-num is-extra">Total</th><th class="lds-num">Still owed</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($invoices as $inv)
                    @php
                        $d = $days($inv);
                        $late = $inv->isLate();
                        $open = in_array($inv->status, \App\Models\Invoice::OWED, true) ? (float) $inv->balance : 0;
                        $stale = $inv->status === 'Draft' && $d !== null && $d < 0;   // sent as it is, it would arrive already late
                        [$step, $note] = match (true) {
                            $late                          => ['Ask for payment', $d !== null && $d < 0 ? $count(-$d) . ' late' : 'Marked late'],
                            $stale                         => ['Change due date, then send', 'Draft'],
                            $inv->status === 'Draft'       => ['Send it', 'Draft'],
                            $inv->status === 'Paid'        => ['Paid', $inv->paid_at?->format('j M Y')],
                            $inv->status === 'Cancelled'   => ['Cancelled', null],
                            default                        => ['Wait for payment', match (true) { $d === null => null, $d === 0 => 'Due today', default => 'Due in ' . $count($d) }],
                        };
                        if ($inv->status === 'PartiallyPaid') { $note = trim('Part paid' . ($note ? ', ' . lcfirst($note) : '')); }
                    @endphp
                    <tr>
                        <td class="lds-who"><span><a href="{{ route('crm.invoices.show', $inv) }}">{{ $who($inv) }}</a><small>{{ $inv->invoice_id }}</small></span></td>
                        <td class="{{ $late ? 'is-late' : '' }} {{ in_array($inv->status, ['Paid', 'Cancelled']) ? 'is-done' : '' }}"><b>{{ $step }}</b>@if ($note)<small>{{ $note }}</small>@endif</td>
                        <td class="is-extra">{{ $inv->due_date?->format('j M Y') ?? 'No date' }}</td>
                        <td class="is-wide">{{ $types[$inv->invoice_type ?: 'project'] ?? ucfirst($inv->invoice_type) }}</td>
                        <td class="lds-num is-extra"><b>{{ $cash($inv->total_amount, $inv->currency) }}</b></td>
                        <td class="lds-num {{ $late ? 'is-late' : '' }}">@if ($open > 0)<b>{{ $cash($open, $inv->currency) }}</b>@elseif ($inv->status === 'Draft') Not sent @else Nothing @endif</td>
                        <td class="is-extra lds-acts">
                            @if ($inv->status === 'Draft' && $inv->client?->email)
                                <button type="button" class="lds-edit" aria-label="Send {{ $inv->invoice_id }}" @click="send = {{ \Illuminate\Support\Js::from(['id' => $inv->invoice_id, 'sum' => $cash($inv->total_amount, $inv->currency), 'to' => $inv->client->email, 'url' => route('crm.invoices.send', $inv), 'edit' => route('crm.invoices.edit', $inv), 'stale' => $stale ? $inv->due_date->format('j F') : null]) }}">Send</button>
                            @endif
                            <a class="lds-edit" href="{{ route('invoice.pdf', $inv->invoice_id) }}" target="_blank" rel="noopener" aria-label="PDF of {{ $inv->invoice_id }}">PDF</a>
                            <a class="lds-edit" href="{{ route('crm.invoices.edit', $inv) }}" aria-label="Edit {{ $inv->invoice_id }}">Edit</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $invoices])
        @endif
    </section>

    {{-- outside the frosted cards: a fixed box inside one would be trapped in it --}}
    <div x-show="send" x-cloak class="crm-modal-overlay" @click.self="send = null" @keydown.escape.window="send = null">
        <div class="crm-modal led-modal" role="dialog" aria-modal="true" aria-labelledby="send-title">
            <h2 id="send-title">Send this invoice?</h2>
            <p><span x-text="send?.id"></span> for <span x-text="send?.sum"></span> will be emailed to <span x-text="send?.to"></span>.</p>
            <p x-show="send?.stale">Its due date, <span x-text="send?.stale"></span>, has passed, so it will be late as soon as it arrives. <a :href="send?.edit">Change the date first</a></p>
            <div class="led-acts">
                <form method="POST" :action="send?.url">@csrf<button type="submit" class="dsh-btn">Send invoice</button></form>
                <button type="button" class="dsh-btn is-plain" @click="send = null">Not yet</button>
            </div>
        </div>
    </div>
</div>
@include('crm.dashboard.donut-script')
</x-crm::layout>
