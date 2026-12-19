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

    public function test_tax_and_personnel_accounts_are_exact_and_model_specific(): void
    {
        $balances = [
            '6161' => '10.00',
            '6165' => '20.00',
            '6167' => '3.00',
            '6168' => '4.00',
            '6169' => '900.00', // Not a listed PCSC posting account.
            '6171' => '100.00',
            '6174' => '20.00',
            '6176' => '5.00',
            '6177' => '700.00', // Present in simplified Titre IV, not normal.
            '6178' => '2.00',
            '6179' => '800.00', // Not a listed PCSC posting account.
        ];

        $normal = $this->calculator()->calculateEbeIbe('normal', '1000.00', $balances);
        $simplified = $this->calculator()->calculateEbeIbe('simplified', '1000.00', $balances);

        self::assertSame('37.00', $normal['taxes']);
        self::assertSame('127.00', $normal['personnel_expenses']);
        self::assertSame('836.00', $normal['ebe_ibe']);

        self::assertSame('37.00', $simplified['taxes']);
        self::assertSame('827.00', $simplified['personnel_expenses']);
        self::assertSame('136.00', $simplified['ebe_ibe']);
    }

    public function test_explicit_debit_credit_balances_net_using_account_natural_direction(): void
    {
        $result = $this->calculator()->calculateEbeIbe('normal', '1000.00', [
            '7161' => ['debit' => '20.00', 'credit' => '100.00'],
            '7168' => ['debit' => '5.00', 'credit' => '15.00'],
            '6161' => ['debit' => '50.00', 'credit' => '10.00'],
            '6165' => ['debit' => '8.00', 'credit' => '18.00'],
            '6171' => ['debit' => '200.00', 'credit' => '25.00'],
            '6174' => ['debit' => '10.00', 'credit' => '30.00'],
        ]);

        self::assertSame('90.00', $result['operating_subsidies']);
        self::assertSame('30.00', $result['taxes']);
        self::assertSame('155.00', $result['personnel_expenses']);
        self::assertSame('905.00', $result['ebe_ibe']);
    }

    public function test_explicit_credit_balance_on_expense_reduces_ebe_deduction(): void
    {
        $result = $this->calculator()->calculateEbeIbe('normal', '500.00', [
            '6161' => ['debit' => '0.00', 'credit' => '12.50'],
            '6171' => ['debit' => '0.00', 'credit' => '7.25'],
            '7161' => ['debit' => '0.00', 'credit' => '20.00'],
        ]);

        self::assertSame('-12.50', $result['taxes']);
        self::assertSame('-7.25', $result['personnel_expenses']);
        self::assertSame('539.75', $result['ebe_ibe']);
    }

    public function test_negative_value_added_is_supported_in_ebe_ibe_calculation(): void
    {
        $result = $this->calculator()->calculateEbeIbe('normal', '-125.50', [
            '7161' => '10.00',
            '6161' => '5.00',
            '6171' => '20.00',
        ]);

        self::assertSame('-125.50', $result['value_added']);
        self::assertSame('-140.50', $result['ebe_ibe']);
    }

    public function test_normal_model_aggregates_detailed_tax_and_personnel_accounts(): void
    {
        $result = $this->calculator()->calculateEbeIbe('normal', '1000.00', [
            '71612' => '20.00',
            '71613' => '10.00',
            '61611' => '5.00',
            '61515' => '3.00',
            '61615' => '900.00',
            '61711' => '100.00',
            '61715' => '25.00',
            '61741' => '15.00',
            '61768' => '5.00',
        ]);

        self::assertSame('30.00', $result['operating_subsidies']);
        self::assertSame('8.00', $result['taxes']);
        self::assertSame('145.00', $result['personnel_expenses']);
        self::assertSame('877.00', $result['ebe_ibe']);
    }

    public function test_normal_model_includes_literal_pcsc_61515_but_not_cgnc_crosswalk_61615(): void
    {
        $result = $this->calculator()->calculateEbeIbe('normal', '100.00', [
            '61515' => '3.00',
            '61615' => '900.00',
        ]);

        self::assertSame('3.00', $result['taxes']);
        self::assertSame('97.00', $result['ebe_ibe']);
    }

    public function test_normal_model_rejects_parent_6161_and_literal_child_61515_together(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('parent account 6161 and descendant 61515');

        $this->calculator()->calculateEbeIbe('normal', '100.00', [
            '6161' => '10.00',
            '61515' => '3.00',
        ]);
    }

    public function test_simplified_model_does_not_import_normal_only_pcsc_61515(): void
    {
        $result = $this->calculator()->calculateEbeIbe('simplified', '100.00', [
            '61515' => '900.00',
            '6161' => '2.00',
        ]);

        self::assertSame('2.00', $result['taxes']);
        self::assertSame('98.00', $result['ebe_ibe']);
    }

    public function test_negative_debit_or_credit_input_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator()->calculateEbeIbe('normal', '100.00', [
            '6161' => ['debit' => '-1.00', 'credit' => '0.00'],
        ]);
    }

    public function test_rejects_unknown_model_and_float_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator()->calculateEbeIbe('other', '100.00', []);
    }

    public function test_rejects_unlisted_descendant_even_when_its_prefix_is_valid(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown or non-posting PCSC account for the normal model: 61619');

        $this->calculator()->calculateEbeIbe('normal', '100.00', [
            '61619' => '3.00',
        ]);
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
