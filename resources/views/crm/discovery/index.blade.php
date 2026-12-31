<x-crm::layout title="Discovery">
@php
    $D = \App\Models\Discovery::class; $tz = 'Africa/Johannesburg';
    $tabs = ['active' => 'Active', 'review' => 'To review', 'pending' => 'Waiting for client', 'Reviewed' => 'Reviewed', 'Expired' => 'Expired', 'Revoked' => 'Revoked', 'all' => 'All'];
    $q = fn (array $x) => route('crm.discovery.index', array_filter(array_merge(request()->only('q', 'channel', 'per_page', 'status'), $x), fn ($v) => filled($v)));
    $areas = config('discovery-questions.' . config('discovery.questionnaire') . '.screens.areas.fields.areas.options');
    $max = max(1, $funnel['steps'][0]['n'], ...array_column($funnel['steps'], 'n'));
@endphp
<div class="lxl-head">
    <div><h1>Discovery</h1><p>What clients told us before the first call, and what to do about it.</p></div>
    <a href="{{ route('crm.discovery.create') }}" class="lx-btn lx-btn--deep">New invitation</a>
</div>

<div class="lxl-stats">
    <div class="lx-card lxl-stat {{ $stats['review'] ? 'lxl-stat--alert' : '' }}"><span class="lx-k">To review</span><span class="lxl-stat__v">{{ $stats['review'] }}</span><span class="lxl-stat__s">{{ $stats['qualified'] }} qualified so far</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Invitations</span><span class="lxl-stat__v">{{ $stats['invited'] }}</span><span class="lxl-stat__s">{{ $stats['pending'] }} waiting for the client</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Completed</span><span class="lxl-stat__v">{{ $stats['completed'] }}</span><span class="lxl-stat__s">{{ $stats['rate'] }}% of invitations</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Usual time taken</span><span class="lxl-stat__v">{{ $stats['minutes'] === null ? 'None' : $stats['minutes'] . ' min' }}</span><span class="lxl-stat__s">start to submit, middle value</span></div>
</div>

<div class="lx-card" style="overflow:hidden">
    <nav class="lxl-tabs" aria-label="Discovery status">
        @foreach ($tabs as $k => $l)<a href="{{ $q(['status' => $k === 'active' ? null : $k]) }}" class="lxl-tab {{ $view === $k ? 'is-on' : '' }}" @if ($view === $k) aria-current="page" @endif>{{ $l }}</a>@endforeach
    </nav>
    <form method="GET" class="lxl-tools" role="search">
        @if ($view !== 'active')<input type="hidden" name="status" value="{{ $view }}">@endif
        <div class="lx-search"><input type="search" name="q" value="{{ request('q') }}" placeholder="Name, company, email or DSC- reference" aria-label="Search discoveries"></div>
        <select name="channel" onchange="this.form.submit()" aria-label="Channel"><option value="">All channels</option>@foreach ($D::CHANNELS as $k => $l)<option value="{{ $k }}" @selected(request('channel') === $k)>{{ $l }}</option>@endforeach</select>
        <div class="lxl-tools__end">@include('crm.partials.per-page-selector', ['paginator' => $list])</div>
    </form>
    <div style="overflow-x:auto">
    <table class="lxl-table dsc-table">
        <thead><tr><th>Client</th><th>Main challenge</th><th>Status</th><th>Dates</th><th>Suggested offer</th><th>Assigned</th><th>Next action</th></tr></thead>
        <tbody>
        @forelse ($list as $d)
            @php [$na, $nt] = $d->nextAction(); $offer = config('discovery-offers.offers.' . ($d->approved_offer ?: $d->offer) . '.name'); @endphp
            <tr onclick="location.href='{{ route('crm.discovery.show', $d) }}'">
                <td><a href="{{ route('crm.discovery.show', $d) }}" style="color:var(--lx-ink);text-decoration:none"><b>{{ \Illuminate\Support\Str::limit($d->name, 28) }}</b></a><br><small>{{ \Illuminate\Support\Str::limit($d->company ?: $D::CHANNELS[$d->channel], 30) }}</small><br><span class="lxl-id">{{ $d->reference }}</span></td>
                <td>{{ $areas[$d->primary_area] ?? 'None' }}</td>
                <td>{{ $D::STATUSES[$d->status] }}<br><small>{{ $d->progress }}% done</small></td>
                <td style="white-space:nowrap"><small>Invited {{ $d->invited_at?->tz($tz)->format('d M') ?? 'None' }}<br>Active {{ $d->last_activity_at?->diffForHumans() ?? 'None' }}<br>Done {{ $d->completed_at?->tz($tz)->format('d M') ?? 'None' }}</small></td>
                <td>{{ $offer ?? 'None' }}@if ($d->approved_offer)<br><small>Approved</small>@endif</td>
                <td>{{ $d->assignee?->name ?? 'None' }}</td>
                <td><span class="lx-pill lx-pill--{{ $nt }}">{{ $na }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="lxd-empty">Nothing here. <a class="lx-link" href="{{ route('crm.discovery.create') }}">Invite a client</a></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if ($list->hasPages())<div class="lxl-pager">{{ $list->links() }}</div>@endif
</div>

<div class="lxl-cols" style="margin-top:1.25rem">
    <section class="lx-card">
        <div class="lx-card__head"><h2 class="lx-card__title">From invitation to client</h2></div>
        <div class="lxl-body"><dl class="dsc-funnel">
            @foreach ($funnel['steps'] as $s)<div><dt>{{ $s['label'] }}</dt><dd><i style="width:{{ $s['n'] / $max * 100 }}%"></i><b>{{ $s['n'] }}</b></dd></div>@endforeach
        </dl></div>
    </section>
    <aside style="display:grid;gap:1.25rem">
        <section class="lx-card"><div class="lx-card__head"><h2 class="lx-card__title">Where people stop</h2></div><div class="lxl-body" style="padding-top:.6rem">
            @forelse ($funnel['stopped'] as $t => $n)<dl class="lxl-dl"><div><dt>{{ $t }}</dt><dd>{{ $n }}</dd></div></dl>@empty<p class="dsc-none">Nobody has stopped part-way.</p>@endforelse
        </div></section>
        <section class="lx-card"><div class="lx-card__head"><h2 class="lx-card__title">Accepted quotes</h2></div><div class="lxl-body" style="padding-top:.6rem">
            @forelse (array_merge(...array_values(array_map(fn ($g) => $g, $funnel['won']))) as $l => $sum)<dl class="lxl-dl"><div><dt>{{ $l }}</dt><dd>R {{ number_format($sum, 0, '.', ' ') }}</dd></div></dl>@empty<p class="dsc-none">None yet from discovery clients.</p>@endforelse
        </div></section>
    </aside>
</div>
</x-crm::layout>
