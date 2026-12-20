<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

use InvalidArgumentException;

/**
 * Builds a read-only PCSC CPC from the cooperative's posted trial balance.
 *
 * The report service owns tenant/date/currency filtering. This orchestration
 * layer fails closed when the period is unbalanced or spans chart versions.
 */
final class PcscCpcReportService
{
    public function __construct(
        private readonly AccountingTrialBalanceProvider $reports,
        private readonly PcscCpcCalculator $calculator,
    ) {}

    /**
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
        $trialBalance = $this->reports->trialBalance(
            $cooperativeId,
            $startsOn,
            $endsOn,
            null,
            null,
            $currency,
        );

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
            throw new InvalidArgumentException('CPC generation requires accounts from one published chart version.');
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

        $chartVersionId = (string) array_key_first($chartVersionIds);

        $cpc = $this->calculator->calculateFromTrialBalance(
            $model,
            $mappingVersion,
            $accounts,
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
}
