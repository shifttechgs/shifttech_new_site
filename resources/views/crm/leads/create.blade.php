<x-crm::layout title="Add lead">
<a href="{{ route('crm.leads.index') }}" class="lxl-crumb">← Leads</a>

<div class="lxl-head" style="margin-top:.6rem">
    <div>
        <h1>Add a lead</h1>
        <p>For enquiries that didn’t come through the website: a call, a referral, an email or a DM.</p>
    </div>
</div>

<form method="POST" action="{{ route('crm.leads.store') }}" class="lx-card lxl-body lxl-form" style="max-width:760px">
    @csrf
    <div class="lxl-form__row">
        <label>Name
            <input name="name" value="{{ old('name') }}" required autofocus placeholder="Peter Harris">
        </label>
        <label>Company <span style="font-weight:400;color:var(--lx-ink-3)">(optional)</span>
            <input name="company" value="{{ old('company') }}" placeholder="Acme Logistics">
        </label>
    </div>
    <div class="lxl-form__row">
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" placeholder="peter@company.com">
        </label>
        <label>Phone
            <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="082 123 4567">
        </label>
    </div>
    <div class="lxl-form__row">
        <label>Where it came from
            <select name="source">
                @foreach ($sources as $k => $label)
                    @continue($k === 'website')
                    <option value="{{ $k }}" @selected(old('source', 'call') === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Priority
            <select name="priority">@foreach (['Urgent', 'High', 'Normal', 'Low'] as $p)<option @selected(old('priority', 'Normal') === $p)>{{ $p }}</option>@endforeach</select>
        </label>
    </div>
    @if ($services->isNotEmpty())
        <fieldset style="border:0;padding:0;margin:0;display:grid;gap:.5rem">
            <legend style="font-size:.75rem;font-weight:600;color:var(--lx-ink-2);margin-bottom:.4rem">Interested in</legend>
            <div class="lxl-svcs">
                @foreach ($services as $s)
                    <label><input type="checkbox" name="services_interested[]" value="{{ $s }}" @checked(in_array($s, old('services_interested', [])))> {{ $s }}</label>
                @endforeach
            </div>
        </fieldset>
    @endif
    <label>What they need
        <textarea name="message" placeholder="Wants a new booking site before the busy season. Asked about price.">{{ old('message') }}</textarea>
    </label>
    @if ($errors->any())<p class="lxl-err">{{ $errors->first() }}</p>@endif
    <div style="display:flex;gap:.5rem">
        <button type="submit" class="lx-btn lx-btn--deep">Add lead</button>
        <a href="{{ route('crm.leads.index') }}" class="lx-btn lx-btn--ghost">Cancel</a>
    </div>
</form>
</x-crm::layout>
