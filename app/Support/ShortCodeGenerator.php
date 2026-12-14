<?php

namespace App\Support;

/**
 * Генератор кода короткой ссылки (вариант 7: 12 символов из [a-f0-9]).
 *
 * Использует random_int — криптографически стойкий генератор (CSPRNG),
 * поэтому коды нельзя предсказать по ранее выданным.
 */
class ShortCodeGenerator
{
    public function generate(): string
    {
        $alphabet = (string) config('polls.short_link.alphabet');
        $length = (int) config('polls.short_link.length');
        $lastIndex = strlen($alphabet) - 1;

        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, $lastIndex)];
        }

        return $code;
    }
}
