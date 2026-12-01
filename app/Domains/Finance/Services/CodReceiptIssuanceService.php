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
        return DB::transaction(function () use ($delivery): array {
            $partial = CodReceipt::query()->firstOrCreate(
                ['order_id' => $delivery['order_id'], 'receipt_type' => 'partial'],
                [
                    'customer_id' => $delivery['customer_id'],
                    'number' => 'REC-'.$delivery['order_reference'].'-'.Str::upper(Str::random(8)),
                    'currency' => 'MAD',
                    'amount' => $delivery['collected_amount'],
                    'snapshot' => ['order_reference' => $delivery['order_reference'], 'kind' => 'partial'],
                    'issued_at' => now(),
                ],
            );

            CodReceiptAllocation::query()->firstOrCreate(
                ['receipt_id' => $partial->getKey(), 'cooperative_order_id' => $delivery['cooperative_order_id']],
                [
                    'cooperative_id' => $delivery['cooperative_id'],
                    'amount' => $delivery['collected_amount'],
                    'snapshot' => $delivery,
                ],
            );

            $allDelivered = (int) DB::table('delivery_missions')
                ->whereIn('cooperative_order_id', function ($query) use ($delivery): void {
                    $query->select('id')->from('cooperative_orders')
                        ->where('order_id', $delivery['order_id'])->whereNull('deleted_at');
                })
                ->where('status', '!=', 'delivered')
                ->count() === 0;

            if (! $allDelivered) {
                return [$partial->refresh(), null];
            }

            $allocations = CodReceiptAllocation::query()
                ->whereHas('receipt', static fn ($query) => $query->where('order_id', $delivery['order_id']))
                ->get();

            $final = CodReceipt::query()->firstOrCreate(
                ['order_id' => $delivery['order_id'], 'receipt_type' => 'final'],
                [
                    'customer_id' => $delivery['customer_id'],
                    'number' => 'REC-'.$delivery['order_reference'].'-FINAL',
                    'currency' => 'MAD',
                    'amount' => $allocations->sum(static fn ($allocation): float => (float) $allocation->amount),
                    'snapshot' => ['order_reference' => $delivery['order_reference'], 'kind' => 'final'],
                    'issued_at' => now(),
                ],
            );

            foreach ($allocations as $allocation) {
                CodReceiptAllocation::query()->firstOrCreate(
                    ['receipt_id' => $final->getKey(), 'cooperative_order_id' => $allocation->cooperative_order_id],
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
}