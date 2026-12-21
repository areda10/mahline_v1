<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use InvalidArgumentException;

/**
 * Read-only comparison of a theoretical forecast with approved auxiliary-register events.
 *
 * This is not a general-ledger reconciliation and does not certify statutory policy.
 */
final class PcscFixedAssetDepreciationPreviewComparison
{
    /**
     * @return array{
     *   as_of_date:string,
     *   approved_depreciation_count:int,
     *   approved_depreciation_total:string,
     *   approved_impairment_count:int,
     *   approved_impairment_total:string,
     *   registered_net_book_value:string,
     *   simulated_depreciation_total:string,
     *   simulated_minus_registered_depreciation:string,
     *   registered_net_book_value_is_negative:bool
     * }
     */
    public function compare(
        string $cooperativeId,
        string $assetReference,
        string $acquisitionCost,
        string $asOfDate,
        string $simulatedDepreciation,
    ): array {
        $this->date($asOfDate);
        $cost = $this->cents($acquisitionCost);
        $simulated = $this->cents($simulatedDepreciation);

        $depreciations = AccountingFixedAssetDepreciationEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->whereDate('period_end', '<=', $asOfDate)
            ->orderBy('period_end')->orderBy('id')->get(['depreciation_amount']);

        $impairments = AccountingFixedAssetImpairmentEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->whereDate('impairment_date', '<=', $asOfDate)
            ->orderBy('impairment_date')->orderBy('id')->get(['impairment_amount']);

        $depreciationTotal = 0;
        foreach ($depreciations as $event) {
            $depreciationTotal = $this->safeAdd($depreciationTotal, $this->cents((string) $event->depreciation_amount));
        }

        $impairmentTotal = 0;
        foreach ($impairments as $event) {
            $impairmentTotal = $this->safeAdd($impairmentTotal, $this->cents((string) $event->impairment_amount));
        }

        // Add the two event families before subtraction: sequential subtraction can overflow
        // when each independently valid total is large, even though each sum is safe on its own.
        $registeredMovementsTotal = $this->safeAdd($depreciationTotal, $impairmentTotal);
        $registeredNetBookValue = $cost - $registeredMovementsTotal;

        return [
            'as_of_date' => $asOfDate,
            'approved_depreciation_count' => $depreciations->count(),
            'approved_depreciation_total' => $this->money($depreciationTotal),
            'approved_impairment_count' => $impairments->count(),
            'approved_impairment_total' => $this->money($impairmentTotal),
            'registered_net_book_value' => $this->money($registeredNetBookValue),
            'simulated_depreciation_total' => $this->money($simulated),
            'simulated_minus_registered_depreciation' => $this->money($simulated - $depreciationTotal),
            'registered_net_book_value_is_negative' => $registeredNetBookValue < 0,
        ];
    }

    private function date(string $value): void
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('A valid YYYY-MM-DD comparison date is required.');
        }
    }

    private function cents(string $value): int
    {
        if (preg_match('/\A\d{1,13}(?:\.\d{1,2})?\z/', $value) !== 1) {
            throw new InvalidArgumentException('A non-negative monetary amount with at most two decimals is required.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > PHP_INT_MAX - $left) {
            throw new InvalidArgumentException('Fixed-asset comparison exceeds the supported integer range.');
        }

        return $left + $right;
    }

    private function money(int $cents): string
    {
        $absolute = abs($cents);

        return ($cents < 0 ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
