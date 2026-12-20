<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

final class PcscFinancingTableReportService
{
    public function __construct(
        private readonly AccountingTrialBalanceProvider $reports,
        private readonly PcscFinancingMappingRegistry $mappingRegistry,
        private readonly PcscFinancingBalanceMapper $mapper,
        private readonly PcscFinancingTableCalculator $calculator,
    ) {}

    /**
     * Builds a provisional comparative table from two independently read,
     * balanced closing trial balances and approved mappings. Stable flows
     * remain explicit inputs until their own reviewed ledger mapping exists.
     *
     * @param  list<array{code:string,label:string,amount:string}>  $stableResources
     * @param  list<array{code:string,label:string,amount:string}>  $stableUses
     * @return array<string,mixed>
     */
    public function generateWithApprovedMappings(
        string $cooperativeId,
        string $priorStartsOn,
        string $priorEndsOn,
        string $currentStartsOn,
        string $currentEndsOn,
        string $priorMappingSetId,
        string $currentMappingSetId,
        array $stableResources,
        array $stableUses,
        string $currency = 'MAD',
    ): array {
        if (trim($cooperativeId) === '' || trim($currency) === '') {
            throw new InvalidArgumentException('A cooperative and currency are required for the financing table.');
        }
        $this->assertPeriods($priorStartsOn, $priorEndsOn, $currentStartsOn, $currentEndsOn);

        $priorTrialBalance = $this->reports->trialBalance($cooperativeId, $priorStartsOn, $priorEndsOn, null, null, $currency);
        $currentTrialBalance = $this->reports->trialBalance($cooperativeId, $currentStartsOn, $currentEndsOn, null, null, $currency);

        $priorChartId = $this->assertSnapshot($priorTrialBalance, $cooperativeId, $priorStartsOn, $priorEndsOn, $currency);
        $currentChartId = $this->assertSnapshot($currentTrialBalance, $cooperativeId, $currentStartsOn, $currentEndsOn, $currency);

        $priorMapping = $this->mappingRegistry->resolveApproved($priorMappingSetId, $priorChartId);
        $currentMapping = $this->mappingRegistry->resolveApproved($currentMappingSetId, $currentChartId);
        if ($priorMapping['accounting_model'] !== $currentMapping['accounting_model']) {
            throw new InvalidArgumentException('Comparative financing tables cannot mix normal and simplified accounting models.');
        }

        $priorAccounts = $this->classOneToFiveAccounts($priorTrialBalance['accounts']);
        $currentAccounts = $this->classOneToFiveAccounts($currentTrialBalance['accounts']);
        $priorMapped = $this->mapper->map($priorMapping['mapping_version'], $priorAccounts, $priorMapping['account_mappings']);
        $currentMapped = $this->mapper->map($currentMapping['mapping_version'], $currentAccounts, $currentMapping['account_mappings']);

        $report = $this->calculator->calculate(
            [
                'cooperative_id' => $cooperativeId,
                'currency' => $currency,
                'starts_on' => $priorStartsOn,
                'ends_on' => $priorEndsOn,
                'masses' => $priorMapped['masses'],
            ],
            [
                'cooperative_id' => $cooperativeId,
                'currency' => $currency,
                'starts_on' => $currentStartsOn,
                'ends_on' => $currentEndsOn,
                'masses' => $currentMapped['masses'],
            ],
            $stableResources,
            $stableUses,
        );

        return [
            ...$report,
            'chart_versions' => ['prior' => $priorChartId, 'current' => $currentChartId],
            'mapping_versions' => [
                'prior' => $priorMapped['mapping_version'],
                'current' => $currentMapped['mapping_version'],
            ],
            'mapped_account_codes' => [
                'prior' => $priorMapped['mapped_account_codes'],
                'current' => $currentMapped['mapped_account_codes'],
            ],
            'trial_balance_totals' => [
                'prior' => $priorTrialBalance['totals'] ?? [],
                'current' => $currentTrialBalance['totals'] ?? [],
            ],
            'source' => 'two_balanced_posted_trial_balances_with_approved_financing_mappings_and_explicit_stable_flows',
            'presentation_level' => 'provisional_functional_financing_table',
            'posting_performed' => false,
        ];
    }

    private function assertPeriods(string $priorStart, string $priorEnd, string $currentStart, string $currentEnd): void
    {
        foreach ([$priorStart, $priorEnd, $currentStart, $currentEnd] as $value) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                throw new InvalidArgumentException('Financing-table dates must be valid YYYY-MM-DD dates.');
            }
        }
        if ($priorStart > $priorEnd || $currentStart > $currentEnd || $priorEnd >= $currentStart) {
            throw new InvalidArgumentException('Financing-table periods must be chronological and non-overlapping.');
        }
    }

    private function assertSnapshot(array $snapshot, string $coop, string $start, string $end, string $currency): string
    {
        if (($snapshot['cooperative_id'] ?? null) !== $coop
            || ($snapshot['starts_on'] ?? null) !== $start
            || ($snapshot['ends_on'] ?? null) !== $end
            || ($snapshot['currency'] ?? null) !== $currency) {
            throw new InvalidArgumentException('Trial-balance scope does not match the requested financing-table period.');
        }
        if (($snapshot['is_closing_balanced'] ?? false) !== true) {
            throw new InvalidArgumentException('Financing-table generation requires a balanced closing trial balance.');
        }
        $accounts = $snapshot['accounts'] ?? null;
        if (! is_array($accounts) || $accounts === []) {
            throw new InvalidArgumentException('Financing-table generation requires accounts from one accounting chart version.');
        }
        $chartIds = [];
        foreach ($accounts as $account) {
            if (! is_array($account) || ! isset($account['chart_version_id'], $account['account_code'])) {
                throw new InvalidArgumentException('Each trial-balance account must identify its chart version and account code.');
            }
            $chartIds[(string) $account['chart_version_id']] = true;
        }
        if (count($chartIds) !== 1) {
            throw new InvalidArgumentException('Financing-table generation cannot mix accounting chart versions.');
        }

        return (string) array_key_first($chartIds);
    }

    /** @param list<array<string,mixed>> $accounts
     * @return list<array<string,mixed>>
     */
    private function classOneToFiveAccounts(array $accounts): array
    {
        return array_values(array_filter($accounts, static function (array $account): bool {
            $code = (string) ($account['account_code'] ?? '');

            return preg_match('/\A[1-5]/', $code) === 1;
        }));
    }
}
