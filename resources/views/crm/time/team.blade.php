<x-crm::layout title="Team utilisation">
@php
    $h = fn ($v) => $v > 0 ? \App\Models\TimeEntry::fmt($v * 60) : '0h';
    $initials = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($x) => mb_strtoupper(mb_substr($x, 0, 1)))->implode('');
    $tone = fn ($u) => $u > 90 ? 'red' : ($u >= 70 ? 'green' : ($u >= 40 ? 'amber' : 'gray'));
@endphp
<a href="{{ route('crm.time.index') }}" class="lxl-crumb">My time</a>

<div class="lxl-head" style="margin-top:.6rem">
    <div>
        <h1>Team utilisation</h1>
        <p>Billable hours ÷ capacity. Aim for 70–80% for people who build; over 90% for long is a burnout risk.</p>
    </div>
    <div class="lxj-weeknav">
        <a href="{{ route('crm.time.team', ['week' => $start->copy()->subWeek()->toDateString()]) }}" class="lx-iconbtn" aria-label="Previous week">‹</a>
        <span style="font-size:.9375rem;font-weight:600">{{ $start->format('d M') }} – {{ $end->format('d M') }}</span>
        <a href="{{ route('crm.time.team', ['week' => $start->copy()->addWeek()->toDateString()]) }}" class="lx-iconbtn" aria-label="Next week">›</a>
    </div>
</div>

<div class="lx-card" style="overflow:hidden">
    <table class="lxl-table lxj-util">
        <thead><tr><th>Person</th><th>This week</th><th>Utilisation</th><th>{{ $start->format('F') }}</th>@if ($canEdit)<th>Rates and capacity</th>@endif</tr></thead>
        <tbody>
        @foreach ($people as $r)
            @php $u = $r['user']; @endphp
            <tr style="cursor:default">
                <td>
                    <div class="lxl-who">
                        <span class="lx-initials">{{ $initials($u->name) }}</span>
                        <span><b>{{ $u->name }}</b><small>{{ $r['running'] ? '● timer running' : $r['projects'] . ' ' . \Illuminate\Support\Str::plural('project', $r['projects']) . ' this week' }}</small></span>
                    </div>
                </td>
                <td><b class="lxj-strong">{{ $h($r['week_hours']) }}</b><small class="lxj-why">{{ $h($r['week_bill']) }} billable of {{ $h($u->capacity_hours ?? 40) }}</small></td>
                <td style="min-width:160px">
                    <span class="lxj-health lxj-health--{{ $tone($r['week_util']) }}"><i></i>{{ $r['week_util'] }}%</span>
                    <div class="lxj-bar lxj-util__bar" style="margin-top:.4rem"><i style="width: {{ min(100, $r['week_util']) }}%"></i><span style="left:70%"></span><span style="left:80%"></span></div>
                </td>
                <td><b class="lxj-strong">{{ $h($r['month_hours']) }}</b><small class="lxj-why">{{ $r['month_util'] }}% utilised</small></td>
                @if ($canEdit)
                    <td>
                        <form method="POST" action="{{ route('crm.time.rates', $u) }}" class="lxj-rates">
                            @csrf @method('PATCH')
                            <label>Cost/h<input type="number" name="cost_rate" min="0" step="1" value="{{ $u->cost_rate !== null ? (float) $u->cost_rate : '' }}" placeholder="R"></label>
                            <label>Bill/h<input type="number" name="bill_rate" min="0" step="1" value="{{ $u->bill_rate !== null ? (float) $u->bill_rate : '' }}" placeholder="R"></label>
                            <label>Hours/wk<input type="number" name="capacity_hours" min="0" max="80" step="0.5" value="{{ (float) ($u->capacity_hours ?? 40) }}" required></label>
                            <button class="lx-btn lx-btn--ghost lx-btn--sm">Save</button>
                        </form>
                    </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="lxj-why" style="margin-top:1rem">Cost rate = what an hour costs you (salary and overheads for each hour). Bill rate = what you charge per hour; a project can set its own rate per person on its Team tab.</p>
</x-crm::layout>
