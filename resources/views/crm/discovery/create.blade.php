<x-crm::layout title="New discovery invitation">
<a href="{{ route('crm.discovery.index') }}" class="lxl-crumb">Discovery</a>
<div class="lxl-head" style="margin-top:.6rem"><div><h1>New invitation</h1><p>For someone who called, wrote on WhatsApp or LinkedIn, was referred, or is already a client.</p></div></div>
<section class="lx-card" style="max-width:640px">
    <form method="POST" action="{{ route('crm.discovery.store') }}" class="lxl-body lxl-form" x-data="{ who: @js(old('who', 'new')) }">
        @csrf
        <label>Who is it for?
            <select name="who" x-model="who"><option value="new">Someone new (adds a lead)</option><option value="client">An existing client</option></select>
        </label>
        <template x-if="who === 'client'">
            <label>Client <select name="client_id" required><option value="">Choose a client</option>@foreach ($clients as $id => $l)<option value="{{ $id }}" @selected(old('client_id') === $id)>{{ $l }}</option>@endforeach</select></label>
        </template>
        <template x-if="who === 'new'">
            <div class="lxl-form">
                <div class="lxl-form__row"><label>Name <input name="name" value="{{ old('name') }}" required maxlength="150"></label><label>Company <input name="company" value="{{ old('company') }}" maxlength="150"></label></div>
                <div class="lxl-form__row"><label>Email <input type="email" name="email" value="{{ old('email') }}" maxlength="150"></label><label>Phone <input name="phone" value="{{ old('phone') }}" maxlength="50"></label></div>
                <label>How did they reach us? <select name="channel" required>@foreach ($channels as $k => $l)<option value="{{ $k }}" @selected(old('channel') === $k)>{{ $l }}</option>@endforeach</select></label>
            </div>
        </template>
        @if ($errors->any())<p class="lxl-err">{{ $errors->first() }}</p>@endif
        <p style="margin:0;font-size:.9375rem;color:var(--lx-ink-3)">For a lead already in the CRM, use the Discovery card on the lead’s page.</p>
        <div style="display:flex;gap:.5rem"><button class="lx-btn lx-btn--deep" name="send" value="1">Email the invitation</button><button class="lx-btn lx-btn--ghost" name="send" value="0">Just make a link</button></div>
    </form>
</section>
</x-crm::layout>
