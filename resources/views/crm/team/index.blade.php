@php $names = \App\Models\User::ROLES; $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84', '#cdd4d0']; @endphp
<x-crm.page title="Team" small="Who works with you" data="{ again: null }">
    <section class="dsh-card dsh-money" aria-label="Your team"><div class="dsh-view">
        <h1 class="dsh-money__say"><span>{{ $counts['on'] ? ($counts['on'] === 1 ? 'One person is on your team.' : "{$counts['on']} people are on your team.") : 'Nobody is on your team yet.' }}</span> <span data-b>{{ $counts['off'] ? ($counts['off'] === 1 ? 'One can’t sign in.' : "{$counts['off']} can’t sign in.") : ($counts['on'] ? 'Everyone can sign in.' : 'Invite someone and they get a sign-in by email.') }}</span></h1>
        <div class="dsh-decide"><p>Someone new joining?</p><a class="dsh-btn" href="{{ route('crm.team.create') }}">Invite someone</a></div>
    </div></section>
    <section class="dsh-card dsh-leads"><header><h2>What they do</h2></header>
        @if ($counts['on'])@include('crm.dashboard.donut', ['big' => $counts['on'], 'small' => $counts['on'] === 1 ? 'person' : 'people', 'parts' => $roles->map(fn ($n, $r) => ['label' => $names[$r] ?? $r, 'value' => $n, 'text' => $n])->values()->map(fn ($p, $k) => $p + ['color' => $hues[$k] ?? '#cdd4d0'])->all()])@else<p class="led-note">Your team shows here.</p>@endif
    </section>
    <section class="dsh-card lds" aria-label="Team list">
        @include('crm.partials.list-bar', ['route' => 'crm.team.index', 'tabs' => ['' => 'All', 'on' => 'Can sign in', 'off' => 'Can’t sign in'], 'add' => ['Invite someone', route('crm.team.create')], 'find' => 'Search name, email or job'])
        @if ($members->isEmpty())
            <p class="lds-empty">@if ($counts[''])Nobody matches. <a href="{{ route('crm.team.index') }}">Show everyone</a>@else Nobody here yet. <a href="{{ route('crm.team.create') }}">Invite the first person</a>@endif</p>
        @else
            <table class="lds-table">
                <thead><tr><th>Name</th><th>Role</th><th class="is-extra">Phone</th><th class="is-extra">Status</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($members as $m)
                    <tr>
                        <td class="lds-who"><span>@can('update', $m)<a href="{{ route('crm.team.edit', $m) }}">{{ $m->user?->name ?? 'Deleted user' }}</a>@else<b>{{ $m->user?->name }}</b>@endcan<small>{{ $m->user?->email }}</small></span></td>
                        <td>{{ $names[$m->role] ?? $m->role }}@if ($m->job_title)<small>{{ $m->job_title }}</small>@endif</td>
                        <td class="is-extra">{{ $m->phone ?: 'None' }}</td>
                        <td class="is-extra {{ $m->is_active ? '' : 'is-done' }}">{{ $m->is_active ? 'Can sign in' : 'Can’t sign in' }}<small>{{ $m->joined_at ? 'Joined ' . $m->joined_at->format('j M Y') : ($m->invited_at ? 'Invited ' . $m->invited_at->format('j M Y') : '') }}</small></td>
                        <td class="is-extra lds-acts">@can('update', $m)<a class="lds-edit" href="{{ route('crm.team.edit', $m) }}">Edit</a>@endcan @if ($m->user && $m->is_active && auth()->user()->can('update', $m))<button type="button" class="lds-edit" @click="again = {{ \Illuminate\Support\Js::from(['name' => $m->user->name, 'email' => $m->user->email, 'url' => route('crm.team.invite', $m)]) }}">New invite</button>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $members])
        @endif
    </section>
    <x-crm.modal show="again" title="Send a new invite?" yes="Send new invite" no="Not now" bind="again?.url"><p><span x-text="again?.name"></span> will be emailed a new password at <span x-text="again?.email"></span>. The password they use now will stop working.</p></x-crm.modal>
</x-crm.page>
