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
 * Format commercial quantities as whole numbers for every V1 unit.
 *
 * Legacy fractional values are returned unchanged so they remain visible
 * for investigation instead of being silently rounded in screens or PDFs.
 */
if (! function_exists('mahline_quantity')) {
    function mahline_quantity(mixed $value, ?string $unit, ?string $locale = null): string
    {
        $raw = trim((string) $value);
        $number = filter_var($raw, FILTER_VALIDATE_FLOAT);

        if ($number === false || ! is_finite((float) $number) || floor((float) $number) !== (float) $number) {
            return $raw;
        }

        return mahline_number((string) (int) $number, 0, $locale);
    }
}
