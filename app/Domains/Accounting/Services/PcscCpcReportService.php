<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use InvalidArgumentException;

final class PcscCpcReportService
{
    public function __construct(
        private readonly AccountingTrialBalanceProvider $reports,
        private readonly PcscCpcCalculator $calculator,
        private readonly PcscCpcMappingRegistry $mappingRegistry,
    ) {}

    /**
     * Generate with an explicitly supplied mapping (legacy/internal contract).
     *
     * @param  list<array{account_code:string,rubric:string}>  $accountMappings
     * @return array<string, mixed>
     */
    public function generate(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $model,
        string $mappingVersion,
        array $accountMappings,
        string $currency = 'MAD',
    ): array {
        $trialBalance = $this->fetchTrialBalance($cooperativeId, $startsOn, $endsOn, $currency);

        return $this->build(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $model,
            $mappingVersion,
            $accountMappings,
            $currency,
        );
    }

    /**
     * Generate using an approved, persisted mapping bound to the chart version
     * actually present in the same trial-balance snapshot.
     *
     * @return array<string, mixed>
     */
    public function generateWithApprovedMapping(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $model,
        string $mappingSetId,
        string $currency = 'MAD',
    ): array {
        $trialBalance = $this->fetchTrialBalance($cooperativeId, $startsOn, $endsOn, $currency);

        return $this->generateWithApprovedMappingFromTrialBalance(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $model,
            $mappingSetId,
            $currency,
        );
    }

    /**
     * Generate from a caller-supplied snapshot so related statements can share
     * exactly the same trial-balance read.
     *
     * @param  array<string,mixed>  $trialBalance
     * @return array<string,mixed>
     */
    public function generateWithApprovedMappingFromTrialBalance(
        array $trialBalance,
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $model,
        string $mappingSetId,
        string $currency = 'MAD',
    ): array {
        $chartVersionId = $this->assertTrialBalanceScope(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $currency,
        );

        $mapping = $this->mappingRegistry->resolveApproved($mappingSetId, $chartVersionId);
        if ($mapping['accounting_model'] !== $model) {
            throw new InvalidArgumentException('The CPC mapping chart does not match the requested accounting model.');
        }

        return $this->build(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $model,
            $mapping['mapping_version'],
            $mapping['account_mappings'],
            $currency,
            $chartVersionId,
        );
    }

    private function fetchTrialBalance(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $currency,
    ): array {
        return $this->reports->trialBalance(
            $cooperativeId,
            $startsOn,
            $endsOn,
            null,
            null,
            $currency,
        );
    }

    /**
     * @param  array<string,mixed>  $trialBalance
     * @param  list<array{account_code:string,rubric:string}>  $accountMappings
     * @return array<string,mixed>
     */
    private function build(
        array $trialBalance,
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        string $model,
        string $mappingVersion,
        array $accountMappings,
        string $currency,
        ?string $expectedChartVersionId = null,
    ): array {
        $chartVersionId = $this->assertTrialBalanceScope(
            $trialBalance,
            $cooperativeId,
            $startsOn,
            $endsOn,
            $currency,
        );

        if ($expectedChartVersionId !== null && $chartVersionId !== $expectedChartVersionId) {
            throw new InvalidArgumentException('The CPC mapping chart version does not match the trial balance.');
        }

        $cpc = $this->calculator->calculateFromTrialBalance(
            $model,
            $mappingVersion,
            $trialBalance['accounts'],
            $accountMappings,
        );

        return [
            ...$cpc,
            'cooperative_id' => $cooperativeId,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'currency' => $currency,
            'chart_version_id' => $chartVersionId,
            'trial_balance_totals' => $trialBalance['totals'] ?? [],
            'source' => 'posted_trial_balance_with_explicit_versioned_mapping',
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
            || ($trialBalance['currency'] ?? null) !== $currency
            || ($trialBalance['starts_on'] ?? null) !== $startsOn
            || ($trialBalance['ends_on'] ?? null) !== $endsOn) {
            throw new InvalidArgumentException('The trial balance scope does not match the requested CPC report.');
        }

        if (($trialBalance['is_period_balanced'] ?? false) !== true) {
            throw new InvalidArgumentException('CPC generation requires a balanced period trial balance.');
        }

        $accounts = $trialBalance['accounts'] ?? null;
        if (! is_array($accounts) || $accounts === []) {
            throw new InvalidArgumentException('CPC generation requires accounts from one accounting chart version.');
        }

        $chartVersionIds = [];
        foreach ($accounts as $account) {
            if (! is_array($account) || ! isset($account['chart_version_id'])) {
                throw new InvalidArgumentException('Each trial-balance account must identify its chart version.');
            }

            $chartVersionIds[(string) $account['chart_version_id']] = true;
        }

        if (count($chartVersionIds) !== 1) {
            throw new InvalidArgumentException('CPC generation cannot mix accounting chart versions.');
        }

        return (string) array_key_first($chartVersionIds);
    }
}
