{{-- $m: a milestone to edit, or null for a new one --}}
<div class="lxl-form__row">
    <label>Milestone
        <input name="title" required maxlength="191" value="{{ $m->title ?? '' }}" placeholder="Designs approved">
    </label>
    <label>Status
        <select name="status" data-native>
            @foreach (\App\Models\ProjectMilestone::STATUSES as $k => $label)<option value="{{ $k }}" @selected(($m->status ?? 'Planned') === $k)>{{ $label }}</option>@endforeach
        </select>
    </label>
</div>
<div class="lxl-form__row">
    <label>Due
        <input type="date" name="due_date" value="{{ $m && $m->due_date ? $m->due_date->format('Y-m-d') : '' }}">
    </label>
    <label>Bills (R) when delivered
        <input type="number" name="amount" min="0" step="0.01" value="{{ $m && $m->amount > 0 ? $m->amount : '' }}" placeholder="25000">
    </label>
</div>
<label>What the client gets <span style="font-weight:400;color:var(--lx-ink-3)">(acceptance criteria)</span>
    <textarea name="description" rows="3" placeholder="Clickable designs for the booking flow and admin screens, signed off in writing.">{{ $m->description ?? '' }}</textarea>
</label>
