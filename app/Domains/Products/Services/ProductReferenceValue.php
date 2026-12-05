<?php

declare(strict_types=1);

namespace App\Domains\Products\Services;

use Illuminate\Validation\ValidationException;

final class ProductReferenceValue
{
    /**
     * Normalize a positive reference amount to the database scale.
     *
     * kg, L and u accept whole numbers only. g and ml accept up to
     * three decimal places. This value describes one commercial item;
     * it is not a stock or cart quantity.
     */
    public static function normalize(mixed $value, string $unitCode, string $field = 'reference_value'): string
    {
        $raw = is_string($value) || is_int($value) || is_float($value) ? trim((string) $value) : '';

        if (! in_array($unitCode, ['kg', 'g', 'l', 'ml', 'u'], true)) {
            throw ValidationException::withMessages([
                $field => ['L’unité sélectionnée ne permet pas de définir cette valeur de référence.'],
            ]);
        }

        $pattern = in_array($unitCode, ['kg', 'l', 'u'], true)
            ? '/^[0-9]{1,9}(?:\\.0{1,3})?$/'
            : '/^[0-9]{1,9}(?:\.[0-9]{1,3})?$/';

        if (! preg_match($pattern, $raw)) {
            $message = in_array($unitCode, ['kg', 'l', 'u'], true)
                ? 'La valeur de référence doit être un nombre entier pour cette unité.'
                : 'La valeur de référence doit être positive et comporter au maximum trois décimales.';

            throw ValidationException::withMessages([$field => [$message]]);
        }

        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
        $fraction = str_pad($fraction, 3, '0');

        if ((int) $whole === 0 && (int) $fraction === 0) {
            throw ValidationException::withMessages([
                $field => ['La valeur de référence doit être strictement supérieure à zéro.'],
            ]);
        }

        return ((string) (int) $whole).'.'.$fraction;
    }
}
