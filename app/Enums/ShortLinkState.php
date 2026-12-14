<?php

namespace App\Enums;

/**
 * Состояние короткой ссылки для отображения в списке.
 */
enum ShortLinkState: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Expired = 'expired';
    case LimitReached = 'limit_reached';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'активна',
            self::Inactive => 'неактивна',
            self::Expired => 'истёк срок',
            self::LimitReached => 'лимит исчерпан',
        };
    }
}
