{{-- The add and edit form. $u: a new User, or the one being edited --}}
@php $new = ! $u->exists; $val = fn ($k) => old($k, $u->$k); $back = route('crm.users.index'); $me = $u->id && $u->id === auth()->id(); $on = old('_token') ? (bool) old('is_active') : (bool) $u->is_active; @endphp
<x-crm.page :title="$new ? 'Add a user' : 'Edit user'" small="Back to users" :back="$back" :action="$new ? route('crm.users.store') : route('crm.users.update', $u)" :method="$new ? 'POST' : 'PUT'">
    <div class="led-col"><section class="dsh-card"><div class="lfm">
        @if ($errors->any())<p class="lfm-err" role="alert">Not saved yet. {{ $errors->first() }}</p>@endif
        <div class="lfm-row">
            <label>Name<input name="name" value="{{ $val('name') }}" required maxlength="255" autocomplete="off"></label>
            <label>Email<input type="email" name="email" value="{{ $val('email') }}" required autocomplete="off"></label>
            <label>{{ $new ? 'Password, at least 8 characters' : 'New password, or leave empty' }}<input type="password" name="password" minlength="8" autocomplete="new-password" @required($new)></label>
            <label>Password again<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" @required($new)></label>
            @unless ($me)<label>Role<select name="role" data-native required>@foreach (auth()->user()->assignableRoles() as $k => $label)<option value="{{ $k }}" @selected($val('role') === $k)>{{ $label }}</option>@endforeach</select></label>@endunless
        </div>
        @if ($me)<p class="led-note">You’re {{ \App\Models\User::ROLES[$u->role] ?? $u->role }}. You can’t change your own role or switch yourself off. Another admin can.</p>@else<label class="lfm-tick"><input type="checkbox" name="is_active" value="1" @checked($on)> Can sign in</label>@endif
        <div class="lfm-end"><button type="submit" class="dsh-btn">{{ $new ? 'Add user' : 'Save changes' }}</button><a href="{{ $back }}" class="dsh-btn is-plain">Cancel</a></div>
    </div></section></div>
    <div class="led-col"><section class="dsh-card dsh-money led-next"><div class="dsh-view"><h2 class="dsh-money__say"><span>{{ $new ? 'Nobody is emailed.' : $u->name }}</span> <span data-b>{{ $new ? 'You give them the password yourself.' : ($u->last_login_at ? 'Last signed in ' . $u->last_login_at->diffForHumans() . '.' : 'Has never signed in.') }}</span></h2><p>{{ $new ? 'To send a sign-in by email, use Invite someone on the Team page.' : 'Changing the password doesn’t tell them. Let them know.' }}</p></div></section></div>
</x-crm.page>
