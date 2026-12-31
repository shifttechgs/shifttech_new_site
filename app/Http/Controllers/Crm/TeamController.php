<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Mail\TeamMemberInvite;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    use HasPerPageSelector;

    public function index(Request $request)
    {
        $all = TeamMember::with('user')->get()->sortBy(fn ($m) => [! $m->is_active, mb_strtolower($m->user?->name ?? '')]);
        $status = in_array($request->get('status'), ['on', 'off'], true) ? $request->get('status') : '';
        $find = mb_strtolower(trim((string) $request->get('q')));
        $list = $all->when($status !== '', fn ($c) => $c->where('is_active', $status === 'on'))
            ->when($find !== '', fn ($c) => $c->filter(fn ($m) => str_contains(mb_strtolower("{$m->user?->name} {$m->user?->email} {$m->job_title}"), $find)));

        return view('crm.team.index', [
            'members' => $this->pageOf($list->values(), $request),
            'status'  => $status,
            'counts'  => ['' => $all->count(), 'on' => $all->where('is_active', true)->count(), 'off' => $all->where('is_active', false)->count()],
            'roles'   => $all->where('is_active', true)->countBy('role')->sortDesc(),
        ]);
    }

    public function create()
    {
        return view('crm.team.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|unique:users,email',
            'role'      => 'required|in:Admin,SalesRep,Technician,Engineer,Accountant,Support',
            'job_title' => 'nullable|string|max:255',
            'phone'     => 'nullable|string|max:30',
        ]);

        $tempPassword = Str::random(12);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($tempPassword),
            'role'      => $data['role'],
            'phone'     => $data['phone'] ?? null,
            'is_active' => true,
        ]);

        $member = TeamMember::create([
            'user_id'    => $user->id,
            'role'       => $data['role'],
            'job_title'  => $data['job_title'] ?? null,
            'phone'      => $data['phone'] ?? null,
            'is_active'  => true,
            'invited_at' => now(),
        ]);

        return $this->invite($user, $tempPassword)
            ? redirect()->route('crm.team.index')->with('success', "Invite sent to {$user->email}.")
            : redirect()->route('crm.team.index')->with('error', "{$user->name} was added, but the email didn’t go out. Use New invite to try again.");
    }

    public function edit(TeamMember $teamMember)
    {
        $teamMember->load('user');
        return view('crm.team.edit', compact('teamMember'));
    }

    public function update(Request $request, TeamMember $teamMember)
    {
        $user = $teamMember->user;
        $me = $user && $user->is($request->user());   // nobody changes their own role or switches themselves off
        $keepRole = $me || $user?->isSuperAdmin();
        $data = $request->validate([
            'role'      => $keepRole ? 'nullable' : 'required|in:Admin,SalesRep,Technician,Engineer,Accountant,Support',
            'job_title' => 'nullable|string|max:255',
            'phone'     => 'nullable|string|max:30',
            'is_active' => 'boolean',
        ]);

        $access = ['is_active' => $me || $request->boolean('is_active')] + ($keepRole ? [] : ['role' => $data['role']]);
        $teamMember->update($access + Arr::only($data, ['job_title', 'phone']));
        $user?->update($access);

        return redirect()->route('crm.team.index')->with('success', 'Changes saved.');
    }

    public function destroy(TeamMember $teamMember)
    {
        $teamMember->update(['is_active' => false]);
        $teamMember->user?->update(['is_active' => false]);
        return redirect()->route('crm.team.index')->with('success', 'They can no longer sign in.');
    }

    /** Sends a new temporary password. The old one keeps working if the email can't go out. */
    public function resendInvite(TeamMember $teamMember)
    {
        $user = $teamMember->user;
        if (! $user) {
            return back()->with('error', 'This person no longer has an account.');
        }
        $tempPassword = Str::random(12);
        if (! $this->invite($user, $tempPassword)) {
            return back()->with('error', 'The email didn’t go out. Their password hasn’t changed.');
        }
        $user->update(['password' => Hash::make($tempPassword)]);
        $teamMember->update(['invited_at' => now()]);

        return back()->with('success', "New invite sent to {$user->email}.");
    }

    private function invite(User $user, string $password): bool
    {
        try {
            Mail::to($user->email)->send(new TeamMemberInvite(
                inviteeName: $user->name,
                businessName: \App\Models\BusinessSetup::first()?->business_name ?: config('app.name'),
                role: User::ROLES[$user->role] ?? $user->role,
                tempPassword: $password,
                loginUrl: url('/useluminii/login'),
            ));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }
}
