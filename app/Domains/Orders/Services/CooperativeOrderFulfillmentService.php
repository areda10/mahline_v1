<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Events\CooperativeOrderReadyForShipment;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Orders\Notifications\OrderPreparationStartedNotification;
use App\Domains\Orders\Notifications\OrderReadyForShipmentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CooperativeOrderFulfillmentService
{
    public function __construct(
        private readonly OrderStatusAggregationService $statusAggregation,
        private readonly InventoryReservationManager $inventoryReservations,
    ) {}

    public function startPreparation(CooperativeOrder $cooperativeOrder, User $actor, ?string $reason = null): CooperativeOrder
    {
        return $this->transition($cooperativeOrder, $actor, CooperativeOrderStatus::CONFIRMED, CooperativeOrderStatus::PREPARING, $reason);
    }

    public function markReadyForShipment(CooperativeOrder $cooperativeOrder, User $actor, ?string $reason = null): CooperativeOrder
    {
        return $this->transition($cooperativeOrder, $actor, CooperativeOrderStatus::PREPARING, CooperativeOrderStatus::READY_FOR_SHIPMENT, $reason);
    }

    private function transition(
        CooperativeOrder $cooperativeOrder,
        User $actor,
        CooperativeOrderStatus $from,
        CooperativeOrderStatus $to,
        ?string $reason = null,
    ): CooperativeOrder {
        $this->authorizeFulfillment($actor, $cooperativeOrder);

        return DB::transaction(function () use ($cooperativeOrder, $actor, $from, $to, $reason): CooperativeOrder {
            $locked = CooperativeOrder::query()
                ->whereKey($cooperativeOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== $from) {
                throw ValidationException::withMessages([
                    'cooperative_order' => ['Cette transition de préparation n’est pas autorisée pour le statut actuel.'],
                ]);
            }

            if ($to === CooperativeOrderStatus::READY_FOR_SHIPMENT) {
                try {
                    // The physical stock leaves the available inventory ledger when preparation is
                    // complete, before a delivery mission can be assigned to the carrier.
                    $this->inventoryReservations->consumeForSuborder(
                        (string) $locked->getKey(),
                        hash('sha256', (string) $locked->getKey().'|ready-for-shipment-consume|v1'),
                        (string) $actor->getKey(),
                    );
                } catch (InventoryReservationConflict $exception) {
                    report($exception);

                    throw ValidationException::withMessages([
                        'cooperative_order' => [__('operations.reservation_consume_before_shipment_failed')],
                    ]);
                }
            }

            $locked->status = $to;
            $locked->forceFill(['updated_by' => (string) $actor->getKey()])->save();

            $actorRole = $actor->hasRole('super_admin_root')
                ? 'super_admin_root'
                : ($actor->hasRole('super_admin')
                    ? 'super_admin'
                    : ($actor->hasRole('cooperative_admin') ? 'cooperative_admin' : 'user'));

            OrderStatusHistory::query()->create([
                'subject_type' => 'cooperative_order',
                'subject_id' => (string) $locked->getKey(),
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_id' => (string) $actor->getKey(),
                'actor_role' => $actorRole,
                'reason' => $reason === null ? null : trim($reason),
                'metadata' => ['workflow' => 'cooperative_fulfillment'],
                'occurred_at' => now(),
            ]);

            $order = Order::query()->with('customer')->findOrFail($locked->order_id);

            $this->statusAggregation->refresh(
                $order,
                $actor,
                'Agrégation après transition de préparation de la sous-commande.',
            );

            if ($to === CooperativeOrderStatus::READY_FOR_SHIPMENT) {
                DB::afterCommit(static function () use ($locked, $to): void {
                    event(new CooperativeOrderReadyForShipment(
                        (string) $locked->getKey(),
                        $to->value,
                        (string) $locked->grand_total,
                    ));
                });
            }

            $customer = $order->customer;
            if ($customer !== null) {
                DB::afterCommit(static function () use ($customer, $locked, $to): void {
                    if ($to === CooperativeOrderStatus::PREPARING) {
                        $customer->notify(new OrderPreparationStartedNotification($locked));
                    } elseif ($to === CooperativeOrderStatus::READY_FOR_SHIPMENT) {
                        $customer->notify(new OrderReadyForShipmentNotification($locked));
                    }
                });
            }

            return $locked->refresh();
        }, 3);
    }

    private function authorizeFulfillment(User $actor, CooperativeOrder $cooperativeOrder): void
    {
        // Root has global operational authority, but still uses the exact same
        // domain workflow so inventory/delivery listeners and customer notices run.
        if ($actor->hasRole('super_admin_root')) {
            return;
        }

        if ($actor->hasRole('super_admin')) {
            abort_unless(
                $actor->cooperatives()->whereKey($cooperativeOrder->cooperative_id)->exists(),
                403,
            );

            return;
        }

        abort_unless($actor->hasAnyRole(['cooperative_admin', 'user']), 403);
        abort_unless(
            $actor->cooperative_id !== null
                && (string) $actor->cooperative_id === (string) $cooperativeOrder->cooperative_id,
            403,
        );
    }
}
