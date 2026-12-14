<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Кто выполняет действие для журнала.
 *
 * В админ-панели это вошедший пользователь. Консольные команды (например,
 * автозакрытие опросов) явно выполняют код от имени пользователя «system» через actAs().
 * Без действующего лица (сидеры, анонимное прохождение опроса) запись в журнал не делается.
 */
class AuditContext
{
    private ?User $actor = null;

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function actAs(User $actor, callable $callback): mixed
    {
        $previous = $this->actor;
        $this->actor = $actor;

        try {
            return $callback();
        } finally {
            $this->actor = $previous;
        }
    }

    public function actor(): ?User
    {
        if ($this->actor !== null) {
            return $this->actor;
        }

        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /**
     * IP только для действий пользователя из веб-запроса; у действий от имени system его нет.
     */
    public function ipAddress(): ?string
    {
        return $this->actor === null ? request()->ip() : null;
    }
}
