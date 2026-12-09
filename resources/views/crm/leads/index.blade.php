<x-crm::layout title="Leads">
@php
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $tabs = ['open' => 'Open'] + array_combine($funnel, $funnel) + ['all' => 'All'];
    $tabCount = fn ($k) => match ($k) {
        'open' => $stats['open'],
        'all'  => $counts->sum(),
        default => (int) ($counts[$k] ?? 0),
    };
    $q = fn (array $extra) => route('crm.leads.index', array_filter(array_merge(request()->only('q', 'source', 'per_page'), $extra), fn ($v) => $v !== null && $v !== ''));
@endphp

<div class="lxl-head">
    <div>
        <h1>Leads</h1>
        <p>Every enquiry: the website’s forms and potential check, calls, referrals. Most urgent first.</p>
    </div>
    <a href="{{ route('crm.leads.create') }}" class="lx-btn lx-btn--deep">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
        Add lead
    </a>
</div>

<div class="lxl-stats">
    <div class="lx-card lxl-stat"><span class="lx-k">Open</span><span class="lxl-stat__v">{{ $stats['open'] }}</span><span class="lxl-stat__s">being worked</span></div>
    <div class="lx-card lxl-stat {{ $stats['overdue'] ? 'lxl-stat--alert' : '' }}"><span class="lx-k">Waiting over 2 days</span><span class="lxl-stat__v">{{ $stats['overdue'] }}</span><span class="lxl-stat__s">{{ $stats['new'] }} new in total</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">This month</span><span class="lxl-stat__v">{{ $stats['this_month'] }}</span><span class="lxl-stat__s">new enquiries</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Converted</span><span class="lxl-stat__v">{{ $stats['converted'] }}</span><span class="lxl-stat__s">{{ $stats['rate'] }}% of all leads</span></div>
</div>

<div class="lx-card" style="overflow:hidden">
    <nav class="lxl-tabs" aria-label="Lead status">
        @foreach ($tabs as $key => $label)
            <a href="{{ $q(['status' => $key === 'open' ? null : $key]) }}" class="lxl-tab {{ $status === $key ? 'is-on' : '' }}" @if ($status === $key) aria-current="page" @endif>
                {{ $label }} <em>{{ $tabCount($key) }}</em>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="lxl-tools" role="search">
        @if ($status !== 'open')<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="lx-search">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email, phone, company or LEA- id" aria-label="Search leads">
        </div>
        <select name="source" onchange="this.form.submit()" aria-label="Source">
            <option value="">All sources</option>
            @foreach ($sources as $k => $label)
                <option value="{{ $k }}" @selected(request('source') === $k)>{{ $label }}</option>
            @endforeach
        </select>
        @if (request('q') || request('source'))
            <a href="{{ $q(['q' => null, 'source' => null, 'status' => $status === 'open' ? null : $status]) }}" class="lx-link" style="font-weight:500">Clear</a>
        @endif
        <div class="lxl-tools__end">@include('crm.partials.per-page-selector', ['paginator' => $leads])</div>
    </form>

    <table class="lxl-table">
        <thead>
            <tr><th>Lead</th><th>Status</th><th>Next action</th><th>Interested in</th><th>Source</th><th>Priority</th><th>Received</th></tr>
        </thead>
        <tbody>
        @forelse ($leads as $lead)
            @php
                [$action, $tone] = \App\Http\Controllers\Crm\LeadsController::nextAction($lead);
                $svc = collect($lead->services_interested)->filter()->implode(', ');
            @endphp
            <tr onclick="location.href='{{ route('crm.leads.show', $lead) }}'">
                <td>
                    <div class="lxl-who">
                        <span class="lx-initials">{{ $initials($lead->name) }}</span>
                        <span style="min-width:0">
                            <b>{{ \Illuminate\Support\Str::limit($lead->name, 28) }}</b>
                            <small>{{ \Illuminate\Support\Str::limit($lead->company ?: ($lead->email ?: $lead->phone), 30) }}</small>
                        </span>
                    </div>
                </td>
                <td><span class="lx-pill lx-pill--{{ \Illuminate\Support\Str::slug($lead->status) }}">{{ $lead->status }}</span></td>
                <td><span class="lx-pill lx-pill--{{ $tone }}">{{ $action }}</span></td>
                <td><span class="lxl-svc" title="{{ $svc }}">{{ $svc ?: '—' }}</span></td>
                <td>{{ $sources[$lead->source] ?? ucfirst((string) $lead->source) }}</td>
                <td><span class="lx-prio lx-prio--{{ strtolower($lead->priority ?? 'normal') }}">{{ $lead->priority ?? 'Normal' }}</span></td>
                <td title="{{ $lead->created_at->tz('Africa/Johannesburg')->format('d M Y H:i') }}">{{ $lead->created_at->diffForHumans() }}<br><span class="lxl-id">{{ $lead->lead_id }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7">
                <div class="lxd-empty">
                    @if (request('q') || request('source') || $status !== 'open')
                        No leads match. <a href="{{ route('crm.leads.index') }}" class="lx-link">Show open leads</a>
                    @else
                        No open leads. Enquiries from the website arrive here; calls and referrals can be <a href="{{ route('crm.leads.create') }}" class="lx-link">added by hand</a>.
                    @endif
                </div>
            </td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($leads->hasPages())<div class="lxl-pager">{{ $leads->links() }}</div>@endif
</div>
</x-crm::layout>
