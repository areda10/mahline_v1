<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Finance\Models\CodReceiptAllocation;
use App\Domains\Finance\Notifications\CodReceiptIssuedNotification;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Models\Order;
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
            // Serialize all COD receipt issuance for the parent order before any
            // consistent read (including firstOrCreate's lookup). Under MySQL's
            // REPEATABLE READ isolation, taking this lock later could leave the
            // transaction on a snapshot that cannot see another delivery's
            // newly committed partial allocation during finalization.
            Order::query()
                ->whereKey($delivery['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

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

            // A replay must match the immutable receipt already issued for this
            // suborder. firstOrCreate alone would silently accept stale amounts
            // or ownership metadata and could make a mismatched receipt eligible
            // for carrier remittance allocation.
            if (
                (string) $partial->order_id !== (string) $delivery['order_id']
                || (string) $partial->customer_id !== (string) $delivery['customer_id']
                || (string) $partial->currency !== 'MAD'
                || $this->minorUnits((string) $partial->amount) !== $this->minorUnits((string) $delivery['collected_amount'])
                || ! $this->snapshotsMatch($partial->snapshot ?? [], [
                    'order_reference' => $delivery['order_reference'],
                    'cooperative_order_reference' => $delivery['cooperative_order_reference'],
                    'kind' => 'partial',
                    'cooperative_order_id' => $delivery['cooperative_order_id'],
                ])
            ) {
                throw new \LogicException('Le reçu COD partiel existant ne correspond pas aux données de livraison rejouées.');
            }

            $allocation = CodReceiptAllocation::query()->firstOrCreate(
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

            if (
                (string) $allocation->cooperative_id !== (string) $delivery['cooperative_id']
                || $this->minorUnits((string) $allocation->amount) !== $this->minorUnits((string) $delivery['collected_amount'])
                || ! $this->snapshotsMatch($allocation->snapshot ?? [], $delivery)
            ) {
                throw new \LogicException('La ventilation du reçu COD existant ne correspond pas aux données de livraison rejouées.');
            }

            if ($partial->wasRecentlyCreated) {
                $this->notifyCustomer($partial);
            }

            $final = $this->issueFinalIfCompleteWithinTransaction($delivery);

            return [$partial->refresh(), $final];
        }, 3);
    }

    /** @param array<string, mixed> $context */
    public function issueFinalIfComplete(array $context): ?CodReceipt
    {
        return DB::transaction(
            fn (): ?CodReceipt => $this->issueFinalIfCompleteWithinTransaction($context),
            3,
        );
    }

    /** @param array<string, mixed> $context */
    private function issueFinalIfCompleteWithinTransaction(array $context): ?CodReceipt
    {
        // Serialize completion checks for this order. Concurrent deliveries may
        // create their partial allocations simultaneously; the second finalizer
        // must wait and then observe the first committed allocation.
        Order::query()->whereKey($context['order_id'])->lockForUpdate()->firstOrFail();

        $allocationsQuery = CodReceiptAllocation::query()
            ->whereHas('receipt', static fn ($query) => $query
                ->where('order_id', $context['order_id'])
                ->where('receipt_type', 'partial'));

        $deliveredSuborders = (clone $allocationsQuery)
            ->distinct()
            ->count('cooperative_order_id');

        if ($deliveredSuborders < (int) $context['expected_suborder_count']) {
            return null;
        }

        $allocations = $allocationsQuery->get();

        if ($allocations->isEmpty()) {
            return null;
        }

        $expectedFinalAmount = $this->formatMinorUnits(
            $allocations->sum(fn ($allocation): int => $this->minorUnits((string) $allocation->amount)),
        );

        $final = CodReceipt::query()->firstOrCreate(
            ['order_id' => $context['order_id'], 'receipt_type' => 'final'],
            [
                'customer_id' => $context['customer_id'],
                'number' => 'REC-'.$context['order_reference'].'-FINAL',
                'final_key' => $context['order_id'],
                'currency' => 'MAD',
                'amount' => $expectedFinalAmount,
                'snapshot' => ['order_reference' => $context['order_reference'], 'kind' => 'final'],
                'issued_at' => now(),
            ],
        );

        if (
            (string) $final->customer_id !== (string) $context['customer_id']
            || (string) $final->currency !== 'MAD'
            || (string) $final->final_key !== (string) $context['order_id']
            || $this->minorUnits((string) $final->amount) !== $this->minorUnits($expectedFinalAmount)
            || ! $this->snapshotsMatch($final->snapshot ?? [], [
                'order_reference' => $context['order_reference'],
                'kind' => 'final',
            ])
        ) {
            throw new \LogicException('Le reçu COD final existant ne correspond pas aux reçus partiels et au contexte de commande.');
        }

        if ($final->wasRecentlyCreated) {
            $this->notifyCustomer($final);
        }

        foreach ($allocations as $allocation) {
            $finalAllocation = CodReceiptAllocation::query()->firstOrCreate(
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

            if (
                (string) $finalAllocation->cooperative_id !== (string) $allocation->cooperative_id
                || $this->minorUnits((string) $finalAllocation->amount) !== $this->minorUnits((string) $allocation->amount)
                || ! $this->snapshotsMatch($finalAllocation->snapshot ?? [], $allocation->snapshot ?? [])
            ) {
                throw new \LogicException('La ventilation du reçu COD final existant ne correspond pas aux reçus partiels.');
            }
        }

        $final->load('allocations');

        if ($final->allocations->count() !== $allocations->count()) {
            throw new \LogicException('Les ventilations du reçu COD final ne correspondent pas à la totalité des reçus partiels.');
        }

        return $final;
    }

    private function notifyCustomer(CodReceipt $receipt): void
    {
        $customer = User::query()
            ->whereKey($receipt->customer_id)
            ->whereHas('roles', static fn ($roles) => $roles->where('slug', 'customer')->where('roles.is_active', true))
            ->first();

        $customer?->notify(new CodReceiptIssuedNotification($receipt));
    }

    /**
     * Compare financial snapshots without treating associative-key order as data,
     * while preserving the order of list values such as invoice/delivery items.
     *
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $incoming
     */
    private function snapshotsMatch(array $stored, array $incoming): bool
    {
        return $this->normalizeSnapshot($stored) === $this->normalizeSnapshot($incoming);
    }

    private function normalizeSnapshot(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn (mixed $item): mixed => $this->normalizeSnapshot($item), $value);
        }

        ksort($value);

        foreach ($value as $key => $item) {
            $value[$key] = $this->normalizeSnapshot($item);
        }

        return $value;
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
