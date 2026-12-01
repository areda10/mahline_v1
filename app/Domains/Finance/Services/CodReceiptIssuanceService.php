<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Finance\Models\CodReceiptAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CodReceiptIssuanceService
{
    /** @param array<string, mixed> $delivery */
    public function issueForDeliveredSuborder(array $delivery): array
    {
        if ($this->minorUnits((string) $delivery['expected_amount']) !== $this->minorUnits((string) $delivery['collected_amount'])) {
            throw new \LogicException('Finance refuse un reçu COD dont le montant encaissé diffère du montant attendu.');
        }

        return DB::transaction(function () use ($delivery): array {
            $partial = CodReceipt::query()->firstOrCreate(
                [
                    'cooperative_order_id' => $delivery['cooperative_order_id'],
                    'receipt_type' => 'partial',
                ],
                [
                    'order_id' => $delivery['order_id'],
                    'customer_id' => $delivery['customer_id'],
                    'number' => 'REC-'.$delivery['order_reference'].'-'.Str::upper(Str::random(8)),
                    'currency' => 'MAD',
                    'amount' => $delivery['collected_amount'],
                    'snapshot' => [
                        'order_reference' => $delivery['order_reference'],
                        'cooperative_order_reference' => $delivery['cooperative_order_reference'],
                        'kind' => 'partial',
                        'cooperative_order_id' => $delivery['cooperative_order_id'],
                    ],
                    'issued_at' => now(),
                ],
            );

            CodReceiptAllocation::query()->firstOrCreate(
                [
                    'receipt_id' => $partial->getKey(),
                    'cooperative_order_id' => $delivery['cooperative_order_id'],
                ],
                [
                    'cooperative_id' => $delivery['cooperative_id'],
                    'amount' => $delivery['collected_amount'],
                    'snapshot' => $delivery,
                ],
            );

            $deliveredSuborders = CodReceiptAllocation::query()
                ->whereHas('receipt', static fn ($query) => $query
                    ->where('order_id', $delivery['order_id'])
                    ->where('receipt_type', 'partial'))
                ->distinct()
                ->count('cooperative_order_id');

            if ($deliveredSuborders < (int) $delivery['expected_suborder_count']) {
                return [$partial->refresh(), null];
            }

            $allocations = CodReceiptAllocation::query()
                ->whereHas('receipt', static fn ($query) => $query
                    ->where('order_id', $delivery['order_id'])
                    ->where('receipt_type', 'partial'))
                ->get();

            $final = CodReceipt::query()->firstOrCreate(
                ['order_id' => $delivery['order_id'], 'receipt_type' => 'final'],
                [
                    'customer_id' => $delivery['customer_id'],
                    'number' => 'REC-'.$delivery['order_reference'].'-FINAL',
                    'final_key' => $delivery['order_id'],
                    'currency' => 'MAD',
                    'amount' => $this->formatMinorUnits($allocations->sum(fn ($allocation): int => $this->minorUnits((string) $allocation->amount))),
                    'snapshot' => ['order_reference' => $delivery['order_reference'], 'kind' => 'final'],
                    'issued_at' => now(),
                ],
            );

            foreach ($allocations as $allocation) {
                CodReceiptAllocation::query()->firstOrCreate(
                    [
                        'receipt_id' => $final->getKey(),
                        'cooperative_order_id' => $allocation->cooperative_order_id,
                    ],
                    [
                        'cooperative_id' => $allocation->cooperative_id,
                        'amount' => $allocation->amount,
                        'snapshot' => $allocation->snapshot,
                    ],
                );
            }

            return [$partial->refresh(), $final->load('allocations')];
        }, 3);
    }

    private function formatMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function minorUnits(string $amount): int
    {
        if (! preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', trim($amount))) {
            throw new \LogicException('Montant COD invalide.');
        }

        [$whole, $fraction] = array_pad(explode('.', trim($amount), 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}