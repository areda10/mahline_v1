<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Maps closing trial-balance positions to explicit, provisional balance-sheet
 * groups. It deliberately does not infer a PCSC statement line from account
 * prefixes or claim regulatory completeness.
 */
final class PcscBalanceSheetAccountMapper
{
    private const ALLOWED_GROUPS = ['assets', 'equity', 'liabilities'];

    /**
     * @param  list<array{account_code:string,closing_debit:string,closing_credit:string,normal_balance:string}>  $accountBalances
     * @param  list<array{account_code:string,group:string}>  $accountMappings
     * @return array{mapping_version:string,group_balances:array<string,string>,mapped_account_codes:list<string>,source:string}
     */
    public function map(string $mappingVersion, array $accountBalances, array $accountMappings): array
    {
        if (trim($mappingVersion) === '') {
            throw new InvalidArgumentException('A balance-sheet mapping version identifier is required.');
        }

        $mappingByCode = [];
        foreach ($accountMappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['group'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['group'])
                || preg_match('/\A[1-5]\d{2,7}\z/', $mapping['account_code']) !== 1
                || ! in_array($mapping['group'], self::ALLOWED_GROUPS, true)) {
                throw new InvalidArgumentException('Each balance-sheet mapping must use a valid class 1-5 account and supported group.');
            }

            $code = $mapping['account_code'];
            if (array_key_exists($code, $mappingByCode)) {
                throw new InvalidArgumentException(sprintf('Account %s has more than one balance-sheet mapping.', $code));
            }
            $mappingByCode[$code] = $mapping['group'];
        }

        $totals = ['assets' => 0, 'equity' => 0, 'liabilities' => 0];
        $seenCodes = [];
        foreach ($accountBalances as $balance) {
            if (! is_array($balance)
                || ! isset($balance['account_code'], $balance['closing_debit'], $balance['closing_credit'], $balance['normal_balance'])
                || ! is_string($balance['account_code'])
                || ! is_string($balance['normal_balance'])
                || preg_match('/\A[1-5]\d{2,7}\z/', $balance['account_code']) !== 1
                || ! in_array($balance['normal_balance'], ['debit', 'credit'], true)) {
                throw new InvalidArgumentException('Each balance-sheet balance must identify a valid class 1-5 account and normal balance.');
            }

            $code = $balance['account_code'];
            if (isset($seenCodes[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate balance-sheet balance for account %s.', $code));
            }
            $seenCodes[$code] = true;

            if (! array_key_exists($code, $mappingByCode)) {
                throw new InvalidArgumentException(sprintf('No explicit balance-sheet group mapping exists for account %s.', $code));
            }

            $debit = $this->toCents($balance['closing_debit']);
            $credit = $this->toCents($balance['closing_credit']);
            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0)) {
                throw new InvalidArgumentException(sprintf('Account %s has an invalid closing debit/credit position.', $code));
            }

            $net = $debit - $credit;
            $natural = $balance['normal_balance'] === 'debit' ? $net : -$net;
            $group = $mappingByCode[$code];
            $totals[$group] = $this->safeAdd($totals[$group], $natural);
        }

        if ($seenCodes === []) {
            throw new InvalidArgumentException('Balance-sheet generation requires class 1-5 account balances.');
        }

        $mappedCodes = array_keys($seenCodes);
        sort($mappedCodes, SORT_STRING);

        return [
            'mapping_version' => trim($mappingVersion),
            'group_balances' => array_map(fn (int $amount): string => $this->fromCents($amount), $totals),
            'mapped_account_codes' => $mappedCodes,
            'source' => 'explicit_balance_sheet_mapping',
        ];
    }

    private function toCents(mixed $amount): int
    {
        $value = (string) $amount;
        if (preg_match('/\A(\d{1,13})(?:\.(\d{1,2}))?\z/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('Balance-sheet amounts must be non-negative decimals with at most 13 integer digits and 2 decimals.');
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '0', 2, '0');
    }

    private function safeAdd(int $left, int $right): int
    {
        if (($right > 0 && $left > PHP_INT_MAX - $right)
            || ($right < 0 && $left < PHP_INT_MIN - $right)) {
            throw new InvalidArgumentException('Balance-sheet aggregate exceeds the supported numeric range.');
        }

        $sum = $left + $right;
        if ($sum === PHP_INT_MIN) {
            throw new InvalidArgumentException('Balance-sheet aggregate exceeds the supported numeric range.');
        }

        return $sum;
    }

    private function fromCents(int $cents): string
    {
        $absolute = abs($cents);

        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
