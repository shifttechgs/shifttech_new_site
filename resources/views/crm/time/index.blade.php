<x-crm::layout title="Time">
@php
    $fmt = fn ($m) => $m ? \App\Models\TimeEntry::fmt($m) : '';
    $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
    $today = now('Africa/Johannesburg')->toDateString();
    $qs = fn ($week) => array_filter(['week' => $week, 'user' => $isMe ? null : $user->id]);
    $projJson = $projects->mapWithKeys(fn ($p) => [$p->job_id => $p->tasks->map(fn ($t) => ['id' => $t->id, 'title' => $t->title])->values()]);
@endphp

<div class="lxl-head">
    <div>
        <h1>{{ $isMe ? 'My time' : $user->name . '’s time' }}</h1>
        <p>{{ $start->format('d M') }} – {{ $end->format('d M Y') }}. Start a timer, or log time against a project.</p>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
        @if ($users->count() > 1)
            <form method="GET" class="lxj-status">
                <input type="hidden" name="week" value="{{ $start->toDateString() }}">
                <label class="sr-only" for="who">Person</label>
                <select id="who" name="user" data-native onchange="this.form.submit()">
                    @foreach ($users as $u)<option value="{{ $u->id }}" @selected($u->id === $user->id)>{{ $u->id === auth()->id() ? 'Me' : $u->name }}</option>@endforeach
                </select>
            </form>
        @endif
        <a href="{{ route('crm.time.team') }}" class="lx-btn lx-btn--ghost">Team utilisation</a>
    </div>
</div>

<div class="lxl-stats">
    <div class="lx-card lxl-stat"><span class="lx-k">This week</span><span class="lxl-stat__v">{{ $fmt($total) ?: '0h' }}</span><span class="lxl-stat__s">of {{ rtrim(rtrim(number_format((float) ($user->capacity_hours ?? 40), 1), '0'), '.') }}h capacity</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Billable</span><span class="lxl-stat__v">{{ $fmt($billable) ?: '0h' }}</span><span class="lxl-stat__s">{{ $total ? round($billable / $total * 100) : 0 }}% of logged time</span></div>
    <div class="lx-card lxl-stat {{ $util > 90 ? 'lxl-stat--alert' : '' }}"><span class="lx-k">Utilisation</span><span class="lxl-stat__v">{{ $util }}%</span>
        <span class="lxl-stat__s">{{ $util > 90 ? 'over 90%: burnout risk' : ($util >= 70 ? 'in the 70–80% target' : 'target 70–80% billable') }}</span></div>
    <div class="lx-card lxl-stat"><span class="lx-k">Projects</span><span class="lxl-stat__v">{{ $rows->pluck('project.job_id')->unique()->count() }}</span><span class="lxl-stat__s">worked on this week</span></div>
</div>

@if ($isMe)
<div class="lx-card lxj-timerbar" x-data="{ job: '', tasks: @js($projJson) }">
    @if ($running)
        <div class="lxj-timerbar__on">
            <span class="lx-timer__dot"></span>
            <div><b>Timer running</b><small>{{ $running->task->title ?? 'No task' }}, {{ $running->project->job_title ?? '' }}, since {{ $running->running_since->tz('Africa/Johannesburg')->format('H:i') }}</small></div>
            <form method="POST" action="{{ route('crm.time.stop') }}">@csrf<button class="lx-btn lx-btn--deep">Stop and save</button></form>
        </div>
    @else
        <form method="POST" action="{{ route('crm.time.start') }}" class="lxj-timerbar__form">
            @csrf
            <select name="job_id" required x-model="job" data-native aria-label="Project">
                <option value="">Project…</option>
                @foreach ($projects as $p)<option value="{{ $p->job_id }}">{{ $p->job_title }}{{ $p->client ? ', ' . ($p->client->company ?: $p->client->full_name) : '' }}</option>@endforeach
            </select>
            <select name="task_id" data-native aria-label="Task" :disabled="!job">
                <option value="">No task</option>
                <template x-for="t in (tasks[job] || [])" :key="t.id"><option :value="t.id" x-text="t.title"></option></template>
            </select>
            <input name="note" maxlength="500" placeholder="What are you working on?" aria-label="Note">
            <button class="lx-btn lx-btn--deep" :disabled="!job"><span class="lxj-play-i"></span> Start timer</button>
        </form>
    @endif
</div>
@endif

<div class="lx-card" style="overflow:hidden;margin-top:1.25rem">
    <div class="lx-card__head">
        <h2 class="lx-card__title">Week</h2>
        <div class="lxj-weeknav">
            <a href="{{ route('crm.time.index', $qs($start->copy()->subWeek()->toDateString())) }}" class="lx-iconbtn" aria-label="Previous week">‹</a>
            @unless ($start->isSameDay(now('Africa/Johannesburg')->startOfWeek()))<a href="{{ route('crm.time.index', $qs(null)) }}" class="lx-link">This week</a>@endunless
            <a href="{{ route('crm.time.index', $qs($start->copy()->addWeek()->toDateString())) }}" class="lx-iconbtn" aria-label="Next week">›</a>
        </div>
    </div>
    <div class="lxj-sheet-wrap">
        <table class="lxj-sheet">
            <thead><tr><th>Project and task</th>
                @foreach ($days as $d)<th class="{{ $d->toDateString() === $today ? 'is-today' : '' }} {{ $d->isWeekend() ? 'is-wkd' : '' }}">{{ $d->format('D') }}<small>{{ $d->format('d') }}</small></th>@endforeach
                <th>Total</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td><a href="{{ $r['project'] ? route('crm.projects.show', [$r['project'], 'tab' => 'time']) : '#' }}" class="lxj-sheet__p">{{ $r['project']->job_title ?? 'Removed project' }}</a>
                        <small>{{ $r['task']->title ?? 'No task' }}{{ $r['billable'] ? '' : ', not billable' }}</small></td>
                    @foreach ($r['days'] as $i => $m)<td class="{{ $days[$i]->toDateString() === $today ? 'is-today' : '' }} {{ $days[$i]->isWeekend() ? 'is-wkd' : '' }}">{{ $fmt($m) }}</td>@endforeach
                    <td><b>{{ $fmt($r['total']) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="9" class="lxd-empty" style="text-align:left;padding:1.5rem 1.25rem">Nothing logged this week.</td></tr>
            @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot><tr><td>Total</td>@foreach ($dayTotals as $i => $m)<td class="{{ $days[$i]->toDateString() === $today ? 'is-today' : '' }} {{ $days[$i]->isWeekend() ? 'is-wkd' : '' }}">{{ $fmt($m) }}</td>@endforeach<td>{{ $fmt($total) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>

<div class="lxl-cols" style="margin-top:1.25rem">
    <div class="lx-card" style="min-width:0;overflow:hidden">
        <div class="lx-card__head"><h2 class="lx-card__title">Entries</h2></div>
        @if ($entries->isEmpty())
            <p class="lxd-empty lxl-body">No entries this week.</p>
        @else
            <div x-data="{ edit: null }">
            @foreach ($entries->sortByDesc(fn ($e) => $e->work_date->format('Ymd') . str_pad($e->id, 9, '0', STR_PAD_LEFT)) as $e)
                <div class="lxj-entry">
                    <div class="lxj-entry__row">
                        <span class="lxj-entry__d">{{ $e->work_date->format('D d') }}</span>
                        <span style="min-width:0"><b>{{ $e->project->job_title ?? 'None' }}</b><small>{{ $e->task->title ?? 'No task' }}{{ $e->note ? ', ' . $e->note : '' }}</small></span>
                        <span class="lxj-entry__t">{{ $e->running_since ? 'running' : \App\Models\TimeEntry::fmt($e->minutes) }}<small>{{ $e->invoice_id ? 'invoiced' : ($e->billable ? 'billable' : 'not billable') }}</small></span>
                        @if (! $e->invoice_id && ! $e->running_since)
                            <button type="button" class="lx-link lxj-entry__edit" @click="edit = edit === {{ $e->id }} ? null : {{ $e->id }}">Edit</button>
                        @else <span></span> @endif
                    </div>
                    @if (! $e->invoice_id && ! $e->running_since)
                        <form method="POST" action="{{ route('crm.time.update', $e) }}" class="lxl-form lxj-entry__form" x-show="edit === {{ $e->id }}" x-cloak>
                            @csrf @method('PATCH')
                            <input type="hidden" name="job_id" value="{{ $e->job_id }}">
                            <input type="hidden" name="task_id" value="{{ $e->task_id }}">
                            <div class="lxl-form__row lxl-form__row--3">
                                <label>Date<input type="date" name="work_date" value="{{ $e->work_date->toDateString() }}" required></label>
                                <label>Time<input name="duration" value="{{ intdiv($e->minutes, 60) }}:{{ str_pad($e->minutes % 60, 2, '0', STR_PAD_LEFT) }}" required></label>
                                <label class="lxj-check" style="align-self:end"><input type="checkbox" name="billable" value="1" @checked($e->billable)> Billable</label>
                            </div>
                            <label>Note<input name="note" value="{{ $e->note }}" maxlength="500"></label>
                            <div style="display:flex;gap:.5rem">
                                <button class="lx-btn lx-btn--deep lx-btn--sm">Save</button>
                                <button type="button" class="lx-btn lx-btn--danger lx-btn--sm" style="margin-left:auto" @click="if (confirm('Delete this entry?')) $refs.del{{ $e->id }}.requestSubmit()">Delete</button>
                            </div>
                        </form>
                        <form x-ref="del{{ $e->id }}" method="POST" action="{{ route('crm.time.destroy', $e) }}" style="display:none">@csrf @method('DELETE')</form>
                    @endif
                </div>
            @endforeach
            </div>
        @endif
    </div>

    @if ($isMe)
    <div class="lx-card" x-data="{ job: '', tasks: @js($projJson) }">
        <div class="lx-card__head"><h2 class="lx-card__title">Log time</h2></div>
        <form method="POST" action="{{ route('crm.time.store') }}" class="lxl-body lxl-form">
            @csrf
            <label>Project
                <select name="job_id" required x-model="job" data-native>
                    <option value="">Choose a project</option>
                    @foreach ($projects as $p)<option value="{{ $p->job_id }}" @selected(old('job_id') === $p->job_id)>{{ $p->job_title }}</option>@endforeach
                </select>
            </label>
            <label>Task
                <select name="task_id" data-native :disabled="!job">
                    <option value="">No task</option>
                    <template x-for="t in (tasks[job] || [])" :key="t.id"><option :value="t.id" x-text="t.title"></option></template>
                </select>
            </label>
            <div class="lxl-form__row">
                <label>Date<input type="date" name="work_date" value="{{ old('work_date', $today) }}" required></label>
                <label>Time<input name="duration" value="{{ old('duration') }}" required placeholder="1:30 or 1.5" inputmode="decimal"></label>
            </div>
            <label>Note <span style="font-weight:400;color:var(--lx-ink-3)">(optional)</span><input name="note" value="{{ old('note') }}" maxlength="500" placeholder="What you worked on"></label>
            <label class="lxj-check"><input type="checkbox" name="billable" value="1" checked> Billable</label>
            @if ($errors->any())<p class="lxl-err">{{ $errors->first() }}</p>@endif
            <div><button class="lx-btn lx-btn--deep">Log time</button></div>
        </form>
    </div>
    @endif
</div>
</x-crm::layout>
