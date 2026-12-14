<?php

namespace App\Policies;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Models\User;

/**
 * Короткие ссылки управляются только администратором.
 */
class ShortLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user, Poll $poll): bool
    {
        return $user->isAdmin() && ! $poll->trashed();
    }

    public function update(User $user, ShortLink $shortLink): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, ShortLink $shortLink): bool
    {
        return $user->isAdmin();
    }
}
