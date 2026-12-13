<?php

declare(strict_types=1);

namespace App\Domains\Products\Services;

use Illuminate\Validation\ValidationException;

final class ProductReferenceValue
{
    /**
     * Normalize a strictly positive integer reference amount.
     *
     * All V1 units (kg, g, l, ml, u) use whole-number reference values.
     * The DECIMAL database representation is retained for compatibility only.
     */
    public static function normalize(mixed $value, string $unitCode, string $field = 'reference_value'): string
    {
        $raw = is_string($value) || is_int($value) || is_float($value) ? trim((string) $value) : '';

        if (! in_array($unitCode, ['kg', 'g', 'l', 'ml', 'u'], true)) {
            throw ValidationException::withMessages([
                $field => ['L’unité sélectionnée ne permet pas de définir cette valeur de référence.'],
            ]);
        }

        if (! preg_match('/^[0-9]{1,9}$/', $raw) || (int) $raw <= 0) {
            throw ValidationException::withMessages([
                $field => ['La valeur de référence doit être un nombre entier strictement positif (sans décimales).'],
            ]);
        }

        return ((string) (int) $raw).'.000';
    }
}
