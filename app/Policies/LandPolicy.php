<?php

namespace App\Policies;

use App\Models\Land;
use App\Models\User;

class LandPolicy
{
    /**
     * Grant administrators full access to all land abilities.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view the land.
     */
    public function view(User $user, Land $land): bool
    {
        return (int) $land->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can update the land.
     */
    public function update(User $user, Land $land): bool
    {
        return (int) $land->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can delete the land.
     */
    public function delete(User $user, Land $land): bool
    {
        return (int) $land->user_id === (int) $user->id;
    }
}
