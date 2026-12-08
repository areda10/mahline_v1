<?php

declare(strict_types=1);

namespace App\Domains\Products\Services;

use Illuminate\Validation\ValidationException;

final class ProductReferenceValue
{
    /**
     * Normalize the commercial content of one piece.
     *
     * Gram and millilitre references may use up to three decimal places.
     * Kilogram, litre and unit references must remain whole numbers.
     * Inventory and cart quantities are independent and always count pieces.
     */
    public static function normalize(mixed $value, string $unitCode, string $field = 'reference_value'): string
    {
        $raw = is_string($value) || is_int($value) || is_float($value) ? trim((string) $value) : '';

        if (! in_array($unitCode, ['kg', 'g', 'l', 'ml', 'u'], true)) {
            throw ValidationException::withMessages([
                $field => ['L’unité sélectionnée ne permet pas de définir cette valeur de référence.'],
            ]);
        }

        $allowsDecimals = in_array($unitCode, ['g', 'ml'], true);

        if ($allowsDecimals) {
            if (! preg_match('/^([0-9]{1,9})(?:\.([0-9]{1,3}))?$/', $raw, $matches)) {
                throw ValidationException::withMessages([
                    $field => ['La valeur de référence pour g et ml doit être positive et comporter au maximum trois décimales.'],
                ]);
            }

            $whole = ltrim($matches[1], '0');
            $whole = $whole === '' ? '0' : $whole;
            $fraction = str_pad($matches[2] ?? '', 3, '0');
            if ($whole === '0' && trim($fraction, '0') === '') {
                throw ValidationException::withMessages([
                    $field => ['La valeur de référence doit être strictement positive.'],
                ]);
            }

            return $whole.'.'.$fraction;
        }

        if (! preg_match('/^[0-9]{1,9}$/', $raw) || (int) $raw <= 0) {
            throw ValidationException::withMessages([
                $field => ['La valeur de référence doit être un nombre entier strictement positif pour kg, L et u.'],
            ]);
        }

        return ((string) (int) $raw).'.000';
    }
}
