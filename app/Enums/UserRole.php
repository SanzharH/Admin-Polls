<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Analyst = 'analyst';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Администратор',
            self::Analyst => 'Аналитик',
            self::System => 'Система',
        };
    }
}
