<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Accounting;

use App\Domains\Accounting\Services\PcscCpcAccountMapper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PcscCpcAccountMapperTest extends TestCase
{
    private function mapper(): PcscCpcAccountMapper
    {
        return new PcscCpcAccountMapper;
    }

    public function test_aggregates_trial_balance_by_explicit_rubric_and_normal_side(): void
    {
        $result = $this->mapper()->map('pcsc-cpc-map-v1', [
            ['account_code' => '7111', 'debit' => '0.00', 'credit' => '1200.00', 'normal_balance' => 'credit'],
            ['account_code' => '7118', 'debit' => '10.00', 'credit' => '0.00', 'normal_balance' => 'credit'],
            ['account_code' => '6111', 'debit' => '800.00', 'credit' => '0.00', 'normal_balance' => 'debit'],
            ['account_code' => '2311', 'debit' => '500.00', 'credit' => '0.00', 'normal_balance' => 'debit'],
        ], [
            ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ['account_code' => '7118', 'rubric' => 'operating_products_71'],
            ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
        ]);

        self::assertSame('pcsc-cpc-map-v1', $result['mapping_version']);
        self::assertSame([
            'operating_expenses_61' => '800.00',
            'operating_products_71' => '1190.00',
        ], $result['rubric_balances']);
        self::assertSame(['6111', '7111', '7118'], $result['mapped_account_codes']);
        self::assertSame('explicit_versioned_account_mapping', $result['source']);
        self::assertFalse($result['posting_performed']);
    }

    public function test_rejects_unmapped_class_six_or_seven_account_instead_of_silently_omitting_it(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CPC mapping is missing for class 6/7 account 7129');

        $this->mapper()->map('v1', [
            ['account_code' => '7129', 'debit' => '0.00', 'credit' => '25.00', 'normal_balance' => 'credit'],
        ], []);
    }

    public function test_rejects_duplicate_account_mapping_and_unknown_rubric(): void
    {
        try {
            $this->mapper()->map('v1', [], [
                ['account_code' => '7111', 'rubric' => 'operating_products_71'],
                ['account_code' => '7111', 'rubric' => 'financial_products_73'],
            ]);
            self::fail('Duplicate mappings must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Account 7111 has more than one CPC mapping.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->mapper()->map('v1', [], [
            ['account_code' => '7111', 'rubric' => 'operating_products'],
        ]);
    }

    public function test_rejects_duplicate_trial_balance_accounts_and_invalid_natural_side(): void
    {
        $mapping = [['account_code' => '7111', 'rubric' => 'operating_products_71']];
        $balance = ['account_code' => '7111', 'debit' => '0.00', 'credit' => '10.00', 'normal_balance' => 'credit'];

        try {
            $this->mapper()->map('v1', [$balance, $balance], $mapping);
            self::fail('Duplicate trial balance account codes must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Duplicate trial-balance account code: 7111.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->mapper()->map('v1', [
            ['account_code' => '7111', 'debit' => '0.00', 'credit' => '10.00', 'normal_balance' => 'mixed'],
        ], $mapping);
    }

    public function test_rejects_invalid_amounts_and_missing_mapping_version(): void
    {
        try {
            $this->mapper()->map('', [], []);
            self::fail('A mapping version is mandatory.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('A reviewed CPC mapping version is required.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->mapper()->map('v1', [
            ['account_code' => '7111', 'debit' => '10000000000000.00', 'credit' => '0.00', 'normal_balance' => 'credit'],
        ], [['account_code' => '7111', 'rubric' => 'operating_products_71']]);
    }
}
