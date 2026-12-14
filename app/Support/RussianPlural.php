<?php

namespace App\Support;

/**
 * Склонение существительного после числа: 1 ответ, 3 ответа, 5 ответов, 21 ответ, 111 ответов.
 */
final class RussianPlural
{
    /**
     * @param  array{0: string, 1: string, 2: string}  $forms  [одна, две-четыре, пять]
     */
    public static function choose(int $number, array $forms): string
    {
        $abs = abs($number);
        $lastTwo = $abs % 100;
        $last = $abs % 10;

        if ($lastTwo >= 11 && $lastTwo <= 14) {
            return $forms[2];
        }

        return match (true) {
            $last === 1 => $forms[0],
            $last >= 2 && $last <= 4 => $forms[1],
            default => $forms[2],
        };
    }

    /**
     * Число вместе со словом: «21 ответ».
     *
     * @param  array{0: string, 1: string, 2: string}  $forms
     */
    public static function format(int $number, array $forms): string
    {
        return $number.' '.self::choose($number, $forms);
    }
}
