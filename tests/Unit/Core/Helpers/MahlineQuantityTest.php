<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Helpers;

use Tests\TestCase;

final class MahlineQuantityTest extends TestCase
{
    public function test_all_supported_units_display_integer_quantities(): void
    {
        foreach (['kg', 'g', 'l', 'ml', 'u', 'L'] as $unit) {
            self::assertSame('1', mahline_quantity('1.000', $unit, 'en'));
            self::assertSame('250', mahline_quantity('250.000', $unit, 'en'));
        }
    }

    public function test_legacy_fractional_values_remain_visible_without_rounding(): void
    {
        foreach (['kg', 'g', 'l', 'ml', 'u'] as $unit) {
            self::assertSame('1.250', mahline_quantity('1.250', $unit, 'en'));
        }
    }

    public function test_unknown_unit_defaults_to_integer_display(): void
    {
        self::assertSame('12', mahline_quantity('12.000', null, 'en'));
    }
}
