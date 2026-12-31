<x-crm::layout title="Leads">
{{-- Styles: public/css/crm-dashboard.css (cards, circle) and crm-list.css (the list). --}}
@push('head')
@foreach (['crm-dashboard', 'crm-list'] as $css)
<link rel="stylesheet" href="{{ asset("css/$css.css") }}?v={{ filemtime(public_path("css/$css.css")) }}">
@endforeach
@endpush
@php
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $tabs = ['open' => 'Open'] + array_combine($funnel, $funnel) + ['all' => 'All'];
    $tabCount = fn ($k) => match ($k) {
        'open' => $stats['open'],
        'all'  => $counts->sum(),
        default => (int) ($counts[$k] ?? 0),
    };
    $q = fn (array $extra) => route('crm.leads.index', array_filter(array_merge(request()->only('q', 'source', 'per_page'), $extra), fn ($v) => $v !== null && $v !== ''));
    $hue = ['New' => '#b9d68c', 'Contacted' => '#84b63a', 'Qualified' => '#4a7322', 'Proposal Sent' => '#020e09'];
    $say = ucfirst(...);

    [$a, $b] = match (true) {
        $stats['new'] > 0  => [
            $stats['new'] === 1 ? 'One lead is waiting for a first reply.' : "{$stats['new']} leads are waiting for a first reply.",
            $waited < 1 ? 'All of them came in today.' : ($stats['new'] === 1 ? 'It has waited ' : 'The longest has waited ') . $waited . ' ' . \Illuminate\Support\Str::plural('day', $waited) . '.',
        ],
        $stats['open'] > 0 => ['Every new lead has had a reply.', $stats['open'] === 1 ? 'One is still being worked.' : "{$stats['open']} are still being worked."],
        default            => ['No open leads right now.', 'Enquiries from the website arrive here.'],
    };
    if ($stats['new'] === 1 && $waited < 1) $b = 'It came in today.';
    $facts = [
        ['Open', $stats['open'], null, $q(['status' => null]), false],
        ['Waiting over 2 days', $stats['overdue'], null, $q(['status' => 'New']), $stats['overdue'] > 0],
        ['New this month', $stats['this_month'], null, $q(['status' => 'all']), false],
        ['Converted', $stats['converted'], $stats['rate'] . '% of all leads', $q(['status' => 'Converted']), false],
    ];
    $filtered = request('q') || request('source') || $status !== 'open';
@endphp

<x-slot:heading>
    <span class="lx-hello"><small>Most urgent first</small><b>Leads</b></span>
</x-slot:heading>

<div class="dsh is-page">
    <p class="dsh-hello"><small>Most urgent first</small>Leads</p>

    <section class="dsh-card dsh-money" aria-label="Where your leads stand">
        <div class="dsh-view">
            <h1 class="dsh-money__say"><span>{{ $a }}</span> <span data-b>{{ $b }}</span></h1>
            <ul class="dsh-facts">
                @foreach ($facts as [$label, $value, $note, $link, $late])
                    <li><a href="{{ $link }}"><span>{{ $label }}</span><b class="{{ $late ? 'is-late' : '' }}">{{ $value }}</b>@if ($note)<em>{{ $note }}</em>@endif</a></li>
                @endforeach
            </ul>
            <div class="dsh-decide">
                @if ($first)
                    <p>Start with {{ \Illuminate\Support\Str::limit($first->name, 40) }}: {{ \App\Http\Controllers\Crm\LeadsController::nextInWords($first) }}.</p>
                    <a class="dsh-btn" href="{{ route('crm.leads.show', $first) }}">Open this lead</a>
                @else
                    <p>Had a call or a referral? Add it so it isn’t forgotten.</p>
                    <a class="dsh-btn" href="{{ route('crm.leads.create') }}">Add lead</a>
                @endif
            </div>
        </div>
    </section>

    <section class="dsh-card dsh-leads">
        <header><h2>Open leads by stage</h2><a href="{{ route('crm.pipeline') }}">Pipeline</a></header>
        @include('crm.dashboard.donut', [
            'big' => $stats['open'], 'small' => 'open',
            'parts' => array_map(fn ($s) => ['label' => $say(strtolower($s)), 'value' => (int) ($counts[$s] ?? 0), 'text' => (string) (int) ($counts[$s] ?? 0), 'color' => $hue[$s], 'url' => $q(['status' => $s])], array_keys($hue)),
        ])
    </section>

    <section class="dsh-card lds" aria-label="Lead list">
        <div class="lds-bar">
            <nav class="lds-tabs" aria-label="Show leads by stage">
                @foreach ($tabs as $key => $label)
                    <a href="{{ $q(['status' => $key === 'open' ? null : $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $say(strtolower($label)) }} <em>{{ $tabCount($key) }}</em></a>
                @endforeach
            </nav>
            <a href="{{ route('crm.leads.create') }}" class="dsh-btn">Add lead</a>
        </div>

        <form method="GET" class="lds-tools" role="search">
            @if ($status !== 'open')<input type="hidden" name="status" value="{{ $status }}">@endif
            @if (request('per_page'))<input type="hidden" name="per_page" value="{{ request('per_page') }}">@endif
            <label class="lds-search">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, company, email or phone" aria-label="Search leads">
            </label>
            <select name="source" onchange="this.form.submit()" aria-label="Source">
                <option value="">All sources</option>
                @foreach ($sources as $k => $label)
                    <option value="{{ $k }}" @selected(request('source') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            @if (request('q') || request('source'))
                <a class="lds-clear" href="{{ $q(['q' => null, 'source' => null, 'status' => $status === 'open' ? null : $status]) }}">Clear</a>
            @endif
        </form>

        @if ($leads->isEmpty())
            <p class="lds-empty">
                @if ($filtered)
                    No leads match. <a href="{{ route('crm.leads.index') }}">Show open leads</a>
                @else
                    No open leads. Enquiries from the website arrive here. You can <a href="{{ route('crm.leads.create') }}">add a call or referral</a> yourself.
                @endif
            </p>
        @else
            <table class="lds-table">
                <thead><tr><th>Lead</th><th>Next step</th><th class="is-extra">Stage</th><th class="is-wide">Interested in</th><th class="is-wide">Source</th><th class="is-extra">Received</th></tr></thead>
                <tbody>
                @foreach ($leads as $lead)
                    @php
                        [$action, $tone] = \App\Http\Controllers\Crm\LeadsController::nextAction($lead);
                        $svc = collect($lead->services_interested)->filter()->implode(', ');
                        $stage = $say(strtolower($lead->status));
                    @endphp
                    <tr>
                        <td><div class="lds-who">
                            <span class="lds-face" aria-hidden="true">{{ $initials($lead->name) }}</span>
                            <span><a href="{{ route('crm.leads.show', $lead) }}">{{ $lead->name }}</a><small>{{ $lead->company ?: ($lead->email ?: $lead->phone) }}</small></span>
                        </div></td>
                        <td class="{{ $tone === 'danger' ? 'is-late' : '' }} {{ $tone === 'gray' ? 'is-done' : '' }}"><b>{{ $action }}</b>@if (in_array($lead->priority, ['Urgent', 'High', 'Low']))<small>{{ $lead->priority }} priority</small>@endif</td>
                        <td class="is-extra"><span class="lds-stage"><i style="background: {{ $hue[$lead->status] ?? '#a9b5af' }}"></i>{{ $stage }}</span></td>
                        <td class="is-wide"><span class="lds-svc" title="{{ $svc }}">{{ $svc ?: 'Not given' }}</span></td>
                        <td class="is-wide">{{ $sources[$lead->source] ?? ucfirst((string) $lead->source) }}</td>
                        <td class="is-extra" title="{{ $lead->created_at->tz('Africa/Johannesburg')->format('d M Y H:i') }}">{{ $lead->created_at->diffForHumans() }}<small>{{ $lead->lead_id }}</small></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $leads])
        @endif
    </section>
</div>
@include('crm.dashboard.donut-script')
</x-crm::layout>
