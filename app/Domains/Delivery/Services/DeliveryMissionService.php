<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Services;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Models\DeliveryShipmentEvent;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Contracts\OrderDeliveryStatusUpdater;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeliveryMissionService
{
    public function __construct(private readonly OrderDeliveryStatusUpdater $orderStatusUpdater) {}
    public function markPicked(DeliveryMission $mission, User $actor): DeliveryMission
    {
        return $this->transition($mission, $actor, 'awaiting_pickup', 'picking');
    }

    public function markDelivered(DeliveryMission $mission, User $actor, string $collectedAmount): DeliveryMission
    {
        return DB::transaction(function () use ($mission, $actor, $collectedAmount): DeliveryMission {
            $locked = DeliveryMission::query()->whereKey($mission->getKey())->lockForUpdate()->firstOrFail();
            $this->authorizeCarrier($locked, $actor);

            if ($locked->status !== 'picking') {
                throw ValidationException::withMessages([
                    'mission' => ['La mission doit être prise en charge avant sa livraison.'],
                ]);
            }

            $expected = $this->amountInMinorUnits((string) $locked->cod_expected_amount);
            $collected = $this->amountInMinorUnits($collectedAmount);

            if ($collected !== $expected) {
                throw ValidationException::withMessages([
                    'collected_amount' => ['Le montant encaissé doit correspondre exactement au montant COD attendu de cette sous-commande.'],
                ]);
            }

            $locked->forceFill([
                'status' => 'delivered',
                'cod_collected_amount' => number_format($collected / 100, 2, '.', ''),
                'delivered_at' => now(),
            ])->save();

            DeliveryShipmentEvent::query()->create([
                'delivery_mission_id' => (string) $locked->getKey(),
                'event_type' => 'delivered',
                'actor_user_id' => (string) $actor->getKey(),
                'metadata' => [
                    'cod_expected_amount' => number_format($expected / 100, 2, '.', ''),
                    'cod_collected_amount' => number_format($collected / 100, 2, '.', ''),
                    'currency' => 'MAD',
                ],
                'occurred_at' => now(),
            ]);

            $suborder = $locked->cooperativeOrder()->firstOrFail();
            $this->orderStatusUpdater->markDelivered($suborder, $actor);

            return $locked->refresh();
        }, 3);
    }

    private function transition(DeliveryMission $mission, User $actor, string $from, string $to): DeliveryMission
    {
        return DB::transaction(function () use ($mission, $actor, $from, $to): DeliveryMission {
            $locked = DeliveryMission::query()->whereKey($mission->getKey())->lockForUpdate()->firstOrFail();
            $this->authorizeCarrier($locked, $actor);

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
                'actor_user_id' => (string) $actor->getKey(),
                'metadata' => [],
                'occurred_at' => now(),
            ]);

            if ($to === 'picking') {
                $suborder = $locked->cooperativeOrder()->firstOrFail();
                $this->orderStatusUpdater->markShipped($suborder, $actor);
            }

            return $locked->refresh();
        }, 3);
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

    private function authorizeCarrier(DeliveryMission $mission, User $actor): void
    {
        abort_unless($actor->hasRole('delivery_carrier'), 403);

        $carrier = DeliveryCarrier::query()
            ->where('user_id', (string) $actor->getKey())
            ->where('is_global', true)
            ->where('is_active', true)
            ->first();

        abort_unless(
            $carrier !== null && (string) $mission->carrier_id === (string) $carrier->getKey(),
            403,
        );
    }
}
