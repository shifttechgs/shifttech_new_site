{{-- The invite and edit form. $m: a new TeamMember, or the one being edited --}}
@php $new = ! $m->exists; $val = fn ($k) => old($k, $m->$k); $back = route('crm.team.index'); $on = old('_token') ? (bool) old('is_active') : (bool) $m->is_active; @endphp
<x-crm.page :title="$new ? 'Invite someone' : 'Edit team member'" small="Back to team" :back="$back" :action="$new ? route('crm.team.store') : route('crm.team.update', $m)" :method="$new ? 'POST' : 'PUT'">
    <div class="led-col"><section class="dsh-card"><div class="lfm">
        @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. {{ $errors->first() }}</p>@endif
        @if ($new)<div class="lfm-row"><label>Name<input name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="off"></label><label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="off"></label></div>@endif
        <div class="lfm-row is-3">
            <label>Role<select name="role" data-native required>@if ($new)<option value="">Choose one</option>@endif @foreach (['Admin', 'SalesRep', 'Technician', 'Engineer', 'Accountant', 'Support'] as $r)<option value="{{ $r }}" @selected($val('role') === $r)>{{ \App\Models\User::ROLES[$r] }}</option>@endforeach</select></label>
            <label>Job title<input name="job_title" value="{{ $val('job_title') }}" maxlength="255" placeholder="Senior developer"></label>
            <label>Phone<input type="tel" name="phone" value="{{ $val('phone') }}" maxlength="30"></label>
        </div>
        @if (! $new)<label class="lfm-tick"><input type="checkbox" name="is_active" value="1" @checked($on)> Can sign in</label>@endif
        <div class="lfm-end"><button type="submit" class="dsh-btn">{{ $new ? 'Send invite' : 'Save changes' }}</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a></div>
    </div></section></div>
    <div class="led-col"><section class="dsh-card dsh-money led-next"><div class="dsh-view"><h2 class="dsh-money__say"><span>{{ $new ? 'They get an email straight away.' : ($m->user?->name ?? 'Deleted user') }}</span> <span data-b>{{ $new ? 'It has a password to sign in with.' : $m->user?->email }}</span></h2><p>{{ $new ? 'Ask them to change it the first time they sign in.' : 'Untick “Can sign in” when they leave. Their work stays.' }}</p></div></section></div>
</x-crm.page>
