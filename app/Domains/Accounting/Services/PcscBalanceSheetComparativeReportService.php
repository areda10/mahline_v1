<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

use InvalidArgumentException;

final class PcscBalanceSheetComparativeReportService
{
    public function __construct(
        private readonly PcscBalanceSheetReportService $balanceSheets,
        private readonly PcscBalanceSheetComparativeCalculator $calculator,
    ) {}

    /**
     * Each period is generated from its own trial-balance snapshot and its own
     * approved mappings bound to that period's chart version.
     *
     * @return array<string,mixed>
     */
    public function generate(
        string $cooperativeId,
        string $priorStartsOn,
        string $priorEndsOn,
        string $currentStartsOn,
        string $currentEndsOn,
        string $model,
        string $priorBalanceMappingSetId,
        string $priorCpcMappingSetId,
        string $currentBalanceMappingSetId,
        string $currentCpcMappingSetId,
        string $currency = 'MAD',
    ): array {
        if ($cooperativeId === '' || $currency === '') {
            throw new InvalidArgumentException('A cooperative and currency are required for comparative balance-sheet generation.');
        }

        $prior = $this->balanceSheets->generateWithApprovedMapping(
            $cooperativeId,
            $priorStartsOn,
            $priorEndsOn,
            $model,
            $priorBalanceMappingSetId,
            $priorCpcMappingSetId,
            $currency,
        );
        $current = $this->balanceSheets->generateWithApprovedMapping(
            $cooperativeId,
            $currentStartsOn,
            $currentEndsOn,
            $model,
            $currentBalanceMappingSetId,
            $currentCpcMappingSetId,
            $currency,
        );

        return $this->calculator->calculate($prior, $current);
    }
}
