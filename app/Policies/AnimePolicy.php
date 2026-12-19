<?php

namespace App\Policies;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AnimePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Visitors only see published titles; drafts look like a 404. */
    public function view(?User $user, Anime $anime): Response
    {
        return $anime->is_published || $user ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Anime $anime): bool
    {
        return true;
    }

    public function delete(User $user, Anime $anime): bool
    {
        return $user->isSuperadmin();
    }
}
