<?php

namespace App\Support;

final class Plural
{
    /** Українська множина: Plural::uk(3, ['клас', 'класи', 'класів']) → «класи» */
    public static function uk(int $n, array $forms): string
    {
        $n = abs($n) % 100;
        $n1 = $n % 10;
        if ($n > 10 && $n < 20) {
            return $forms[2];
        }
        if ($n1 > 1 && $n1 < 5) {
            return $forms[1];
        }
        if ($n1 === 1) {
            return $forms[0];
        }

        return $forms[2];
    }
}
