<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Gestionar usuarios y roles: solo administrador. */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function toggleActivo(User $user, User $model): bool
    {
        return $user->isAdmin();
    }
}
