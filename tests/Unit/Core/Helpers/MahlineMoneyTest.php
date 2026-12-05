<?php

declare(strict_types=1);

namespace Tests\\Unit\\Core\\Helpers;

use Tests\\TestCase;

final class MahlineMoneyTest extends TestCase
{
    public function test_money_uses_two_decimal_places_and_standard_currency_code(): void
    {
        self::assertSame('20.00 MAD', mahline_money('20', 'MAD', 'en'));
        self::assertSame('20.50 MAD', mahline_money('20.5', 'mad', 'en'));
        self::assertSame('1,234.56 DH', mahline_money('1234.56', 'dh', 'en'));
    }

    public function test_money_uses_french_decimal_separator_when_french_locale_is_requested(): void
    {
        self::assertSame('20,00 MAD', mahline_money('20', 'MAD', 'fr'));
    }
}
