<?php

declare(strict_types=1);

/**
 * Format every MAHLINE monetary amount consistently for user-facing screens.
 * Persisted/calculated values remain unchanged; this helper only formats output.
 */
if (! function_exists('mahline_money')) {
    function mahline_money(mixed $amount, string $currency = 'MAD'): string
    {
        return number_format((float) $amount, 2, '.', ',').' '.strtoupper($currency);
    }
}
