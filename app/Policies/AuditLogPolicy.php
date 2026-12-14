<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Журнал доступен администратору и аналитику только для чтения.
 * Изменять и удалять записи журнала не может никто.
 */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAnalyst();
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
