<?php

namespace App\Policies;

use App\Models\TeamMember;
use App\Models\User;

/** A team member is a sign-in too, so the same rules apply as in UserPolicy. */
class TeamMemberPolicy
{
    public function __construct(private UserPolicy $users) {}

    public function viewAny(User $me): bool
    {
        return $this->users->viewAny($me);
    }

    public function view(User $me, TeamMember $member): bool
    {
        return $this->update($me, $member);
    }

    public function create(User $me): bool
    {
        return $this->users->create($me);
    }

    public function update(User $me, TeamMember $member): bool
    {
        return $member->user ? $this->users->update($me, $member->user) : $this->users->viewAny($me);
    }

    public function delete(User $me, TeamMember $member): bool
    {
        return $member->user ? $this->users->delete($me, $member->user) : $this->users->viewAny($me);
    }

    public function deleteAny(User $me): bool
    {
        return $this->users->viewAny($me);
    }
}
