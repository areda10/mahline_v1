<?php

declare(strict_types=1);

/**
 * Format user-facing monetary amounts using the active MAHLINE locale.
 * This helper never changes persisted values or performs currency conversion.
 */
if (! function_exists('mahline_money')) {
    function mahline_money(mixed $amount, string $currency = 'MAD', ?string $locale = null): string
    {
        $locale = $locale ?? (string) app()->getLocale();
        $number = (float) $amount;

        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter(match ($locale) {
                'ar' => 'ar_MA',
                'en' => 'en_MA',
                default => 'fr_MA',
            }, NumberFormatter::DECIMAL);
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 2);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);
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

if (! function_exists('mahline_number')) {
    function mahline_number(mixed $value, int $decimals = 0, ?string $locale = null): string
    {
        $locale = $locale ?? (string) app()->getLocale();
        $number = (float) $value;

        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter(match ($locale) {
                'ar' => 'ar_MA',
                'en' => 'en_MA',
                default => 'fr_MA',
            }, NumberFormatter::DECIMAL);
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, max(0, $decimals));
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, max(0, $decimals));
            $formatted = $formatter->format($number);
        } else {
            $formatted = match ($locale) {
                'fr' => number_format($number, max(0, $decimals), ',', "\u{202F}"),
                default => number_format($number, max(0, $decimals), '.', ','),
            };
        }

        return $formatted === false ? number_format($number, max(0, $decimals), '.', ',') : $formatted;
    }
}

/**
 * Format commercial quantities consistently across screens and generated documents.
 * Mass and liquid units always display three decimal places; piece counts stay integers.
 */
if (! function_exists('mahline_quantity')) {
    function mahline_quantity(mixed $value, ?string $unit, ?string $locale = null): string
    {
        $normalizedUnit = strtolower(trim((string) $unit));
        $decimals = in_array($normalizedUnit, ['kg', 'g', 'l', 'ml'], true) ? 3 : 0;

        return mahline_number($value, $decimals, $locale);
    }
}
