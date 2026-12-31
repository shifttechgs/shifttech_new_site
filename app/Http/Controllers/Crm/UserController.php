<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use HasPerPageSelector;

    public function index(Request $request)
    {
        $all = User::orderBy('name')->get();
        $status = in_array($request->get('status'), ['on', 'off'], true) ? $request->get('status') : '';
        $find = mb_strtolower(trim((string) $request->get('q')));
        $list = $all->when($status !== '', fn ($c) => $c->where('is_active', $status === 'on'))
            ->when($find !== '', fn ($c) => $c->filter(fn ($u) => str_contains(mb_strtolower("{$u->name} {$u->email}"), $find)));

        return view('crm.users.index', [
            'users'  => $this->pageOf($list->values(), $request),
            'status' => $status,
            'counts' => ['' => $all->count(), 'on' => $all->where('is_active', true)->count(), 'off' => $all->where('is_active', false)->count()],
            'roles'  => $all->where('is_active', true)->countBy('role')->sortDesc(),
            'never'  => $all->where('is_active', true)->whereNull('last_login_at')->count(),
        ]);
    }

    public function create()
    {
        return view('crm.users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'     => ['required', Rule::in(array_keys($request->user()->assignableRoles()))],
            'is_active'=> 'boolean',
        ]);

        User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'role'      => $data['role'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('crm.users.index')->with('success', 'User added.');
    }

    public function edit(User $user)
    {
        return view('crm.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $me = $user->is($request->user());   // nobody changes their own role or switches themselves off
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role'     => $me ? 'nullable' : ['required', Rule::in(array_keys($request->user()->assignableRoles()))],
            'is_active'=> 'boolean',
        ]);

        $update = [
            'name'      => $data['name'],
            'email'     => $data['email'],
            'role'      => $me ? $user->role : $data['role'],
            'is_active' => $me || $request->boolean('is_active'),
        ];

        if (!empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }

        $user->update($update);
        $this->syncTeam($user);

        return redirect()->route('crm.users.index')->with('success', 'Changes saved.');
    }

    public function show(User $user)
    {
        return redirect()->route('crm.users.edit', $user);
    }

    public function destroy(User $user)
    {
        $user->update(['is_active' => false]);
        $this->syncTeam($user);

        return redirect()->route('crm.users.index')->with('success', 'They can no longer sign in.');
    }

    /** The Team page shows the same access. It has no Super Admin role, so that one is left as it was. */
    private function syncTeam(User $user): void
    {
        TeamMember::where('user_id', $user->id)->update(
            ['is_active' => $user->is_active] + ($user->isSuperAdmin() ? [] : ['role' => $user->role])
        );
    }
}
