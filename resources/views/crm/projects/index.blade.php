<x-crm::layout title="Projects">
@php
    $money = fn ($v) => 'R ' . number_format((float) $v, 0, '.', ' ');
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $q = fn (array $extra) => route('crm.projects.index', array_filter(array_merge(request()->only('q', 'type'), $extra), fn ($v) => $v !== null && $v !== ''));
@endphp

<div class="lxl-head">
    <div>
        <h1>Projects</h1>
        <p>Every build, discovery and retainer: where it stands, what’s due, and what’s at risk.</p>
    </div>
    <a href="{{ route('crm.projects.create') }}" class="lx-btn lx-btn--deep">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
        New project
    </a>
</div>

<div class="lxl-stats">
    <div class="lx-card lxl-stat"><span class="lx-k">Live projects</span><span class="lxl-stat__v">{{ $stats['open'] }}</span><span class="lxl-stat__s">planned, starting, in build or UAT</span></div>
    <div class="lx-card lxl-stat {{ $stats['at_risk'] ? 'lxl-stat--alert' : '' }}"><span class="lx-k">At risk or off track</span><span class="lxl-stat__v">{{ $stats['at_risk'] }}</span><span class="lxl-stat__s">late milestones, overdue tasks, money not invoiced</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Live budget</span><span class="lxl-stat__v">{{ $money($stats['value']) }}</span><span class="lxl-stat__s">across live projects</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Milestones due</span><span class="lxl-stat__v">{{ $stats['due_30'] }}</span><span class="lxl-stat__s">in the next 30 days</span></div>
</div>

<div class="lx-card" style="overflow:hidden">
    <nav class="lxl-tabs" aria-label="Projects">
        @foreach (['open' => 'Live', 'done' => 'Launched and closed', 'all' => 'All'] as $k => $label)
            <a href="{{ $q(['view' => $k === 'open' ? null : $k]) }}" class="lxl-tab {{ $view === $k ? 'is-on' : '' }}" @if ($view === $k) aria-current="page" @endif>{{ $label }} <em>{{ $counts[$k] }}</em></a>
        @endforeach
    </nav>
    <form method="GET" class="lxl-tools" role="search">
        @if ($view !== 'open')<input type="hidden" name="view" value="{{ $view }}">@endif
        <div class="lx-search">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Project, client or PRJ- id" aria-label="Search projects">
        </div>
        <select name="type" onchange="this.form.submit()" aria-label="Type">
            <option value="">All types</option>
            @foreach (\App\Models\Job::TYPES as $t)<option @selected(request('type') === $t)>{{ $t }}</option>@endforeach
        </select>
        @if (request('q') || request('type'))<a href="{{ $q(['q' => null, 'type' => null, 'view' => $view === 'open' ? null : $view]) }}" class="lx-link" style="font-weight:500">Clear</a>@endif
    </form>

    @if ($projects->isEmpty())
        <div class="lxd-empty" style="padding:3rem 1.5rem">
            @if (request('q') || request('type') || $view !== 'open')
                No projects match. <a href="{{ route('crm.projects.index') }}" class="lx-link">Show live projects</a>
            @else
                No live projects yet. Start one from an accepted quote, or <a href="{{ route('crm.projects.create') }}" class="lx-link">create a project</a>.
            @endif
        </div>
    @else
        <table class="lxl-table lxj-table">
            <thead><tr><th>Project</th><th>Status</th><th>Health</th><th>Progress</th><th>Next milestone</th><th>Budget</th><th>Team</th></tr></thead>
            <tbody>
            @foreach ($projects as $p)
                @php
                    $h = $p->health(); $prog = $p->progress();
                    $next = $p->milestones->first(fn ($m) => ! $m->isDelivered());
                @endphp
                <tr onclick="location.href='{{ route('crm.projects.show', $p) }}'">
                    <td>
                        <div class="lxl-who" style="gap:.75rem">
                            <span class="lxj-type lxj-type--{{ strtolower($p->project_type ?? 'build') }}" title="{{ $p->project_type }}">{{ mb_substr($p->project_type ?? 'B', 0, 1) }}</span>
                            <span style="min-width:0">
                                <b>{{ \Illuminate\Support\Str::limit($p->job_title, 40) }}</b>
                                <small>{{ $p->client->full_name ?? 'None' }}{{ $p->client?->company ? ', ' . $p->client->company : '' }}, <span class="lxl-id">{{ $p->job_id }}</span></small>
                            </span>
                        </div>
                    </td>
                    <td>@include('crm.partials.job-badge', ['status' => $p->job_status])</td>
                    <td><span class="lxj-health lxj-health--{{ $h['tone'] }}" title="{{ implode(', ', $h['reasons']) }}"><i></i>{{ $h['label'] }}</span>
                        @if ($h['reasons'])<small class="lxj-why">{{ \Illuminate\Support\Str::limit($h['reasons'][0], 38) }}</small>@endif</td>
                    <td style="min-width:120px"><div class="lxj-bar"><i style="width: {{ $prog }}%"></i></div><small class="lxj-why">{{ $prog }}%, {{ $p->tasks->where('status', 'Done')->count() }}/{{ $p->tasks->count() }} tasks</small></td>
                    <td>
                        @if ($next)
                            <b class="lxj-strong">{{ \Illuminate\Support\Str::limit($next->title, 24) }}</b>
                            <small class="lxj-why {{ $next->due_date && $next->due_date->isPast() ? 'is-late' : '' }}">{{ $next->due_date ? $next->due_date->format('d M') : 'No date' }}</small>
                        @elseif ($p->target_date)
                            <b class="lxj-strong">Launch</b><small class="lxj-why">{{ $p->target_date->format('d M Y') }}</small>
                        @else
                            <span class="lxj-why">Add milestones</span>
                        @endif
                    </td>
                    <td>{{ $p->budget_amount ? $money($p->budget_amount) : 'None' }}<small class="lxj-why">{{ \App\Models\Job::PRICING[$p->pricing_model] ?? '' }}</small></td>
                    <td>
                        <div class="lxj-faces">
                            @foreach ($p->members->take(4) as $mbr)<span class="lx-initials" title="{{ $mbr->user->name ?? '' }}{{ $mbr->role ? ', ' . $mbr->role : '' }}">{{ $initials($mbr->user->name ?? '?') }}</span>@endforeach
                            @if ($p->members->count() > 4)<span class="lx-initials">+{{ $p->members->count() - 4 }}</span>@endif
                            @if ($p->members->isEmpty())<span class="lxj-why">None</span>@endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
</x-crm::layout>
