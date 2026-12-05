<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Helpers;

use Tests\TestCase;

final class MahlineQuantityTest extends TestCase
{
    public function test_kilograms_and_litres_display_three_decimal_places(): void
    {
        foreach (['kg', 'l', 'L'] as $unit) {
            self::assertSame('1.250', mahline_quantity('1.25', $unit, 'en'));
            self::assertSame('0.005', mahline_quantity('0.005', $unit, 'en'));
        }
    }

    public function test_grams_millilitres_and_pieces_display_as_integers(): void
    {
        foreach (['g', 'ml', 'u'] as $unit) {
            self::assertSame('1', mahline_quantity('1.000', $unit, 'en'));
            self::assertSame('250', mahline_quantity('250.000', $unit, 'en'));
        }
    }

    public function test_unknown_unit_defaults_to_integer_display(): void
    {
        self::assertSame('12', mahline_quantity('12.000', null, 'en'));
    }
}
