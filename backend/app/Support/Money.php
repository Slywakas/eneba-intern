<?php

namespace App\Support;

final class Money
{
    /** For example "€1,041.80". */
    public static function format(int $cents): string
    {
        return '€'.number_format($cents / 100, 2);
    }
}
