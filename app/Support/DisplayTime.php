<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * В БД время хранится в UTC, в интерфейсе — в часовом поясе варианта (Asia/Bishkek).
 */
final class DisplayTime
{
    public static function timezone(): string
    {
        return (string) config('polls.display_timezone');
    }

    public static function format(?CarbonInterface $moment, string $format = 'd.m.Y H:i'): string
    {
        return $moment === null ? '—' : $moment->copy()->setTimezone(self::timezone())->format($format);
    }

    /**
     * Значение для <input type="datetime-local"> в часовом поясе варианта.
     */
    public static function toInput(?CarbonInterface $moment): string
    {
        return $moment === null ? '' : $moment->copy()->setTimezone(self::timezone())->format('Y-m-d\TH:i');
    }

    /**
     * Дата/время, введённые пользователем в часовом поясе варианта, переводятся в UTC.
     */
    public static function fromInput(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value, self::timezone())->utc();
    }
}
