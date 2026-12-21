<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

use App\\Domains\\Accounting\\Models\\AccountingFixedAssetDepreciationEvent;
use App\\Domains\\Accounting\\Models\\AccountingFixedAssetImpairmentEvent;
use InvalidArgumentException;

final class PcscFixedAssetMovementCeiling
{
    /**
     * Validate the carrying-value ceiling at every movement date, including
     * already-approved future movements. Future movements are not charged to
     * an earlier date, but earlier movements must still leave enough capacity
     * for all later approved movements.
     */
    public function assertValidTimeline(
        string $cooperativeId,
        string $assetReference,
        int $grossCost,
        string $candidateType,
        string $candidateDate,
        int $candidateAmount,
        ?string $excludeEventId = null,
    ): void {
        if ($grossCost <= 0 || $candidateAmount <= 0 || ! in_array($candidateType, ['depreciation', 'impairment'], true)) {
            throw new InvalidArgumentException('Fixed-asset movement timeline contains invalid amounts or type.');
        }

        $movements = [[
            'date' => $candidateDate,
            'amount' => $candidateAmount,
            'id' => 'candidate',
        ]];

        foreach (AccountingFixedAssetDepreciationEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->when($excludeEventId !== null, fn ($query) => $query->where('id', '<>', $excludeEventId))
            ->get(['id', 'period_end', 'depreciation_amount']) as $event) {
            $movements[] = [
                'date' => $event->period_end->format('Y-m-d'),
                'amount' => $this->cents((string) $event->depreciation_amount),
                'id' => (string) $event->getKey(),
            ];
        }

        foreach (AccountingFixedAssetImpairmentEvent::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('asset_reference', $assetReference)
            ->where('status', 'approved')
            ->when($excludeEventId !== null, fn ($query) => $query->where('id', '<>', $excludeEventId))
            ->get(['id', 'impairment_date', 'impairment_amount']) as $event) {
            $movements[] = [
                'date' => $event->impairment_date->format('Y-m-d'),
                'amount' => $this->cents((string) $event->impairment_amount),
                'id' => (string) $event->getKey(),
            ];
        }

        usort($movements, static fn (array $left, array $right): int =>
            [$left['date'], $left['id']] <=> [$right['date'], $right['id']]
        );

        $cumulative = 0;
        foreach ($movements as $movement) {
            if ($movement['amount'] > PHP_INT_MAX - $cumulative) {
                throw new InvalidArgumentException('Fixed-asset movement timeline exceeds the supported integer range.');
            }
            $cumulative += $movement['amount'];
            if ($cumulative > $grossCost) {
                throw new InvalidArgumentException('Cumulative approved depreciation and impairment exceed the registered gross acquisition cost at '.$movement['date'].'.');
            }
        }
    }

    private function cents(string $amount): int
    {
        if (preg_match('/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/', $amount) !== 1) {
            throw new InvalidArgumentException('Fixed-asset movement timeline contains an unsupported monetary amount.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }
}
