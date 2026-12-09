{{-- $t: null (new task) or 'alpine' (edit dialog, bound to cur.*). $p, $users from the page. --}}
@php $a = $t === 'alpine'; @endphp
<label>Task
    <input name="title" required maxlength="191" @if ($a) x-model="cur.title" @else placeholder="Build the booking calendar API" @endif>
</label>
<div class="lxl-form__row lxl-form__row--3">
    <label>Status
        <select name="status" data-native @if ($a) x-model="cur.status" @endif>
            @foreach (\App\Models\ProjectTask::STATUSES as $k => $label)<option value="{{ $k }}" @selected(! $a && $k === 'Todo')>{{ $label }}</option>@endforeach
        </select>
    </label>
    <label>Priority
        <select name="priority" data-native @if ($a) x-model="cur.priority" @endif>
            @foreach (\App\Models\ProjectTask::PRIORITIES as $pr)<option @selected(! $a && $pr === 'Normal')>{{ $pr }}</option>@endforeach
        </select>
    </label>
    <label>Milestone
        <select name="milestone_id" data-native @if ($a) x-model="cur.milestone_id" @endif>
            <option value="">None</option>
            @foreach ($p->milestones as $m)<option value="{{ $m->id }}">{{ $m->title }}</option>@endforeach
        </select>
    </label>
</div>
<div class="lxl-form__row lxl-form__row--3">
    <label>Assigned to
        <select name="assignee_id" data-native @if ($a) x-model="cur.assignee_id" @endif>
            <option value="">Nobody</option>
            @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
        </select>
    </label>
    <label>Estimate (hours)
        <input type="number" name="estimate_hours" min="0" max="999" step="0.5" @if ($a) x-model="cur.estimate_hours" @else placeholder="4" @endif>
    </label>
    <label>Due
        <input type="date" name="due_date" @if ($a) x-model="cur.due_date" @endif>
    </label>
</div>
<label>Notes <span style="font-weight:400;color:var(--lx-ink-3)">(optional)</span>
    <textarea name="description" rows="3" @if ($a) x-model="cur.description" @else placeholder="Acceptance: a client can pick a slot and see it held for 10 minutes." @endif></textarea>
</label>
