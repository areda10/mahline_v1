<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscEsgCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscEsgCalculatorTest extends TestCase
{
    private function calculator(): PcscEsgCalculator
    {
        return new PcscEsgCalculator;
    }

    public function test_normal_model_adds_7161_and_7168_and_excludes_715(): void
    {
        $result = $this->calculator()->calculateEbeIbe('normal', '1000.00', [
            '7161' => '120.00',
            '7168' => '30.50',
            '715' => '999.00',
            '6161' => '40.00',
            '6171' => '200.25',
        ]);

        self::assertSame('150.50', $result['operating_subsidies']);
        self::assertSame('40.00', $result['taxes']);
        self::assertSame('200.25', $result['personnel_expenses']);
        self::assertSame('910.25', $result['ebe_ibe']);
    }

    public function test_simplified_model_preserves_716_subsidies_and_excludes_718_other_products(): void
    {
        $result = $this->calculator()->calculateEbeIbe('simplified', '1000.00', [
            '7161' => '100.00',
            '7162' => '10.00',
            '7163' => '5.00',
            '7166' => '2.50',
            '7168' => '25.50',
            '7181' => '999.00',
            '7188' => '888.00',
            '715' => '777.00',
            '6161' => '20.00',
            '6171' => '100.00',
        ]);

        self::assertSame('143.00', $result['operating_subsidies']);
        self::assertSame('1023.00', $result['ebe_ibe']);
    }

    public function test_models_do_not_cross_apply_subsidy_accounts(): void
    {
        $normal = $this->calculator()->calculateEbeIbe('normal', '500.00', [
            '7161' => '40.00',
            '7162' => '70.00',
            '7168' => '90.00',
        ]);
        $simplified = $this->calculator()->calculateEbeIbe('simplified', '500.00', [
            '7161' => '40.00',
            '7162' => '70.00',
            '7163' => '5.00',
            '7166' => '2.00',
            '7168' => '90.00',
            '7181' => '900.00',
            '7108' => '999.00',
        ]);

        // Normal model: only 7161 and 7168 are eligible.
        self::assertSame('130.00', $normal['operating_subsidies']);

        // Simplified model: all detailed 716 subdivisions are eligible;
        // the 718 products and 7108 presentation aggregate are not posted.
        self::assertSame('207.00', $simplified['operating_subsidies']);
    }

    public function test_rejects_unknown_model_and_float_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculateEbeIbe('other', '100.00', []);
    }

    public function test_rejects_parent_and_descendant_subsidy_balances_together(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('parent account 7161 and descendant 71612');

        $this->calculator()->calculateEbeIbe('normal', '500.00', [
            '7161' => '100.00',
            '71612' => '40.00',
        ]);
    }

    public function test_sums_subdivision_balances_when_parent_balance_is_absent(): void
    {
        $result = $this->calculator()->calculateEbeIbe('normal', '500.00', [
            '71612' => '40.00',
            '71613' => '25.00',
            '71618' => '15.00',
            '7168' => '20.00',
        ]);

        self::assertSame('100.00', $result['operating_subsidies']);
    }

    public function test_rejects_float_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculateEbeIbe('normal', '100.00', ['7161' => 1.25]);
    }
}
