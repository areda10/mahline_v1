<?php

declare(strict_types=1);

namespace Tests\\Unit\\Domains\\Accounting;

use App\\Domains\\Accounting\\Services\\PcscEsgCalculator;
use InvalidArgumentException;
use PHPUnit\\Framework\\TestCase;

final class PcscEsgCalculatorTest extends TestCase
{
    private function calculator(): PcscEsgCalculator
    {
        return new PcscEsgCalculator();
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

    public function test_simplified_model_uses_7108_and_five_digit_descendants_only(): void
    {
        $result = $this->calculator()->calculateEbeIbe('simplified', '1000.00', [
            '7108' => '100.00',
            '71081' => '25.50',
            '7106' => '999.00',
            '7161' => '888.00',
            '715' => '777.00',
            '6161' => '20.00',
            '6171' => '100.00',
        ]);

        self::assertSame('125.50', $result['operating_subsidies']);
        self::assertSame('880.50', $result['ebe_ibe']);
    }

    public function test_models_do_not_cross_apply_subsidy_accounts(): void
    {
        $normal = $this->calculator()->calculateEbeIbe('normal', '500.00', [
            '7161' => '40.00',
            '7108' => '90.00',
        ]);
        $simplified = $this->calculator()->calculateEbeIbe('simplified', '500.00', [
            '7161' => '40.00',
            '7108' => '90.00',
        ]);

        self::assertSame('40.00', $normal['operating_subsidies']);
        self::assertSame('90.00', $simplified['operating_subsidies']);
    }

    public function test_rejects_unknown_model_and_float_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculateEbeIbe('other', '100.00', []);
    }

    public function test_rejects_float_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculateEbeIbe('normal', '100.00', ['7161' => (string) 1.25]);
    }
}
