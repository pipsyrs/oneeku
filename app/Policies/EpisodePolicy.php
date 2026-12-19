<?php

namespace App\Policies;

use App\Models\Episode;
use App\Models\User;

class EpisodePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    /** Adds, updates and deletes episodes to match their playlists. */
    public function sync(User $user): bool
    {
        return true;
    }

    public function update(User $user, Episode $episode): bool
    {
        return true;
    }

    public function delete(User $user, Episode $episode): bool
    {
        return true;
    }
}
