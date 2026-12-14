<?php

namespace App\Policies;

use App\Models\PollResponse;
use App\Models\User;

class PollResponsePolicy
{
    /**
     * Пометить прохождение как «исключённое» или снять отметку.
     */
    public function toggleExcluded(User $user, PollResponse $response): bool
    {
        return $user->isAdmin();
    }
}
