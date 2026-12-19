<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscValueAddedCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscValueAddedCalculatorTest extends TestCase
{
    private function calculator(): PcscValueAddedCalculator
    {
        return new PcscValueAddedCalculator;
    }

    public function test_calculates_value_added_from_normal_model_leaf_balances(): void
    {
        $result = $this->calculator()->calculate('normal', [
            '7111' => ['debit' => '0.00', 'credit' => '1000.00'],
            '71243' => ['debit' => '0.00', 'credit' => '200.00'],
            '71321' => ['debit' => '0.00', 'credit' => '50.00'],
            '7142' => ['debit' => '0.00', 'credit' => '30.00'],
            '6111' => ['debit' => '300.00', 'credit' => '0.00'],
            '61211' => ['debit' => '100.00', 'credit' => '0.00'],
            '61315' => ['debit' => '20.00', 'credit' => '0.00'],
            '61455' => ['debit' => '10.00', 'credit' => '0.00'],
        ]);

        self::assertSame('1280.00', $result['operating_products']);
        self::assertSame('430.00', $result['operating_expenses']);
        self::assertSame('850.00', $result['value_added']);
    }

    public function test_simplified_model_uses_its_own_accounts_and_signed_natural_balances(): void
    {
        $result = $this->calculator()->calculate('simplified', [
            '7111' => '500.00',
            '7124' => '300.00',
            '7132' => '-20.00',
            '7141' => '40.00',
            '6111' => '100.00',
            '6124' => '50.00',
            '6137' => '10.00',
            '6149' => '5.00',
            '7123' => '9999.00',
        ]);

        self::assertSame('820.00', $result['operating_products']);
        self::assertSame('165.00', $result['operating_expenses']);
        self::assertSame('655.00', $result['value_added']);
    }

    public function test_rejects_non_postable_heading_balance_even_without_descendants(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown or non-posting PCSC account for the normal model: 611');

        $this->calculator()->calculate('normal', ['611' => '100.00']);
    }

    public function test_rejects_parent_and_descendant_balances_together(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('parent account 7121 and descendant 71211');

        $this->calculator()->calculate('normal', [
            '7121' => '100.00',
            '71211' => '20.00',
        ]);
    }

    public function test_rejects_invalid_model_and_malformed_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculate('other', []);
    }

    public function test_rejects_nonexistent_account_even_when_prefix_matches(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown or non-posting PCSC account for the normal model: 71199');

        $this->calculator()->calculate('normal', ['71199' => '100.00']);
    }

    public function test_rejects_normal_model_subdivision_not_present_in_simplified_catalogue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown or non-posting PCSC account for the simplified model: 71243');

        $this->calculator()->calculate('simplified', ['71243' => '100.00']);
    }
}
