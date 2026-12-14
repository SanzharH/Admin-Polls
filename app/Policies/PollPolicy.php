<?php

namespace App\Policies;

use App\Models\Poll;
use App\Models\User;

/**
 * Опросы: аналитик только просматривает опросы, ответы, статистику и выгружает CSV,
 * все изменяющие действия — только администратор.
 */
class PollPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function view(User $user, Poll $poll): bool
    {
        return $this->isStaff($user);
    }

    public function viewResponses(User $user, Poll $poll): bool
    {
        return $this->isStaff($user);
    }

    public function exportResponses(User $user, Poll $poll): bool
    {
        return $this->isStaff($user);
    }

    public function viewStats(User $user, Poll $poll): bool
    {
        return $this->isStaff($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Удалённый опрос доступен только для просмотра.
     */
    public function update(User $user, Poll $poll): bool
    {
        return $user->isAdmin() && ! $poll->trashed();
    }

    public function changeStatus(User $user, Poll $poll): bool
    {
        return $this->update($user, $poll);
    }

    /**
     * Копия удалённого опроса была бы его восстановлением — запрещено.
     */
    public function copy(User $user, Poll $poll): bool
    {
        return $user->isAdmin() && ! $poll->trashed();
    }

    public function delete(User $user, Poll $poll): bool
    {
        return $user->isAdmin() && ! $poll->trashed();
    }

    private function isStaff(User $user): bool
    {
        return $user->isAdmin() || $user->isAnalyst();
    }
}
