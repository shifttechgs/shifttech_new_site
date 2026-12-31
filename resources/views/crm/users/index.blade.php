@php $names = \App\Models\User::ROLES; $hues = ['#020e09', '#84b63a', '#4a7322', '#b9d68c', '#7d8f84', '#cdd4d0']; @endphp
<x-crm.page title="Users" small="Who can sign in to Luminii">
    <section class="dsh-card dsh-money" aria-label="Who can sign in"><div class="dsh-view">
        <h1 class="dsh-money__say"><span>{{ $counts['on'] === 1 ? 'One person can sign in.' : "{$counts['on']} people can sign in." }}</span> <span data-b>{{ $never ? ($never === 1 ? 'One never has.' : "$never never have.") : 'All of them have.' }}</span></h1>
        <div class="dsh-decide"><p>Switch off anyone who has left.</p><a class="dsh-btn" href="{{ route('crm.users.create') }}">Add a user</a></div>
    </div></section>
    <section class="dsh-card dsh-leads"><header><h2>Roles</h2></header>@include('crm.dashboard.donut', ['big' => $counts['on'], 'small' => $counts['on'] === 1 ? 'user' : 'users', 'parts' => $roles->map(fn ($n, $r) => ['label' => $names[$r] ?? $r, 'value' => $n, 'text' => $n])->values()->map(fn ($p, $k) => $p + ['color' => $hues[$k] ?? '#cdd4d0'])->all()])</section>
    <section class="dsh-card lds" aria-label="User list">
        @include('crm.partials.list-bar', ['route' => 'crm.users.index', 'tabs' => ['' => 'All', 'on' => 'Can sign in', 'off' => 'Can’t sign in'], 'add' => ['Add a user', route('crm.users.create')], 'find' => 'Search name or email'])
        @if ($users->isEmpty())<p class="lds-empty">Nobody matches. <a href="{{ route('crm.users.index') }}">Show everyone</a></p>
        @else
            <table class="lds-table">
                <thead><tr><th>Name</th><th>Role</th><th class="is-extra">Status</th><th class="is-extra">Last signed in</th><th class="is-extra"><span class="lds-sr">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td class="lds-who"><span>@can('update', $u)<a href="{{ route('crm.users.edit', $u) }}">{{ $u->name }}</a>@else<b>{{ $u->name }}</b>@endcan<small>{{ $u->email }}</small></span></td>
                        <td>{{ $names[$u->role] ?? $u->role }}</td>
                        <td class="is-extra {{ $u->is_active ? '' : 'is-done' }}">{{ $u->is_active ? 'Can sign in' : 'Can’t sign in' }}</td>
                        <td class="is-extra">{{ $u->last_login_at ? ucfirst($u->last_login_at->diffForHumans()) : 'Never' }}</td>
                        <td class="is-extra lds-acts">@can('update', $u)<a class="lds-edit" href="{{ route('crm.users.edit', $u) }}">Edit</a>@endcan</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @include('crm.partials.list-foot', ['paginator' => $users])
        @endif
    </section>
</x-crm.page>
