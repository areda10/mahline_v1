<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Services;

use App\Domains\Delivery\Events\DeliveryCodCollected;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Models\DeliveryShipmentEvent;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\Contracts\OrderDeliveryStatusUpdater;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class DeliveryMissionService
{
    public function __construct(
        private readonly OrderDeliveryStatusUpdater $orderStatusUpdater,
        private readonly OrderDeliveryDetailsReader $deliveryDetails,
    ) {}

    public function markPicked(DeliveryMission $mission, string $actorUserId): DeliveryMission
    {
        return $this->transition($mission, $actorUserId, 'awaiting_pickup', 'picking');
    }

    public function markDelivered(DeliveryMission $mission, string $actorUserId, string $collectedAmount): DeliveryMission
    {
        return DB::transaction(function () use ($mission, $actorUserId, $collectedAmount): DeliveryMission {
            $locked = DeliveryMission::query()->whereKey($mission->getKey())->lockForUpdate()->firstOrFail();
            $this->authorizeCarrier($locked, $actorUserId);

            $expected = $this->amountInMinorUnits((string) $locked->cod_expected_amount);
            $collected = $this->amountInMinorUnits($collectedAmount);

            // A previous request may have committed the delivery transition before
            // a downstream Finance listener failed. Allow the same exact amount to
            // replay the idempotent COD receipt issuance event without duplicating
            // shipment history or changing the delivered mission.
            if ($locked->status === 'delivered') {
                $alreadyCollected = $this->amountInMinorUnits((string) $locked->cod_collected_amount);

                if ($collected !== $expected || $collected !== $alreadyCollected) {
                    throw ValidationException::withMessages([
                        'collected_amount' => ['Cette mission est déjà livrée avec un montant COD définitif.'],
                    ]);
                }

                $this->scheduleCodReceiptEvent($locked, $expected, $collected);

                return $locked->refresh();
            }

            if ($locked->status !== 'picking') {
                throw ValidationException::withMessages([
                    'mission' => ['La mission doit être prise en charge avant sa livraison.'],
                ]);
            }

            if ($collected !== $expected) {
                throw ValidationException::withMessages([
                    'collected_amount' => [
                        'Le montant encaissé doit être exactement égal au montant COD attendu ('
                        .$this->formatMinorUnits($expected).' MAD). La livraison ne peut pas être validée avec un écart.',
                    ],
                ]);
            }

            $locked->forceFill([
                'status' => 'delivered',
                'cod_collected_amount' => $this->formatMinorUnits($collected),
                'delivered_at' => now(),
            ])->save();

            DeliveryShipmentEvent::query()->create([
                'delivery_mission_id' => (string) $locked->getKey(),
                'event_type' => 'delivered',
                'actor_user_id' => $actorUserId,
                'metadata' => [
                    'cod_expected_amount' => $this->formatMinorUnits($expected),
                    'cod_collected_amount' => $this->formatMinorUnits($collected),
                    'currency' => 'MAD',
                ],
                'occurred_at' => now(),
            ]);

            $this->orderStatusUpdater->markDelivered((string) $locked->cooperative_order_id, $actorUserId);
            $this->scheduleCodReceiptEvent($locked, $expected, $collected);

            return $locked->refresh();
        }, 3);
    }

    public function markDeliveredByRoot(DeliveryMission $mission, User $root, string $collectedAmount, string $reason): DeliveryMission
    {
        abort_unless($root->hasRole('super_admin_root'), 403);
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['reason' => ['Le motif de confirmation Root est obligatoire (3 caractères minimum).']]);
        }

        return DB::transaction(function () use ($mission, $root, $collectedAmount, $reason): DeliveryMission {
            $locked = DeliveryMission::query()->whereKey($mission->getKey())->lockForUpdate()->firstOrFail();
            $expected = $this->amountInMinorUnits((string) $locked->cod_expected_amount);
            $collected = $this->amountInMinorUnits($collectedAmount);
            if ($collected !== $expected) {
                throw ValidationException::withMessages([
                    'collected_amount' => ['Le montant saisi doit être exactement égal au COD attendu ('.$this->formatMinorUnits($expected).' MAD).'],
                ]);
            }

            if ($locked->status === 'delivered') {
                if ($this->amountInMinorUnits((string) $locked->cod_collected_amount) !== $collected) {
                    throw ValidationException::withMessages(['collected_amount' => ['Cette mission est déjà livrée avec un montant COD définitif.']]);
                }

                $this->scheduleCodReceiptEvent($locked, $expected, $collected);

                return $locked->refresh();
            }

            if (! in_array($locked->status, ['awaiting_pickup', 'picking'], true)) {
                throw ValidationException::withMessages(['mission' => ['La mission ne permet pas une confirmation de livraison dans son état actuel.']]);
            }

            $locked->forceFill([
                'status' => 'delivered',
                'cod_collected_amount' => $this->formatMinorUnits($collected),
                'picked_at' => $locked->picked_at ?? now(),
                'delivered_at' => now(),
            ])->save();

            DeliveryShipmentEvent::query()->create([
                'delivery_mission_id' => (string) $locked->getKey(),
                'event_type' => 'delivered',
                'actor_user_id' => (string) $root->getKey(),
                'metadata' => [
                    'reported_by_root' => true,
                    'carrier_confirmation' => true,
                    'root_reason' => $reason,
                    'cod_expected_amount' => $this->formatMinorUnits($expected),
                    'cod_collected_amount' => $this->formatMinorUnits($collected),
                    'currency' => 'MAD',
                ],
                'occurred_at' => now(),
            ]);

            $this->orderStatusUpdater->markDeliveredByRoot((string) $locked->cooperative_order_id, $root, $reason);

            $this->scheduleCodReceiptEvent($locked, $expected, $collected);

            return $locked->refresh();
        }, 3);
    }

    private function transition(DeliveryMission $mission, string $actorUserId, string $from, string $to): DeliveryMission
    {
        return DB::transaction(function () use ($mission, $actorUserId, $from, $to): DeliveryMission {
            $locked = DeliveryMission::query()->whereKey($mission->getKey())->lockForUpdate()->firstOrFail();
            $this->authorizeCarrier($locked, $actorUserId);

            if ($locked->status !== $from) {
                throw ValidationException::withMessages([
                    'mission' => ['Cette étape de livraison a déjà été enregistrée ou n’est pas autorisée.'],
                ]);
            }

            $locked->forceFill([
                'status' => $to,
                'picked_at' => $to === 'picking' ? now() : $locked->picked_at,
            ])->save();

            DeliveryShipmentEvent::query()->create([
                'delivery_mission_id' => (string) $locked->getKey(),
                'event_type' => $to,
                'actor_user_id' => $actorUserId,
                'metadata' => [],
                'occurred_at' => now(),
            ]);

            if ($to === 'picking') {
                $this->orderStatusUpdater->markShipped((string) $locked->cooperative_order_id, $actorUserId);
            }

            return $locked->refresh();
        }, 3);
    }

    private function scheduleCodReceiptEvent(DeliveryMission $mission, int $expected, int $collected): void
    {
        $details = $this->deliveryDetails->forSuborders([(string) $mission->cooperative_order_id])[(string) $mission->cooperative_order_id] ?? null;
        if ($details === null) {
            throw (new ModelNotFoundException)->setModel(DeliveryMission::class, [(string) $mission->getKey()]);
        }

        $delivery = [
            'order_id' => $details->orderId,
            'cooperative_order_id' => $details->cooperativeOrderId,
            'cooperative_id' => $details->cooperativeId,
            'customer_id' => $details->customerId,
            'order_reference' => $details->orderReference,
            'cooperative_order_reference' => $details->cooperativeOrderReference,
            'expected_amount' => $this->formatMinorUnits($expected),
            'collected_amount' => $this->formatMinorUnits($collected),
            'expected_suborder_count' => $details->cooperativeOrderCount,
            'items_subtotal' => $details->itemsSubtotal,
            'delivery_fee' => $details->deliveryFee,
            'grand_total' => $details->grandTotal,
            'items' => $details->items,
        ];

        $missionId = (string) $mission->getKey();
        $outboxId = (string) Str::ulid();
        $inserted = DB::table('delivery_cod_event_outbox')->insertOrIgnore([
            'id' => $outboxId,
            'delivery_mission_id' => $missionId,
            'payload' => json_encode($delivery, JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // A replay of an already-delivered mission must not bypass the outbox
        // and emit the same COD event again. The scheduled publisher owns retries.
        if ($inserted !== 1) {
            return;
        }

        DB::afterCommit(static function () use ($delivery, $missionId): void {
            try {
                event(new DeliveryCodCollected($delivery));

                DB::table('delivery_cod_event_outbox')
                    ->where('delivery_mission_id', $missionId)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'published',
                        'attempts' => DB::raw('attempts + 1'),
                        'published_at' => now(),
                        'last_error' => null,
                        'updated_at' => now(),
                    ]);
            } catch (Throwable $exception) {
                DB::table('delivery_cod_event_outbox')
                    ->where('delivery_mission_id', $missionId)
                    ->where('status', 'pending')
                    ->update([
                        'attempts' => DB::raw('attempts + 1'),
                        'available_at' => now()->addMinutes(5),
                        'last_error' => mb_substr($exception->getMessage(), 0, 4000),
                        'updated_at' => now(),
                    ]);

                report($exception);
            }
        });
    }

    private function formatMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function amountInMinorUnits(string $amount): int
    {
        if (! preg_match('/^\\d{1,12}(?:\\.\\d{1,2})?$/', trim($amount))) {
            throw ValidationException::withMessages([
                'collected_amount' => ['Le montant doit être exprimé en MAD avec deux décimales maximum.'],
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', trim($amount), 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function authorizeCarrier(DeliveryMission $mission, string $actorUserId): void
    {
        $carrier = DeliveryCarrier::query()
            ->where('user_id', $actorUserId)
            ->where('is_global', true)
            ->where('is_active', true)
            ->first();

        abort_unless(
            $carrier !== null && (string) $mission->carrier_id === (string) $carrier->getKey(),
            403,
        );
    }
}
