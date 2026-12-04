<?php

declare(strict_types=1);

/**
 * Format user-facing monetary amounts using the active MAHLINE locale.
 * This helper never changes persisted values or performs currency conversion.
 */
if (! function_exists('mahline_money')) {
    function mahline_money(mixed $amount, string $currency = 'MAD'): string
    {
        $locale = (string) app()->getLocale();
        $number = (float) $amount;

        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter(match ($locale) {
                'ar' => 'ar_MA',
                'en' => 'en_MA',
                default => 'fr_MA',
            }, \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 2);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 2);
            $formatted = $formatter->format($number);
        } else {
            $formatted = match ($locale) {
                'fr' => number_format($number, 2, ',', "\u{202F}"),
                'ar' => number_format($number, 2, '.', ','),
                default => number_format($number, 2, '.', ','),
            };
        }

        return ($formatted === false ? number_format($number, 2, '.', ',') : $formatted).' '.strtoupper($currency);
    }
}
