<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Products;

use App\Domains\Products\Services\ProductReferenceValue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

final class ProductReferenceValueTest extends \\Tests\\TestCase
{
    public function test_gram_and_millilitre_reference_values_accept_up_to_three_decimals(): void
    {
        self::assertSame('500.500', ProductReferenceValue::normalize('500.5', 'g'));
        self::assertSame('250.125', ProductReferenceValue::normalize('250.125', 'ml'));
    }

    public function test_kilogram_litre_and_unit_reference_values_are_whole_numbers(): void
    {
        self::assertSame('2.000', ProductReferenceValue::normalize('2', 'kg'));
        self::assertSame('1.000', ProductReferenceValue::normalize('1.000', 'kg'));
        self::assertSame('1.000', ProductReferenceValue::normalize('1', 'l'));
        self::assertSame('6.000', ProductReferenceValue::normalize('6', 'u'));
    }

    public function test_fractional_reference_value_is_rejected_for_kg_l_and_u(): void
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

    public function test_zero_and_more_than_three_decimals_are_rejected(): void
    {
        foreach ([['0', 'g'], ['1.2345', 'ml']] as [$value, $unit]) {
            try {
                ProductReferenceValue::normalize($value, $unit);
                self::fail('Invalid reference value was accepted.');
            } catch (ValidationException) {
                self::assertTrue(true);
            }
        }
    }
}
