<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can manage the system (access admin).
     *
     * @param User $user
     * @return bool
     */
    public function manage(User $user): bool
    {
        return $user->role === 'admin';
    }
}