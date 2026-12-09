@php $editing = $p->exists; @endphp
<x-crm::layout :title="$editing ? 'Edit ' . $p->job_title : 'New project'">
<a href="{{ $editing ? route('crm.projects.show', $p) : route('crm.projects.index') }}" class="lxl-crumb">← {{ $editing ? $p->job_title : 'Projects' }}</a>

<div class="lxl-head" style="margin-top:.6rem">
    <div>
        <h1>{{ $editing ? 'Edit project' : 'New project' }}</h1>
        <p>{{ $editing ? 'Scope, budget, dates and links.' : 'Set the basics now. Milestones, tasks and the team come next, on the project page.' }}</p>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('crm.projects.update', $p) : route('crm.projects.store') }}" class="lx-card lxl-body lxl-form" style="max-width:860px">
    @csrf
    @if ($editing) @method('PUT') @endif

    <label>Project name
        <input name="job_title" value="{{ old('job_title', $p->job_title) }}" required @unless($editing) autofocus @endunless placeholder="Booking platform for Acme Logistics">
    </label>
    <div class="lxl-form__row">
        <label>Client
            <select name="client_id" required>
                <option value="">Choose a client</option>
                @foreach ($clients as $id => $name)<option value="{{ $id }}" @selected(old('client_id', $p->client_id) == $id)>{{ $name }}</option>@endforeach
            </select>
        </label>
        <label>From quote <span style="font-weight:400;color:var(--lx-ink-3)">(optional)</span>
            <select name="quote_id">
                <option value="">No quote</option>
                @foreach ($quotes as $qt)<option value="{{ $qt->quote_id }}" @selected(old('quote_id', $p->quote_id) === $qt->quote_id)>{{ $qt->quote_id }} · {{ $qt->job_title ?: 'Untitled' }} · {{ $qt->client->full_name ?? '' }}</option>@endforeach
            </select>
        </label>
    </div>
    <div class="lxl-form__row lxl-form__row--3">
        <label>Type
            <select name="project_type">@foreach (\App\Models\Job::TYPES as $t)<option @selected(old('project_type', $p->project_type) === $t)>{{ $t }}</option>@endforeach</select>
        </label>
        <label>Pricing
            <select name="pricing_model">@foreach (\App\Models\Job::PRICING as $k => $label)<option value="{{ $k }}" @selected(old('pricing_model', $p->pricing_model) === $k)>{{ $label }}</option>@endforeach</select>
        </label>
        <label>Status
            <select name="job_status">@foreach (\App\Models\Job::STATUSES as $k => $label)<option value="{{ $k }}" @selected(old('job_status', $p->job_status) === $k)>{{ $label }}</option>@endforeach</select>
        </label>
    </div>
    <div class="lxl-form__row lxl-form__row--3">
        <label>Budget (R)
            <input type="number" step="0.01" min="0" name="budget_amount" value="{{ old('budget_amount', $p->budget_amount) }}" placeholder="85000">
        </label>
        <label>Budget hours
            <input type="number" step="0.5" min="0" name="budget_hours" value="{{ old('budget_hours', $p->budget_hours) }}" placeholder="120">
        </label>
        <label>Project lead
            <select name="project_lead_id" data-native>
                <option value="">Nobody yet</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(old('project_lead_id', $p->project_lead_id) == $u->id)>{{ $u->name }}</option>@endforeach
            </select>
        </label>
    </div>
    <div class="lxl-form__row">
        <label>Start
            <input type="date" name="start_date" value="{{ old('start_date', optional($p->start_date)->format('Y-m-d')) }}">
        </label>
        <label>Target launch
            <input type="date" name="target_date" value="{{ old('target_date', optional($p->target_date)->format('Y-m-d')) }}">
        </label>
    </div>
    <label>Brief <span style="font-weight:400;color:var(--lx-ink-3)">(goals, scope, what “done” means)</span>
        <textarea name="instructions" rows="5" placeholder="Replace the phone-and-spreadsheet booking process with an online booking flow. Done = clients can book, pay a deposit and get a confirmation without a call.">{{ old('instructions', $p->instructions) }}</textarea>
    </label>
    <div class="lxl-form__row lxl-form__row--3">
        <label>Repository
            <input type="url" name="repo_url" value="{{ old('repo_url', $p->repo_url) }}" placeholder="https://github.com/…">
        </label>
        <label>Staging
            <input type="url" name="staging_url" value="{{ old('staging_url', $p->staging_url) }}" placeholder="https://staging.…">
        </label>
        <label>Live
            <input type="url" name="live_url" value="{{ old('live_url', $p->live_url) }}" placeholder="https://…">
        </label>
    </div>

    @if ($errors->any())<p class="lxl-err">{{ $errors->first() }}</p>@endif
    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <button type="submit" class="lx-btn lx-btn--deep">{{ $editing ? 'Save project' : 'Create project' }}</button>
        <a href="{{ $editing ? route('crm.projects.show', $p) : route('crm.projects.index') }}" class="lx-btn lx-btn--ghost">Cancel</a>
    </div>
</form>

@if ($editing)
    <form method="POST" action="{{ route('crm.projects.destroy', $p) }}" style="max-width:860px;margin-top:1rem;text-align:right" onsubmit="return confirm('Remove this project? Its invoices stay.')">
        @csrf @method('DELETE')
        <button class="lx-btn lx-btn--danger lx-btn--sm">Remove project</button>
    </form>
@endif
</x-crm::layout>
