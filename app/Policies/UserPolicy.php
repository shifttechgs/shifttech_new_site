<?php

namespace App\Policies;

use App\Models\User;

/** Who may manage sign-ins. Laravel finds this by name, and the old /useluminii panel obeys it too. */
class UserPolicy
{
    public function viewAny(User $me): bool
    {
        return $me->is_active && $me->isAdmin();
    }

    public function view(User $me, User $user): bool
    {
        return $this->update($me, $user);
    }

    public function create(User $me): bool
    {
        return $this->viewAny($me);
    }

    /** Only a Super Admin may touch a Super Admin. */
    public function update(User $me, User $user): bool
    {
        return $this->viewAny($me) && ($me->isSuperAdmin() || ! $user->isSuperAdmin());
    }

    public function delete(User $me, User $user): bool
    {
        return $this->update($me, $user) && ! $me->is($user);
    }

    public function deleteAny(User $me): bool
    {
        return $this->viewAny($me);
    }
}
