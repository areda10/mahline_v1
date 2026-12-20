<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

/**
 * Read-only balance-sheet aggregation over explicit account groups.
 *
 * The three groups are an initial technical aggregation, not a transcription
 * of the detailed statutory PCSC balance-sheet lines.
 */
final class PcscBalanceSheetCalculator
{
    private readonly PcscBalanceSheetAccountMapper $accountMapper;

    public function __construct(?PcscBalanceSheetAccountMapper $accountMapper = null)
    {
        $this->accountMapper = $accountMapper ?? new PcscBalanceSheetAccountMapper;
    }

    /**
     * @param  list<array{account_code:string,closing_debit:string,closing_credit:string,normal_balance:string}>  $accountBalances
     * @param  list<array{account_code:string,group:string}>  $accountMappings
     * @return array<string,mixed>
     */
    public function calculateFromTrialBalance(
        string $mappingVersion,
        array $accountBalances,
        array $accountMappings,
        string $currentPeriodResult = '0.00',
    ): array {
        $mapped = $this->accountMapper->map($mappingVersion, $accountBalances, $accountMappings);
        $groups = $mapped['group_balances'];
        $resultCents = $this->toCents($currentPeriodResult);

        $assetsCents = $this->toCents($groups['assets']);
        $equityCents = $this->safeAdd($this->toCents($groups['equity']), $resultCents);
        $liabilitiesCents = $this->toCents($groups['liabilities']);
        $fundingCents = $this->safeAdd($equityCents, $liabilitiesCents);
        $differenceCents = $this->safeAdd($assetsCents, -$fundingCents);

        return [
            'groups' => [
                'assets' => $this->fromCents($assetsCents),
                'equity' => $this->fromCents($equityCents),
                'liabilities' => $this->fromCents($liabilitiesCents),
            ],
            'current_period_result' => $this->fromCents($resultCents),
            'total_assets' => $this->fromCents($assetsCents),
            'total_equity_and_liabilities' => $this->fromCents($fundingCents),
            'balance_difference' => $this->fromCents($differenceCents),
            'is_balanced' => $differenceCents === 0,
            'mapping_version' => $mapped['mapping_version'],
            'mapped_account_codes' => $mapped['mapped_account_codes'],
            'source' => 'trial_balance_with_explicit_balance_sheet_mapping',
            'presentation_level' => 'provisional_aggregate',
            'posting_performed' => false,
        ];
    }

    private function toCents(string $amount): int
    {
        if (preg_match('/\A(-?)(\d{1,13})(?:\.(\d{1,2}))?\z/', $amount, $matches) !== 1) {
            throw new InvalidArgumentException('The current-period result must be a decimal string with at most 13 integer digits and 2 decimals.');
        }

        $cents = ((int) $matches[2] * 100) + (int) str_pad($matches[3] ?? '0', 2, '0');

        return ($matches[1] ?? '') === '-' ? -$cents : $cents;
    }

    private function safeAdd(int $left, int $right): int
    {
        if (($right > 0 && $left > PHP_INT_MAX - $right)
            || ($right < 0 && $left < PHP_INT_MIN - $right)) {
            throw new InvalidArgumentException('Balance-sheet total exceeds the supported numeric range.');
        }

        $sum = $left + $right;
        if ($sum === PHP_INT_MIN) {
            throw new InvalidArgumentException('Balance-sheet total exceeds the supported numeric range.');
        }

        return $sum;
    }

    private function fromCents(int $cents): string
    {
        $absolute = abs($cents);

        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
