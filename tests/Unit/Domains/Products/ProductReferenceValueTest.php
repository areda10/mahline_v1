<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Products;

use App\Domains\Products\Services\ProductReferenceValue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ProductReferenceValueTest extends TestCase
{
    public function test_all_supported_units_accept_positive_integer_reference_values(): void
    {
        foreach (['kg', 'g', 'l', 'ml', 'u'] as $unit) {
            self::assertSame('250.000', ProductReferenceValue::normalize('250', $unit));
        }
    }

    public function test_gram_and_millilitre_units_accept_up_to_three_decimal_places(): void
    {
        self::assertSame('0.500', ProductReferenceValue::normalize('0.5', 'g'));
        self::assertSame('125.250', ProductReferenceValue::normalize('125.25', 'ml'));
        self::assertSame('1.000', ProductReferenceValue::normalize('1.000', 'g'));
    }

    public function test_kilogram_litre_and_piece_units_reject_fractional_reference_values(): void
    {
        foreach (['kg', 'l', 'u'] as $unit) {
            try {
                ProductReferenceValue::normalize('1.5', $unit);
                self::fail('A fractional reference value should be rejected for '.$unit.'.');
            } catch (ValidationException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_gram_and_millilitre_units_reject_more_than_three_decimal_places(): void
    {
        foreach (['g', 'ml'] as $unit) {
            try {
                ProductReferenceValue::normalize('1.1234', $unit);
                self::fail('More than three decimal places should be rejected for '.$unit.'.');
            } catch (ValidationException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_zero_negative_values_and_unknown_units_are_rejected(): void
    {
        foreach (['0', '-1', '0.000'] as $value) {
            try {
                ProductReferenceValue::normalize($value, 'g');
                self::fail('Invalid reference value was accepted.');
            } catch (ValidationException) {
                self::assertTrue(true);
            }
        }

        try {
            ProductReferenceValue::normalize('1', 'unknown');
            self::fail('Unknown units must be rejected.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
    }
}
