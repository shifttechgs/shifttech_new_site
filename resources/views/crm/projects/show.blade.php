<x-crm::layout :title="$p->job_title">
@php
    $money = fn ($v) => 'R ' . number_format((float) $v, 0, '.', ' ');
    $fmtH = fn ($h) => $h > 0 ? \App\Models\TimeEntry::fmt($h * 60) : '0h';
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($x) => mb_strtoupper(mb_substr($x, 0, 1)))->implode('');
    $today = now('Africa/Johannesburg')->startOfDay();
    $msTotal = (float) $p->milestones->sum('amount');
    $invoiced = (float) $p->invoices->whereNotIn('status', ['Cancelled'])->sum('total_amount');
    $paid = (float) $p->invoices->where('status', 'Paid')->sum('total_amount');
    $byStatus = $p->tasks->groupBy('status');
    $openTasks = $p->tasks->where('status', '!=', 'Done');
    $taskJson = $p->tasks->mapWithKeys(fn ($t) => [$t->id => [
        'title' => $t->title, 'description' => $t->description, 'status' => $t->status, 'priority' => $t->priority,
        'milestone_id' => $t->milestone_id, 'assignee_id' => $t->assignee_id, 'estimate_hours' => $t->estimate_hours,
        'due_date' => optional($t->due_date)->format('Y-m-d'),
        'update' => route('crm.projects.tasks.update', [$p, $t]), 'destroy' => route('crm.projects.tasks.destroy', [$p, $t]),
    ]]);
@endphp

<x-slot:heading><span class="lx-hello"><small><a href="{{ route('crm.projects.index') }}">Back to projects</a></small><b>Project</b></span></x-slot:heading>

<div class="lxl-hero">
    <span class="lxj-type lxj-type--lg lxj-type--{{ strtolower($p->project_type ?? 'build') }}">{{ mb_substr($p->project_type ?? 'B', 0, 1) }}</span>
    <div style="min-width:0">
        <h1>{{ $p->job_title }}</h1>
        <div class="lxl-hero__meta">
            @if ($p->client)<a href="{{ route('crm.clients.show', $p->client) }}" class="lx-link">{{ $p->client->full_name }}{{ $p->client->company ? ', ' . $p->client->company : '' }}</a>@endif
            <span class="lxl-id">{{ $p->job_id }}</span>
            <span>{{ $p->project_type }}, {{ \App\Models\Job::PRICING[$p->pricing_model] ?? $p->pricing_model }}</span>
            <span class="lxj-health lxj-health--{{ $health['tone'] }}"><i></i>{{ $health['label'] }}</span>
        </div>
    </div>
    <div class="lxl-hero__acts">
        <form method="POST" action="{{ route('crm.projects.status', $p) }}" class="lxj-status">
            @csrf
            <label class="sr-only" for="prj-status">Status</label>
            <select id="prj-status" name="status" data-native onchange="this.form.submit()">
                @foreach (\App\Models\Job::STATUSES as $k => $label)<option value="{{ $k }}" @selected($p->job_status === $k)>{{ $label }}</option>@endforeach
            </select>
        </form>
        <a href="{{ route('crm.projects.edit', $p) }}" class="lx-btn lx-btn--ghost">Edit</a>
    </div>
</div>

{{-- lifecycle --}}
@php
    $flow = ['New', 'Scheduled', 'InProgress', 'UAT', 'Completed'];
    $at = array_search($p->job_status, $flow, true);
@endphp
<div class="lxl-funnel lxj-flow" aria-label="Project stage">
    @foreach ($flow as $k => $s)
        <div class="lxl-funnel__step {{ $at !== false && $k < $at ? 'is-done' : '' }} {{ $k === $at ? 'is-now' : '' }}"><i></i>{{ \App\Models\Job::STATUSES[$s] }}</div>
    @endforeach
</div>
@if (in_array($p->job_status, ['OnHold', 'Cancelled'], true))
    <p class="lxj-banner">This project is <b>{{ strtolower($p->status_label) }}</b>. Change the status above to pick it up again.</p>
@endif

<div x-data="{ tab: @js($tab) }" x-init="$watch('tab', t => history.replaceState(null, '', '?tab=' + t))">
    <nav class="lxj-tabs" role="tablist" aria-label="Project sections">
        @foreach (['overview' => 'Overview', 'board' => 'Tasks', 'milestones' => 'Milestones', 'time' => 'Time', 'team' => 'Team'] as $k => $label)
            <a href="?tab={{ $k }}" role="tab" class="lxj-tab" :class="tab === '{{ $k }}' && 'is-on'" :aria-selected="tab === '{{ $k }}'" @click.prevent="tab = '{{ $k }}'">
                {{ $label }}
                @if ($k === 'board')<em>{{ $openTasks->count() }}</em>@endif
                @if ($k === 'milestones')<em>{{ $p->milestones->count() }}</em>@endif
                @if ($k === 'time')<em>{{ $fmtH($budget['hours']) }}</em>@endif
                @if ($k === 'team')<em>{{ $p->members->count() }}</em>@endif
            </a>
        @endforeach
    </nav>

    {{-- ── Overview ─────────────────────────────────────────── --}}
    <section x-show="tab === 'overview'" @if ($tab !== 'overview') x-cloak @endif class="lxl-cols">
        <div style="display:grid;gap:1.25rem;min-width:0">
            <div class="lxj-kpis">
                <div class="lx-card lxl-stat"><span class="lx-k">Progress</span><span class="lxl-stat__v">{{ $progress }}%</span>
                    <div class="lxj-bar" style="margin-top:.5rem"><i style="width: {{ $progress }}%"></i></div>
                    <span class="lxl-stat__s">{{ $p->tasks->where('status', 'Done')->count() }} of {{ $p->tasks->count() }} tasks done</span></div>
                <div class="lx-card lxl-stat"><span class="lx-k">Budget</span><span class="lxl-stat__v">{{ $p->budget_amount ? $money($p->budget_amount) : 'None' }}</span>
                    @if ($budget['burn'] !== null)<div class="lxj-bar lxj-bar--burn {{ $budget['burn'] > 100 ? 'is-over' : ($budget['burn'] - $progress > 20 ? 'is-warn' : '') }}" style="margin-top:.5rem"><i style="width: {{ min(100, $budget['burn']) }}%"></i></div>@endif
                    <span class="lxl-stat__s">{{ $budget['budget_hours'] ? $fmtH($budget['hours']) . ' of ' . $fmtH($budget['budget_hours']) . ' used (' . $budget['burn'] . '%)' : ($budget['hours'] ? $fmtH($budget['hours']) . ' logged, no hours budget' : 'No hours budget') }}</span></div>
                <div class="lx-card lxl-stat"><span class="lx-k">Invoiced</span><span class="lxl-stat__v">{{ $money($invoiced) }}</span>
                    <span class="lxl-stat__s">{{ $money($paid) }} paid{{ $p->budget_amount ? ', ' . round($invoiced / max(1, (float) $p->budget_amount) * 100) . '% of budget' : '' }}</span></div>
                <div class="lx-card lxl-stat {{ $p->target_date && $p->target_date->lt($today) && $p->isOpen() ? 'lxl-stat--alert' : '' }}"><span class="lx-k">Target launch</span>
                    <span class="lxl-stat__v">{{ $p->target_date ? $p->target_date->format('d M') : 'None' }}</span>
                    <span class="lxl-stat__s">
                        @if (! $p->target_date) Set a date on Edit
                        @elseif ($p->launched_at) Launched {{ $p->launched_at->tz('Africa/Johannesburg')->format('d M Y') }}
                        @elseif ($p->target_date->lt($today)) {{ (int) $p->target_date->diffInDays($today) }} days past
                        @else in {{ (int) $today->diffInDays($p->target_date) }} days @endif
                    </span></div>
            </div>

            @if ($health['reasons'])
                <div class="lx-card lxj-risks lxj-risks--{{ $health['tone'] }}">
                    <div class="lx-card__head"><h2 class="lx-card__title">Why it’s {{ strtolower($health['label']) }}</h2></div>
                    <ul class="lxl-body">@foreach ($health['reasons'] as $r)<li>{{ $r }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="lx-card">
                <div class="lx-card__head"><h2 class="lx-card__title">Brief</h2><a href="{{ route('crm.projects.edit', $p) }}" class="lx-link">Edit</a></div>
                <div class="lxl-body">
                    @if ($p->instructions)<p class="lxl-msg" style="white-space:pre-line">{{ $p->instructions }}</p>
                    @else<p class="lxd-empty" style="padding:0">No brief yet. Write the goal and what “done” means, so the whole team builds the same thing.</p>@endif
                </div>
            </div>

            <div class="lx-card">
                <div class="lx-card__head"><h2 class="lx-card__title">Next milestones</h2><a href="?tab=milestones" class="lx-link" @click.prevent="tab = 'milestones'">All milestones</a></div>
                <div class="lxl-body">
                    @forelse ($p->milestones->reject(fn ($m) => $m->isDelivered())->take(3) as $m)
                        <div class="lxj-mini">
                            <span class="lxj-ms-dot lxj-ms-dot--{{ $m->status }}"></span>
                            <b>{{ $m->title }}</b>
                            <small class="{{ $m->due_date && $m->due_date->lt($today) ? 'is-late' : '' }}">{{ $m->due_date ? $m->due_date->format('d M') : 'No date' }}</small>
                            <span>{{ $m->amount > 0 ? $money($m->amount) : '' }}</span>
                        </div>
                    @empty
                        <p class="lxd-empty" style="padding:0">{{ $p->milestones->isEmpty() ? 'No milestones yet. Break the project into deliverables the client signs off, each with a date and what it bills.' : 'Every milestone is delivered.' }}</p>
                    @endforelse
                </div>
            </div>

            @if ($p->items->isNotEmpty())
                <div class="lx-card">
                    <div class="lx-card__head"><h2 class="lx-card__title">Scope from the quote</h2>
                        @if ($p->invoices->isEmpty() && $p->milestones->isEmpty())
                            <form method="POST" action="{{ route('crm.projects.create-invoice', $p) }}">@csrf<button class="lx-btn lx-btn--ghost lx-btn--sm">Invoice the whole scope</button></form>
                        @endif
                    </div>
                    <table class="lxl-table"><thead><tr><th>Item</th><th style="text-align:right">Qty</th><th style="text-align:right">Amount</th></tr></thead><tbody>
                        @foreach ($p->items as $it)<tr><td>{{ $it->description }}</td><td style="text-align:right">{{ rtrim(rtrim(number_format((float) $it->quantity, 2), '0'), '.') }}</td><td style="text-align:right">{{ $money($it->line_total) }}</td></tr>@endforeach
                    </tbody></table>
                </div>
            @endif
        </div>

        <aside style="display:grid;gap:1.25rem;min-width:0">
            <div class="lx-card">
                <div class="lx-card__head"><h2 class="lx-card__title">Details</h2></div>
                <dl class="lxl-body lxl-dl">
                    <div><dt>Lead</dt><dd>{{ $p->lead->name ?? 'None' }}</dd></div>
                    <div><dt>Start</dt><dd>{{ $p->start_date ? $p->start_date->format('d M Y') : 'None' }}</dd></div>
                    <div><dt>Target launch</dt><dd>{{ $p->target_date ? $p->target_date->format('d M Y') : 'None' }}</dd></div>
                    <div><dt>Milestones value</dt><dd>{{ $money($msTotal) }}</dd></div>
                    @if ($p->quote)<div><dt>Quote</dt><dd><a href="{{ route('crm.quotes.show', $p->quote) }}">{{ $p->quote->quote_id }}</a></dd></div>@endif
                    @foreach (['repo_url' => 'Repository', 'staging_url' => 'Staging', 'live_url' => 'Live'] as $f => $label)
                        @if ($p->$f)<div><dt>{{ $label }}</dt><dd><a href="{{ $p->$f }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit(preg_replace('#^https?://#', '', $p->$f), 28) }} ↗</a></dd></div>@endif
                    @endforeach
                </dl>
            </div>

            <div class="lx-card">
                <div class="lx-card__head"><h2 class="lx-card__title">Invoices</h2></div>
                <div class="lxl-body" style="padding-top:.5rem">
                    @forelse ($p->invoices->sortByDesc('invoice_date') as $inv)
                        <a href="{{ route('crm.invoices.show', $inv) }}" class="lxj-mini lxj-mini--link">
                            <b class="lxl-id">{{ $inv->invoice_id }}</b>
                            <small>{{ $inv->status }}</small>
                            <span>{{ $money($inv->total_amount) }}</span>
                        </a>
                    @empty
                        <p class="lxd-empty" style="padding:0">No invoices yet. Invoice each milestone as it’s delivered.</p>
                    @endforelse
                </div>
            </div>

            <div class="lx-card">
                <div class="lx-card__head"><h2 class="lx-card__title">History</h2></div>
                <div class="lxl-body" style="padding-top:.5rem">
                    @forelse ($history as $h)
                        <div class="lxj-hist"><span>{{ str_replace([' → ', ' — '], [' to ', '. '], $h->description) }}</span><small>{{ $h->created_at->diffForHumans() }}{{ $h->user ? ', ' . $h->user->name : '' }}</small></div>
                    @empty
                        <p class="lxd-empty" style="padding:0">Nothing yet.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </section>

    {{-- ── Task board ───────────────────────────────────────── --}}
    <section x-show="tab === 'board'" @if ($tab !== 'board') x-cloak @endif
             x-data="taskBoard(@js($taskJson), @js(url('luminii/projects/' . $p->job_id . '/tasks/__ID__/move')))">
        <details class="lx-card lxj-add" @if ($p->tasks->isEmpty()) open @endif>
            <summary><span class="lx-btn lx-btn--deep lx-btn--sm">+ Add task</span> <span class="lxj-why">Small pieces of work, each one person can finish in a day or two.</span></summary>
            <form method="POST" action="{{ route('crm.projects.tasks.store', $p) }}" class="lxl-body lxl-form">
                @csrf
                @include('crm.projects.partials.task-fields', ['t' => null])
                <div><button class="lx-btn lx-btn--deep">Add task</button></div>
            </form>
        </details>

        <div class="lxj-board" id="lxj-board">
            @foreach (\App\Models\ProjectTask::STATUSES as $st => $label)
                @php $col = $byStatus->get($st, collect()); @endphp
                <div class="lxj-col" data-status="{{ $st }}">
                    <div class="lxj-col__head"><b>{{ $label }}</b><em data-count>{{ $col->count() }}</em></div>
                    <div class="lxj-col__body" data-drop>
                        @foreach ($col as $t)
                            <article class="lxj-task lxj-task--{{ strtolower($t->priority) }} {{ $t->isOverdue() ? 'is-late' : '' }}" draggable="true" data-id="{{ $t->id }}" tabindex="0"
                                     @click="edit({{ $t->id }})" @keydown.enter="edit({{ $t->id }})">
                                <b>{{ $t->title }}</b>
                                <div class="lxj-task__meta">
                                    @if ($t->milestone)<span class="lxj-tag">{{ \Illuminate\Support\Str::limit($t->milestone->title, 18) }}</span>@endif
                                    @if ($t->priority !== 'Normal')<span class="lxj-tag lxj-tag--{{ strtolower($t->priority) }}">{{ $t->priority }}</span>@endif
                                    @if ($t->due_date)<span class="lxj-tag {{ $t->isOverdue() ? 'lxj-tag--late' : '' }}">{{ $t->due_date->format('d M') }}</span>@endif
                                    @if ($t->estimate_hours)<span class="lxj-tag">{{ rtrim(rtrim(number_format((float) $t->estimate_hours, 1), '0'), '.') }}h</span>@endif
                                    @if ($t->assignee)<span class="lx-initials lxj-task__who" title="{{ $t->assignee->name }}">{{ $initials($t->assignee->name) }}</span>@endif
                                    @if ($t->status !== 'Done')
                                        @if ($running && $running->task_id === $t->id)
                                            <form method="POST" action="{{ route('crm.time.stop') }}" @click.stop class="lxj-play-f">@csrf<button class="lxj-play is-on" title="Stop the timer" aria-label="Stop the timer on {{ $t->title }}"><i></i></button></form>
                                        @else
                                            <form method="POST" action="{{ route('crm.time.start') }}" @click.stop class="lxj-play-f">@csrf<input type="hidden" name="job_id" value="{{ $p->job_id }}"><input type="hidden" name="task_id" value="{{ $t->id }}"><button class="lxj-play" title="Start a timer on this task" aria-label="Start a timer on {{ $t->title }}"><i></i></button></form>
                                        @endif
                                    @endif
                                </div>
                                <label class="sr-only" for="mv-{{ $t->id }}">Move</label>
                                <select id="mv-{{ $t->id }}" class="lxj-task__move" data-native data-move-select @click.stop @change="move({{ $t->id }}, $event.target.value)">
                                    @foreach (\App\Models\ProjectTask::STATUSES as $k2 => $l2)<option value="{{ $k2 }}" @selected($k2 === $t->status)>{{ $l2 }}</option>@endforeach
                                </select>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        {{-- edit task --}}
        <div class="lxj-modal" x-show="open" x-cloak x-transition.opacity @keydown.escape.window="open = false" @click.self="open = false" role="dialog" aria-modal="true" aria-label="Edit task">
            <form method="POST" :action="cur.update" class="lx-card lxl-body lxl-form lxj-modal__card">
                @csrf @method('PATCH')
                <div style="display:flex;justify-content:space-between;align-items:center"><h2 class="lx-card__title">Edit task</h2><button type="button" class="lxj-x" @click="open = false" aria-label="Close">×</button></div>
                @include('crm.projects.partials.task-fields', ['t' => 'alpine'])
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <button class="lx-btn lx-btn--deep">Save</button>
                    <button type="button" class="lx-btn lx-btn--ghost" @click="open = false">Cancel</button>
                    <button type="button" class="lx-btn lx-btn--danger" style="margin-left:auto" @click="if (confirm('Delete this task?')) { $refs.del.action = cur.destroy; $refs.del.requestSubmit() }">Delete</button>
                </div>
            </form>
            <form x-ref="del" method="POST" style="display:none">@csrf @method('DELETE')</form>
        </div>
        <div class="lxp-toast" id="lxj-toast" role="status" aria-live="polite" hidden></div>
    </section>

    {{-- ── Milestones ───────────────────────────────────────── --}}
    <section x-show="tab === 'milestones'" @if ($tab !== 'milestones') x-cloak @endif>
        <div class="lxj-kpis" style="margin-bottom:1.25rem">
            <div class="lx-card lxl-stat"><span class="lx-k">Milestones</span><span class="lxl-stat__v">{{ $p->milestones->filter->isDelivered()->count() }} / {{ $p->milestones->count() }}</span><span class="lxl-stat__s">delivered</span></div>
            <div class="lx-card lxl-stat"><span class="lx-k">Total value</span><span class="lxl-stat__v">{{ $money($msTotal) }}</span><span class="lxl-stat__s">{{ $p->budget_amount ? ($msTotal == (float) $p->budget_amount ? 'matches the budget' : 'budget ' . $money($p->budget_amount)) : 'no budget set' }}</span></div>
            <div class="lx-card lxl-stat"><span class="lx-k">Invoiced</span><span class="lxl-stat__v">{{ $money($p->milestones->whereNotNull('invoice_id')->sum('amount')) }}</span><span class="lxl-stat__s">from milestones</span></div>
            @php $ready = $p->milestones->filter(fn ($m) => $m->isDelivered() && $m->amount > 0 && ! $m->invoice_id)->sum('amount'); @endphp
            <div class="lx-card lxl-stat {{ $ready > 0 ? 'lxl-stat--alert' : '' }}"><span class="lx-k">Ready to invoice</span><span class="lxl-stat__v">{{ $money($ready) }}</span><span class="lxl-stat__s">delivered, not invoiced</span></div>
        </div>

        <div class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">Milestones</h2></div>
            <div class="lxl-body" style="padding-top:.75rem;display:grid;gap:.6rem">
                @forelse ($p->milestones as $m)
                    @php $late = $m->due_date && $m->due_date->lt($today) && ! $m->isDelivered(); @endphp
                    <details class="lxj-ms {{ $late ? 'is-late' : '' }}">
                        <summary>
                            <span class="lxj-ms-dot lxj-ms-dot--{{ $m->status }}"></span>
                            <span class="lxj-ms__t"><b>{{ $m->title }}</b>
                                <small>{{ $m->status_label }}{{ $m->signed_off_by ? ' by ' . $m->signed_off_by . ' on ' . $m->signed_off_at->tz('Africa/Johannesburg')->format('d M') : '' }}
                                   , {{ $m->tasks()->where('status', 'Done')->count() }}/{{ $m->tasks()->count() }} tasks</small></span>
                            <span class="lxj-ms__d {{ $late ? 'is-late' : '' }}">{{ $m->due_date ? $m->due_date->format('d M Y') : 'No date' }}</span>
                            <span class="lxj-ms__a">{{ $m->amount > 0 ? $money($m->amount) : 'None' }}</span>
                            <span class="lxj-ms__inv">
                                @if ($m->invoice)
                                    <a href="{{ route('crm.invoices.show', $m->invoice) }}" class="lx-pill lx-pill--{{ $m->invoice->status === 'Paid' ? 'success' : 'info' }}" @click.stop>{{ $m->invoice->invoice_id }}, {{ $m->invoice->status }}</a>
                                @elseif ($m->isDelivered() && $m->amount > 0)
                                    <form method="POST" action="{{ route('crm.projects.milestones.invoice', [$p, $m]) }}" @click.stop>@csrf<button class="lx-btn lx-btn--deep lx-btn--sm">Invoice it</button></form>
                                @endif
                            </span>
                        </summary>
                        <div class="lxj-ms__body">
                            @if ($m->description)<p class="lxl-msg" style="white-space:pre-line;margin-top:0">{{ $m->description }}</p>@endif
                            @if ($m->status === 'Done')
                                <form method="POST" action="{{ route('crm.projects.milestones.sign-off', [$p, $m]) }}" class="lxj-signoff">
                                    @csrf
                                    <label>Client signed off. Who approved it?
                                        <input name="signed_off_by" required placeholder="{{ $p->client->full_name ?? 'Client name' }}" value="{{ $p->client->full_name ?? '' }}">
                                    </label>
                                    <button class="lx-btn lx-btn--deep lx-btn--sm">Record sign-off</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('crm.projects.milestones.update', [$p, $m]) }}" class="lxl-form">
                                @csrf @method('PATCH')
                                @include('crm.projects.partials.milestone-fields', ['m' => $m])
                                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                                    <button class="lx-btn lx-btn--ghost lx-btn--sm">Save milestone</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('crm.projects.milestones.destroy', [$p, $m]) }}" onsubmit="return confirm('Remove this milestone? Its tasks stay on the board.')" style="margin-top:.5rem;text-align:right">
                                @csrf @method('DELETE')<button class="lx-btn lx-btn--danger lx-btn--sm">Remove</button>
                            </form>
                        </div>
                    </details>
                @empty
                    <p class="lxd-empty" style="padding:0">No milestones yet. A typical build: discovery signed off, designs approved, a test version, then launch. Give each one what it bills, and invoice it when it’s delivered.</p>
                @endforelse
            </div>
        </div>

        <details class="lx-card lxj-add" style="margin-top:1.25rem" @if ($p->milestones->isEmpty()) open @endif>
            <summary><span class="lx-btn lx-btn--deep lx-btn--sm">+ Add milestone</span></summary>
            <form method="POST" action="{{ route('crm.projects.milestones.store', $p) }}" class="lxl-body lxl-form">
                @csrf
                @include('crm.projects.partials.milestone-fields', ['m' => null])
                <div><button class="lx-btn lx-btn--deep">Add milestone</button></div>
            </form>
        </details>
    </section>

    {{-- ── Time ─────────────────────────────────────────────── --}}
    <section x-show="tab === 'time'" @if ($tab !== 'time') x-cloak @endif>
        <div class="lxj-kpis" style="margin-bottom:1.25rem">
            <div class="lx-card lxl-stat {{ ($budget['burn'] ?? 0) > 100 ? 'lxl-stat--alert' : '' }}"><span class="lx-k">Hours logged</span><span class="lxl-stat__v">{{ $fmtH($budget['hours']) }}</span>
                @if ($budget['burn'] !== null)<div class="lxj-bar lxj-bar--burn {{ $budget['burn'] > 100 ? 'is-over' : ($budget['burn'] - $progress > 20 ? 'is-warn' : '') }}" style="margin-top:.5rem"><i style="width: {{ min(100, $budget['burn']) }}%"></i></div>@endif
                <span class="lxl-stat__s">{{ $budget['budget_hours'] ? $budget['burn'] . '% of ' . $fmtH($budget['budget_hours']) . ', ' . $progress . '% of the work done' : 'Set an hours budget on Edit' }}</span></div>
            <div class="lx-card lxl-stat {{ $budget['eac_hours'] && $budget['budget_hours'] && $budget['eac_hours'] > $budget['budget_hours'] * 1.1 ? 'lxl-stat--alert' : '' }}"><span class="lx-k">Forecast at finish</span>
                <span class="lxl-stat__v">{{ $budget['eac_hours'] ? $fmtH($budget['eac_hours']) : 'None' }}</span>
                <span class="lxl-stat__s">{{ $budget['eac_hours'] ? 'at this pace (hours ÷ % done)' . ($budget['budget_hours'] ? ', ' . ($budget['eac_hours'] > $budget['budget_hours'] ? $fmtH($budget['eac_hours'] - $budget['budget_hours']) . ' over' : 'within budget') : '') : 'needs logged hours and finished tasks' }}</span></div>
            <div class="lx-card lxl-stat"><span class="lx-k">Delivery cost</span><span class="lxl-stat__v">{{ $money($budget['cost']) }}</span>
                <span class="lxl-stat__s">{{ $budget['margin'] !== null ? $budget['margin'] . '% margin on ' . $money($budget['revenue']) : 'hours × each person’s cost rate' }}</span></div>
            <div class="lx-card lxl-stat"><span class="lx-k">Effective rate</span><span class="lxl-stat__v">{{ $budget['effective_rate'] ? $money($budget['effective_rate']) . '/h' : 'None' }}</span>
                <span class="lxl-stat__s">{{ $fmtH($budget['billable_hours']) }} billable, revenue for each hour</span></div>
        </div>

        @if (in_array($p->pricing_model, ['TandM', 'Capped'], true))
            <div class="lx-card lxj-bill">
                <div><b>{{ $money($budget['unbilled']) }}</b> of billable time not invoiced yet{{ $p->pricing_model === 'Capped' && $p->budget_amount ? ', capped at ' . $money($p->budget_amount) : '' }}.</div>
                @if ($budget['unbilled'] > 0)
                    <form method="POST" action="{{ route('crm.projects.invoice-hours', $p) }}">@csrf<button class="lx-btn lx-btn--deep lx-btn--sm">Invoice the hours</button></form>
                @endif
            </div>
        @endif

        <div class="lxl-cols" style="margin-top:1.25rem">
            <div class="lx-card" style="min-width:0;overflow:hidden">
                <div class="lx-card__head"><h2 class="lx-card__title">Time on this project</h2><a href="{{ route('crm.time.index') }}" class="lx-link">My timesheet</a></div>
                @if ($p->timeEntries->isEmpty())
                    <p class="lxd-empty lxl-body">No time logged yet. Start a timer from a task (▶ on the Tasks board) or log it here.</p>
                @else
                    <table class="lxl-table lxj-time">
                        <thead><tr><th>Date</th><th>Who</th><th>Task and note</th><th style="text-align:right">Time</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($p->timeEntries->sortByDesc(fn ($e) => $e->work_date->format('Ymd') . str_pad($e->id, 9, '0', STR_PAD_LEFT)) as $e)
                            <tr style="cursor:default">
                                <td style="white-space:nowrap">{{ $e->work_date->format('D d M') }}</td>
                                <td>{{ $e->user->name ?? 'None' }}</td>
                                <td>{{ $e->task->title ?? 'None' }}@if ($e->note)<small class="lxj-why">{{ $e->note }}</small>@endif</td>
                                <td style="text-align:right;white-space:nowrap"><b class="lxj-strong">{{ $e->running_since ? 'running' : \App\Models\TimeEntry::fmt($e->minutes) }}</b>
                                    <small class="lxj-why">{{ $e->invoice_id ? 'invoiced' : ($e->billable ? 'billable' : 'not billable') }}</small></td>
                                <td style="text-align:right">
                                    @if (! $e->invoice_id && ! $e->running_since && ($e->user_id === auth()->id() || auth()->user()->isAdmin()))
                                        <form method="POST" action="{{ route('crm.time.destroy', $e) }}" onsubmit="return confirm('Delete this time entry?')">@csrf @method('DELETE')<input type="hidden" name="return" value="{{ route('crm.projects.show', [$p, 'tab' => 'time']) }}"><button class="lxj-x" aria-label="Delete">×</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
            <div style="display:grid;gap:1.25rem;align-content:start;min-width:0">
                <div class="lx-card">
                    <div class="lx-card__head"><h2 class="lx-card__title">Log time</h2></div>
                    <form method="POST" action="{{ route('crm.time.store') }}" class="lxl-body lxl-form">
                        @csrf
                        <input type="hidden" name="job_id" value="{{ $p->job_id }}">
                        <input type="hidden" name="return" value="{{ route('crm.projects.show', [$p, 'tab' => 'time']) }}">
                        <label>Task
                            <select name="task_id" data-native><option value="">No task</option>@foreach ($p->tasks->where('status', '!=', 'Done') as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach</select>
                        </label>
                        <div class="lxl-form__row">
                            <label>Date<input type="date" name="work_date" value="{{ now('Africa/Johannesburg')->toDateString() }}" required></label>
                            <label>Time<input name="duration" required placeholder="1:30 or 1.5" inputmode="decimal"></label>
                        </div>
                        <label>Note <span style="font-weight:400;color:var(--lx-ink-3)">(optional)</span><input name="note" maxlength="500" placeholder="What you worked on"></label>
                        <label class="lxj-check"><input type="checkbox" name="billable" value="1" checked> Billable</label>
                        <div><button class="lx-btn lx-btn--deep">Log time</button></div>
                    </form>
                </div>
                @php $byPerson = $p->timeEntries->groupBy('user_id'); @endphp
                @if ($byPerson->isNotEmpty())
                    <div class="lx-card">
                        <div class="lx-card__head"><h2 class="lx-card__title">By person</h2></div>
                        <div class="lxl-body" style="padding-top:.5rem">
                            @foreach ($byPerson as $g)
                                <div class="lxj-mini lxj-mini--link"><b>{{ $g->first()->user->name ?? 'None' }}</b><small>{{ round($g->where('billable', true)->sum(fn ($e) => $e->totalMinutes()) / max(1, $g->sum(fn ($e) => $e->totalMinutes())) * 100) }}% billable</small><span>{{ \App\Models\TimeEntry::fmt($g->sum(fn ($e) => $e->totalMinutes())) }}</span></div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ── Team ─────────────────────────────────────────────── --}}
    <section x-show="tab === 'team'" @if ($tab !== 'team') x-cloak @endif class="lxl-cols">
        <div class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">Team</h2></div>
            <div class="lxl-body" style="padding-top:.5rem">
                @forelse ($p->members as $mbr)
                    @php $mine = $p->tasks->where('assignee_id', $mbr->user_id); @endphp
                    <div class="lxj-member">
                        <span class="lx-initials">{{ $initials($mbr->user->name ?? '?') }}</span>
                        <span style="min-width:0"><b>{{ $mbr->user->name ?? 'Removed user' }}</b><small>{{ $mbr->role ?: 'Team member' }}{{ $mbr->bill_rate ? ', ' . $money($mbr->bill_rate) . '/h' : '' }}</small></span>
                        <span class="lxj-why">{{ $fmtH($p->timeEntries->where('user_id', $mbr->user_id)->sum(fn ($e) => $e->totalMinutes()) / 60) }} logged, {{ $mine->where('status', '!=', 'Done')->count() }} open, {{ $mine->where('status', 'Done')->count() }} done</span>
                        <form method="POST" action="{{ route('crm.projects.members.destroy', [$p, $mbr]) }}" onsubmit="return confirm('Take {{ addslashes($mbr->user->name ?? 'them') }} off this project?')">@csrf @method('DELETE')<button class="lxj-x" aria-label="Remove {{ $mbr->user->name ?? '' }}">×</button></form>
                    </div>
                @empty
                    <p class="lxd-empty" style="padding:0">Nobody on this project yet.</p>
                @endforelse
            </div>
        </div>
        <div class="lx-card">
            <div class="lx-card__head"><h2 class="lx-card__title">Add someone</h2></div>
            <form method="POST" action="{{ route('crm.projects.members.store', $p) }}" class="lxl-body lxl-form">
                @csrf
                <label>Person
                    <select name="user_id" required data-native>
                        @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                    </select>
                </label>
                <label>Role
                    <select name="role" data-native>@foreach (\App\Models\ProjectMember::ROLES as $r)<option @selected($r === 'Developer')>{{ $r }}</option>@endforeach</select>
                </label>
                <label>Bill rate (R per hour, optional)
                    <input type="number" name="bill_rate" min="0" step="1" placeholder="850">
                </label>
                <p class="lxj-why" style="margin:0">The bill rate here wins over the person’s own rate, for this project only. Cost rates and capacity live on <a href="{{ route('crm.time.team') }}" class="lx-link">Time → Team</a>.</p>
                <div><button class="lx-btn lx-btn--deep">Add to team</button></div>
            </form>
        </div>
    </section>
</div>

@if ($errors->any())<div class="lxp-toast is-bad" role="alert" x-data x-init="setTimeout(() => $el.hidden = true, 6000)">{{ $errors->first() }}</div>@endif

@push('scripts')
<script>
function taskBoard(tasks, moveUrl) {
    return {
        tasks, open: false, cur: {},
        edit(id) { const t = Object.assign({ id }, this.tasks[id]); for (const k in t) if (t[k] === null) t[k] = ''; ['milestone_id', 'assignee_id'].forEach(k => t[k] = String(t[k])); this.cur = t; this.open = true; },
        toast(msg, err) {
            const t = document.getElementById('lxj-toast'); if (!t) return;
            t.textContent = msg; t.classList.toggle('is-bad', !!err); t.hidden = false;
            clearTimeout(t._h); t._h = setTimeout(() => t.hidden = true, 3000);
        },
        counts() {
            document.querySelectorAll('#lxj-board .lxj-col').forEach(c => c.querySelector('[data-count]').textContent = c.querySelectorAll('.lxj-task').length);
        },
        async move(id, status, card) {
            card = card || document.querySelector('.lxj-task[data-id="' + id + '"]');
            const from = card.parentElement, next = card.nextElementSibling;
            const to = document.querySelector('.lxj-col[data-status="' + status + '"] [data-drop]');
            if (!to || to === from) return;
            to.prepend(card); card.querySelector('[data-move-select]').value = status; this.counts();
            try {
                const r = await fetch(moveUrl.replace('__ID__', id), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ status }),
                });
                if (!r.ok) throw new Error();
                const d = await r.json();
                this.tasks[id].status = status;
                card.classList.toggle('is-done', status === 'Done');
                this.toast('Moved to ' + to.closest('.lxj-col').querySelector('b').textContent + ', ' + d.progress + '% done');
            } catch (e) {
                from.insertBefore(card, next); card.querySelector('[data-move-select]').value = this.tasks[id].status; this.counts();
                this.toast('Couldn’t move that task. Try again.', true);
            }
        },
        init() {
            const board = document.getElementById('lxj-board'); let dragged = null;
            board.addEventListener('dragstart', e => { const c = e.target.closest('.lxj-task'); if (!c) return; dragged = c; c.classList.add('is-drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', c.dataset.id); });
            board.addEventListener('dragend', () => { dragged && dragged.classList.remove('is-drag'); board.querySelectorAll('.is-over').forEach(x => x.classList.remove('is-over')); dragged = null; });
            board.querySelectorAll('.lxj-col').forEach(col => {
                col.addEventListener('dragover', e => { if (!dragged) return; e.preventDefault(); col.classList.add('is-over'); });
                col.addEventListener('dragleave', e => { if (!col.contains(e.relatedTarget)) col.classList.remove('is-over'); });
                col.addEventListener('drop', e => { e.preventDefault(); col.classList.remove('is-over'); if (dragged) this.move(dragged.dataset.id, col.dataset.status, dragged); });
            });
        },
    };
}
</script>
@endpush
</x-crm::layout>
