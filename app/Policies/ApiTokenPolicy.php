<?php

namespace App\Policies;

use App\Models\ApiToken;
use App\Models\User;

/**
 * Страница «API-токены» — только администратор.
 */
class ApiTokenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function revoke(User $user, ApiToken $token): bool
    {
        return $user->isAdmin();
    }
}
