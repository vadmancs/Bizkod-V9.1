<?php

namespace App\Support;

class Money
{
    /** Format an amount stored in cents, e.g. 2500 → "€25". */
    public static function format(int $cents): string
    {
        $value = $cents / 100;

        return '€'.(fmod($value, 1.0) === 0.0 ? number_format($value) : number_format($value, 2));
    }
}
