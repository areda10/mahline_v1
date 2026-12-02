<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Helpers;

use PHPUnit\Framework\TestCase;

final class MahlineMoneyTest extends TestCase
{
    public function test_money_uses_two_decimal_places_and_standard_currency_code(): void
    {
        self::assertSame('20.00 MAD', mahline_money('20'));
        self::assertSame('20.50 MAD', mahline_money('20.5', 'mad'));
        self::assertSame('1,234.56 DH', mahline_money('1234.56', 'dh'));
    }
}
