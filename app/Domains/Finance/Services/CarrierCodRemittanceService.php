<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Finance\Models\CarrierCodRemittance;
use App\Domains\Finance\Models\CarrierCodRemittanceAllocation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CarrierCodRemittanceService
{
    public function declare(
        string $carrierId,
        string $actorUserId,
        string $periodStart,
        string $periodEnd,
        string $declaredAmount,
        ?string $transferReference = null,
        ?string $notes = null,
        string $paymentMethod = 'bank_transfer',
    ): CarrierCodRemittance {
        $amount = $this->minorUnits($declaredAmount);

        if (! in_array($paymentMethod, ['bank_transfer', 'cash'], true)) {
            throw ValidationException::withMessages(['payment_method' => 'Le mode de remise doit être un virement ou des espèces.']);
        }

        if ($paymentMethod === 'bank_transfer' && ($transferReference === null || trim($transferReference) === '')) {
            throw ValidationException::withMessages(['transfer_reference' => 'La référence du virement est obligatoire.']);
        }

        $periodStart = $this->normalizeDate($periodStart, 'period_start');
        $periodEnd = $this->normalizeDate($periodEnd, 'period_end');

        if ($amount <= 0) {
            throw ValidationException::withMessages(['declared_amount' => 'Le montant déclaré doit être strictement positif.']);
        }

        if ($periodEnd < $periodStart) {
            throw ValidationException::withMessages(['period_end' => 'La fin de période doit être postérieure ou égale au début.']);
        }

        return DB::transaction(function () use (
            $carrierId, $actorUserId, $periodStart, $periodEnd, $declaredAmount,
            $transferReference, $notes, $paymentMethod,
        ): CarrierCodRemittance {
            $carrier = DeliveryCarrier::query()->whereKey($carrierId)->where('is_active', true)->lockForUpdate()->firstOrFail();

            if ((string) $carrier->user_id !== $actorUserId) {
                throw ValidationException::withMessages(['carrier' => 'Le transporteur ne peut déclarer que ses propres remises.']);
            }

            $sequence = (int) CarrierCodRemittance::query()
                ->whereDate('created_at', now()->toDateString())
                ->count() + 1;

            $remittance = CarrierCodRemittance::query()->create([
                'carrier_id' => $carrier->getKey(),
                'reference' => 'REM-COD-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)).'-'.$sequence,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'declared_amount' => $declaredAmount,
                'status' => 'pending',
                'declared_at' => now(),
                'declared_by_user_id' => $actorUserId,
                'transfer_reference' => $paymentMethod === 'bank_transfer' ? $transferReference : null,
                'payment_method' => $paymentMethod,
                'payment_reference' => $transferReference,
                'notes' => $notes,
            ]);

            $remittance->events()->create([
                'actor_user_id' => $actorUserId,
                'event_type' => 'declared',
                'occurred_at' => now(),
                'payload' => [
                    'reference' => $remittance->reference,
                    'payment_method' => $paymentMethod,
                    'payment_reference' => $transferReference,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'declared_amount' => (string) $remittance->declared_amount,
                    'notes' => $notes,
                ],
            ]);

            return $remittance;
        }, 3);
    }

    public function confirm(
        string $remittanceId,
        string $actorUserId,
        string $receivedAmount,
    ): CarrierCodRemittance {
        $receivedCents = $this->minorUnits($receivedAmount);

        if ($receivedCents <= 0) {
            throw ValidationException::withMessages(['received_amount' => 'Le montant reçu doit être strictement positif.']);
        }

        return DB::transaction(function () use ($remittanceId, $actorUserId, $receivedAmount, $receivedCents): CarrierCodRemittance {
            $remittance = CarrierCodRemittance::query()->whereKey($remittanceId)->lockForUpdate()->firstOrFail();

            if ($remittance->status !== 'pending') {
                throw ValidationException::withMessages(['remittance' => 'Cette remise a déjà été traitée.']);
            }

            $carrier = DeliveryCarrier::query()->whereKey($remittance->carrier_id)->lockForUpdate()->firstOrFail();

            $missions = DeliveryMission::query()
                ->where('carrier_id', $carrier->getKey())
                ->where('status', 'delivered')
                ->whereNotNull('delivered_at')
                // Une remise ne peut solder que les COD livrés pendant sa période déclarée.
                ->whereDate('delivered_at', '>=', $remittance->period_start)
                ->whereDate('delivered_at', '<=', $remittance->period_end)
                ->whereNotNull('cod_collected_amount')
                ->whereExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('finance_cod_receipt_allocations as receipt_allocations')
                        ->join('finance_cod_receipts as receipts', 'receipts.id', '=', 'receipt_allocations.receipt_id')
                        ->whereColumn('receipts.cooperative_order_id', 'delivery_missions.cooperative_order_id')
                        ->whereColumn('receipt_allocations.cooperative_order_id', 'delivery_missions.cooperative_order_id')
                        ->where('receipts.receipt_type', 'partial')
                        // A partial receipt is eligible only when both its
                        // header and its immutable allocation reconcile to the
                        // amount actually collected by this delivery mission.
                        ->whereColumn('receipts.amount', 'delivery_missions.cod_collected_amount')
                        ->whereColumn('receipt_allocations.amount', 'delivery_missions.cod_collected_amount');
                })
                ->orderBy('delivered_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $alreadyRemittedByMission = CarrierCodRemittanceAllocation::query()
                ->whereIn('delivery_mission_id', $missions->modelKeys())
                ->get(['delivery_mission_id', 'amount'])
                ->groupBy('delivery_mission_id')
                ->map(fn ($missionAllocations): int => $missionAllocations->sum(
                    fn (CarrierCodRemittanceAllocation $allocation): int => $this->minorUnits((string) $allocation->amount),
                ));

            $remaining = $receivedCents;
            $allocations = [];

            foreach ($missions as $mission) {
                if ($remaining <= 0) {
                    break;
                }

                $collected = $this->minorUnits((string) $mission->cod_collected_amount);
                $alreadyRemitted = $alreadyRemittedByMission->get($mission->getKey(), 0);

                $outstanding = max(0, $collected - $alreadyRemitted);

                if ($outstanding === 0) {
                    continue;
                }

                $allocated = min($remaining, $outstanding);
                $allocations[] = [
                    'remittance_id' => $remittance->getKey(),
                    'delivery_mission_id' => $mission->getKey(),
                    'amount' => $this->formatMinorUnits($allocated),
                    'snapshot' => [
                        'mission_delivered_at' => $mission->delivered_at?->toISOString(),
                        'cod_collected_amount' => (string) $mission->cod_collected_amount,
                        'fifo_order' => count($allocations) + 1,
                    ],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $remaining -= $allocated;
            }

            foreach ($allocations as $allocation) {
                CarrierCodRemittanceAllocation::query()->create($allocation);
            }

            $remittance->forceFill([
                'received_amount' => $receivedAmount,
                'unapplied_amount' => $this->formatMinorUnits($remaining),
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'confirmed_by_user_id' => $actorUserId,
                'notes' => $remittance->notes,
            ])->save();

            $remittance->events()->create([
                'actor_user_id' => $actorUserId,
                'event_type' => 'confirmed',
                'occurred_at' => now(),
                'payload' => [
                    'declared_amount' => (string) $remittance->declared_amount,
                    'received_amount' => $receivedAmount,
                    'difference_amount' => $this->formatSignedMinorUnits(
                        $receivedCents - $this->minorUnits((string) $remittance->declared_amount),
                    ),
                    'allocated_amount' => $this->formatMinorUnits($receivedCents - $remaining),
                    'unapplied_amount' => $this->formatMinorUnits($remaining),
                    'allocation_count' => count($allocations),
                    'payment_method' => $remittance->payment_method,
                    'payment_reference' => $remittance->payment_reference,
                ],
            ]);

            return $remittance->refresh()->load(['allocations', 'events']);
        }, 3);
    }

    private function normalizeDate(string $value, string $field): string
    {
        $value = trim($value);
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw ValidationException::withMessages([$field => 'La date doit respecter le format AAAA-MM-JJ.']);
        }

        return $date->toDateString();
    }

    private function minorUnits(string $amount): int
    {
        $amount = trim($amount);

        if (! preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $amount)) {
            throw ValidationException::withMessages(['amount' => 'Montant invalide. Deux décimales au maximum sont autorisées.']);
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function formatSignedMinorUnits(int $amount): string
    {
        return ($amount < 0 ? '-' : '').$this->formatMinorUnits(abs($amount));
    }
}
