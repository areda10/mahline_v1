<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use Illuminate\Support\Facades\DB;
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
        if ($cooperativeId === '' || $currency === '' || trim($model) === '') {
            throw new InvalidArgumentException('A cooperative, accounting model and currency are required for comparative balance-sheet generation.');
        }

        $priorStart = $this->date($priorStartsOn);
        $priorEnd = $this->date($priorEndsOn);
        $currentStart = $this->date($currentStartsOn);
        $currentEnd = $this->date($currentEndsOn);

        if ($priorStart > $priorEnd || $currentStart > $currentEnd || $priorEnd >= $currentStart) {
            throw new InvalidArgumentException('Comparative balance-sheet periods must be valid and non-overlapping, with the prior period first.');
        }

        return DB::transaction(function () use ($cooperativeId, $priorStartsOn, $priorEndsOn, $currentStartsOn, $currentEndsOn, $model, $priorBalanceMappingSetId, $priorCpcMappingSetId, $currentBalanceMappingSetId, $currentCpcMappingSetId, $currency): array {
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
        }, 3);
    }

    private function date(string $value): string
    {
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value) !== 1) {
            throw new InvalidArgumentException('Comparative balance-sheet dates must use YYYY-MM-DD format.');
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Comparative balance-sheet dates must be valid calendar dates.');
        }

        return $value;
    }
}
