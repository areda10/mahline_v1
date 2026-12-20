<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

use InvalidArgumentException;

/**
 * Converts one balanced closing trial-balance snapshot into the six
 * explicitly mapped PCSC functional masses. No account-prefix inference.
 */
final class PcscFinancingBalanceMapper
{
    private const MASS_SIDES = [
        'permanent_financing' => 'credit',
        'fixed_assets' => 'debit',
        'current_assets_excluding_treasury' => 'debit',
        'current_liabilities_excluding_treasury' => 'credit',
        'treasury_assets' => 'debit',
        'treasury_liabilities' => 'credit',
    ];

    /**
     * @param list<array<string,mixed>> $accountBalances
     * @param list<array{account_code:string,mass:string,balance_side:string}> $accountMappings
     * @return array{mapping_version:string,masses:array<string,string>,mapped_account_codes:list<string>,source:string}
     */
    public function map(string $mappingVersion, array $accountBalances, array $accountMappings): array
    {
        if (trim($mappingVersion) === '') {
            throw new InvalidArgumentException('A financing mapping version identifier is required.');
        }

        $mappingByCode = [];
        foreach ($accountMappings as $mapping) {
            if (!is_array($mapping)
                || !isset($mapping['account_code'], $mapping['mass'], $mapping['balance_side'])
                || !is_string($mapping['account_code'])
                || !is_string($mapping['mass'])
                || !is_string($mapping['balance_side'])
                || preg_match('/\\A[1-5]\\d{2,7}\\z/', $mapping['account_code']) !== 1
                || !isset(self::MASS_SIDES[$mapping['mass']])
                || self::MASS_SIDES[$mapping['mass']] !== $mapping['balance_side']) {
                throw new InvalidArgumentException('Each financing account mapping must declare a valid class 1-5 account, functional mass and normal balance side.');
            }
            $code = $mapping['account_code'];
            if (isset($mappingByCode[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate financing mapping for account %s.', $code));
            }
            $mappingByCode[$code] = $mapping;
        }

        $totals = array_fill_keys(array_keys(self::MASS_SIDES), 0);
        $seen = [];
        foreach ($accountBalances as $balance) {
            if (!is_array($balance)
                || !isset($balance['account_code'], $balance['closing_debit'], $balance['closing_credit'])
                || !is_string($balance['account_code'])
                || preg_match('/\\A[1-5]\\d{2,7}\\z/', $balance['account_code']) !== 1) {
                throw new InvalidArgumentException('Each financing trial-balance row must identify a valid class 1-5 account.');
            }
            $code = $balance['account_code'];
            if (isset($seen[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate financing trial-balance row for account %s.', $code));
            }
            $seen[$code] = true;
            if (!isset($mappingByCode[$code])) {
                throw new InvalidArgumentException(sprintf('No approved financing mapping exists for account %s.', $code));
            }

            $debit = $this->toCents($balance['closing_debit'], $code);
            $credit = $this->toCents($balance['closing_credit'], $code);
            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0)) {
                throw new InvalidArgumentException(sprintf('Account %s has an invalid closing debit/credit position.', $code));
            }

            $mapping = $mappingByCode[$code];
            $net = $mapping['balance_side'] === 'debit' ? $debit - $credit : $credit - $debit;
            if ($net < 0) {
                throw new InvalidArgumentException(sprintf('Account %s has a closing balance opposite to its approved financing mass side; a reviewed reclassification is required.', $code));
            }
            $totals[$mapping['mass']] = $this->safeAdd($totals[$mapping['mass']], $net);
        }

        if ($seen === []) {
            throw new InvalidArgumentException('Financing-table generation requires class 1-5 closing balances.');
        }

        $seenCodes = array_keys($seen);
        $expectedCodes = array_keys($mappingByCode);
        sort($seenCodes, SORT_STRING);
        sort($expectedCodes, SORT_STRING);
        if ($seenCodes !== $expectedCodes) {
            $missing = array_values(array_diff($expectedCodes, $seenCodes));
            throw new InvalidArgumentException('The trial balance does not contain every account in the approved financing mapping: '.implode(', ', $missing).'.');
        }

        return [
            'mapping_version' => trim($mappingVersion),
            'masses' => array_map(fn (int $amount): string => $this->fromCents($amount), $totals),
            'mapped_account_codes' => $seenCodes,
            'source' => 'approved_financing_mapping_on_closing_trial_balance',
        ];
    }

    private function toCents(mixed $value, string $code): int
    {
        if (!is_string($value) || preg_match('/\\A(\\d{1,13})(?:\\.(\\d{1,2}))?\\z/', $value, $matches) !== 1) {
            throw new InvalidArgumentException(sprintf('Account %s closing balances must be non-negative decimal strings with at most 13 integer digits and 2 decimals.', $code));
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '0', 2, '0');
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > 0 && $left > PHP_INT_MAX - $right) {
            throw new InvalidArgumentException('Financing functional mass exceeds the supported numeric range.');
        }

        return $left + $right;
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
