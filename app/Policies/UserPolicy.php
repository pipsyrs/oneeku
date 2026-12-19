<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isSuperadmin();
    }

    /** Role and status of your own account stay locked so a superadmin always remains. */
    public function changeAccess(User $user, User $target): bool
    {
        return $user->isSuperadmin() && ! $user->is($target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->changeAccess($user, $target);
    }
}
