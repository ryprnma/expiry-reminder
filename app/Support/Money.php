<?php

namespace App\Support;

class Money
{
    /**
     * Format an amount such as "USD 1,250.50"; whole amounts have no decimals.
     */
    public static function format(?string $currency, string $amount): string
    {
        $formatted = number_format((float) $amount, 2);

        return trim($currency.' '.preg_replace('/\.00$/', '', $formatted));
    }

    /**
     * Add decimal amounts in whole cents to avoid floating-point drift.
     *
     * @param  iterable<string>  $amounts
     */
    public static function sum(iterable $amounts): string
    {
        $cents = 0;

        foreach ($amounts as $amount) {
            $cents += (int) round((float) $amount * 100);
        }

        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
