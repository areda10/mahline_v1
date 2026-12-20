<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

final class PcscBalanceSheetReportService
{
    public function __construct(
        private readonly AccountingTrialBalanceProvider $reports,
        private readonly PcscBalanceSheetCalculator $calculator,
        private readonly PcscCpcReportService $cpcReports,
        private readonly PcscBalanceSheetMappingRegistry $mappingRegistry,
    ) {}

    /**
     * Build a provisional aggregate balance sheet and obtain its current-period
     * result from an approved CPC mapping using the exact same trial-balance
     * snapshot.
     *
     * @param  list<array{account_code:string,group:string}>  $accountMappings
     * @return array<string,mixed>
     */
    public function generate(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $model,
        string $balanceMappingVersion,
        array $accountMappings,
        string $cpcMappingSetId,
        string $currency = 'MAD',
    ): array {
        $trialBalance = $this->reports->trialBalance(
            $cooperativeId,
            $startsOn,
            $endsOn,
            null,
            null,
            $currency,
        );

        $chartVersionId = $this->assertTrialBalanceScope(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $currency,
        );

        $cpc = $this->cpcReports->generateWithApprovedMappingFromTrialBalance(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $model,
            $cpcMappingSetId,
            $currency,
        );

        $currentPeriodResult = $cpc['result']['8800'] ?? null;
        if (! is_string($currentPeriodResult)) {
            throw new InvalidArgumentException('The approved CPC report did not provide a valid current-period result.');
        }

        $balanceSheetAccounts = array_values(array_filter(
            $trialBalance['accounts'],
            static fn (array $account): bool => preg_match('/\A[1-5]/', (string) ($account['account_code'] ?? '')) === 1,
        ));

        $balanceSheet = $this->calculator->calculateFromTrialBalance(
            $balanceMappingVersion,
            $balanceSheetAccounts,
            $accountMappings,
            $currentPeriodResult,
        );

        return [
            ...$balanceSheet,
            'cooperative_id' => $cooperativeId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'currency' => $currency,
            'chart_version_id' => $chartVersionId,
            'cpc_mapping_version' => $cpc['mapping_version'],
            'trial_balance_totals' => $trialBalance['totals'] ?? [],
            'source' => 'posted_trial_balance_with_explicit_balance_sheet_mapping_and_approved_cpc_result',
        ];
    }

    /**
     * Generate using a persisted, approved balance-sheet mapping for the exact
     * chart version in the same trial-balance snapshot used by the CPC.
     *
     * @return array<string,mixed>
     */
    public function generateWithApprovedMapping(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $model,
        string $balanceMappingSetId,
        string $cpcMappingSetId,
        string $currency = 'MAD',
    ): array {
        $trialBalance = $this->reports->trialBalance(
            $cooperativeId,
            $startsOn,
            $endsOn,
            null,
            null,
            $currency,
        );
        $chartVersionId = $this->assertTrialBalanceScope(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $currency,
        );

        $balanceMapping = $this->mappingRegistry->resolveApproved($balanceMappingSetId, $chartVersionId);
        $cpc = $this->cpcReports->generateWithApprovedMappingFromTrialBalance(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $model,
            $cpcMappingSetId,
            $currency,
        );
        $currentPeriodResult = $cpc['result']['8800'] ?? null;
        if (! is_string($currentPeriodResult)) {
            throw new InvalidArgumentException('The approved CPC report did not provide a valid current-period result.');
        }

        $balanceSheetAccounts = array_values(array_filter(
            $trialBalance['accounts'],
            static fn (array $account): bool => preg_match('/\A[1-5]/', (string) ($account['account_code'] ?? '')) === 1,
        ));
        $balanceSheet = $this->calculator->calculateFromTrialBalance(
            $balanceMapping['mapping_version'],
            $balanceSheetAccounts,
            $balanceMapping['account_mappings'],
            $currentPeriodResult,
        );

        return [
            ...$balanceSheet,
            'cooperative_id' => $cooperativeId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'currency' => $currency,
            'chart_version_id' => $chartVersionId,
            'cpc_mapping_version' => $cpc['mapping_version'],
            'trial_balance_totals' => $trialBalance['totals'] ?? [],
            'source' => 'posted_trial_balance_with_approved_balance_sheet_and_cpc_mappings',
        ];
    }

    /**
     * @param  array<string,mixed>  $trialBalance
     */
    private function assertTrialBalanceScope(
        array $trialBalance,
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $currency,
    ): string {
        if (($trialBalance['cooperative_id'] ?? null) !== $cooperativeId
            || ($trialBalance['starts_on'] ?? null) !== $startsOn
            || ($trialBalance['ends_on'] ?? null) !== $endsOn
            || ($trialBalance['currency'] ?? null) !== $currency) {
            throw new InvalidArgumentException('The trial balance scope does not match the requested balance-sheet report.');
        }

        if (($trialBalance['is_closing_balanced'] ?? false) !== true) {
            throw new InvalidArgumentException('Balance-sheet generation requires a balanced closing trial balance.');
        }

        $accounts = $trialBalance['accounts'] ?? null;
        if (! is_array($accounts) || $accounts === []) {
            throw new InvalidArgumentException('Balance-sheet generation requires accounts from one accounting chart version.');
        }

        $chartVersionIds = [];
        foreach ($accounts as $account) {
            if (! is_array($account) || ! isset($account['chart_version_id'], $account['account_code'])) {
                throw new InvalidArgumentException('Each trial-balance account must identify its chart version and account code.');
            }
            $chartVersionIds[(string) $account['chart_version_id']] = true;
        }

        if (count($chartVersionIds) !== 1) {
            throw new InvalidArgumentException('Balance-sheet generation cannot mix accounting chart versions.');
        }

        return (string) array_key_first($chartVersionIds);
    }
}
