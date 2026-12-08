<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Orders\Notifications\CustomerOrderLifecycleNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RootOrderStatusOverrideService
{
    public function __construct(
        private readonly InventoryReservationManager $inventoryReservations,
        private readonly OrderItemCancellationService $orderItems,
        private readonly OrderTotalsAggregationService $orderTotals,
        private readonly OrderStatusAggregationService $statusAggregation,
    ) {}

    public function updateOrder(Order $order, User $root, OrderStatus $status, string $reason): Order
    {
        $this->assertRoot($root);
        $reason = $this->reason($reason);

        if ($status !== OrderStatus::CANCELLED) {
            throw ValidationException::withMessages([
                'status' => ['Le statut global est calculé à partir des sous-commandes. Pour modifier le workflow, intervenez sur chaque sous-commande ; seule l’annulation globale est propagée automatiquement.'],
            ]);
        }

        return DB::transaction(function () use ($order, $root, $reason): Order {
            // All order lifecycle workflows acquire locks in the same order:
            // cooperative suborders (stable ID order), then the parent order.
            // This avoids the parent→child inversion that could deadlock against
            // customer/cooperative actions, which lock a suborder before its parent.
            $suborders = CooperativeOrder::query()
                ->where('order_id', $order->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($suborders->isEmpty()) {
                throw ValidationException::withMessages(['status' => ['Une commande sans sous-commande ne peut pas être annulée par ce workflow.']]);
            }

            if (! $suborders->contains(static fn (CooperativeOrder $suborder): bool => in_array($suborder->status, [
                CooperativeOrderStatus::AWAITING_COOPERATIVE,
                CooperativeOrderStatus::CONFIRMED,
                CooperativeOrderStatus::PREPARING,
                CooperativeOrderStatus::READY_FOR_SHIPMENT,
            ], true))) {
                throw ValidationException::withMessages(['status' => ['Aucune sous-commande ne peut encore être annulée dans cette commande.']]);
            }

            foreach ($suborders as $suborder) {
                if (in_array($suborder->status, [CooperativeOrderStatus::SHIPPED, CooperativeOrderStatus::DELIVERED, CooperativeOrderStatus::RETURNED], true)) {
                    throw ValidationException::withMessages(['status' => ['Annulation globale impossible : une sous-commande est déjà prise en charge, livrée ou en retour.']]);
                }
            }

            foreach ($suborders as $suborder) {
                if (in_array($suborder->status, [CooperativeOrderStatus::CANCELLED, CooperativeOrderStatus::REFUSED, CooperativeOrderStatus::EXPIRED], true)) {
                    continue;
                }
                $this->updateSuborder($suborder, $root, CooperativeOrderStatus::CANCELLED, $reason);
            }

            return Order::query()->whereKey($locked->getKey())->firstOrFail();
        }, 3);
    }

    public function updateSuborder(CooperativeOrder $suborder, User $root, CooperativeOrderStatus $status, string $reason): CooperativeOrder
    {
        $this->assertRoot($root);
        $reason = $this->reason($reason);

        return DB::transaction(function () use ($suborder, $root, $status, $reason): CooperativeOrder {
            $locked = CooperativeOrder::query()->whereKey($suborder->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if ($from === $status) {
                throw ValidationException::withMessages(['status' => ['La sous-commande possède déjà ce statut.']]);
            }

            $allowedPreviousStatuses = match ($status) {
                // Decisions, expiration and fulfillment each have dedicated domain workflows.
                CooperativeOrderStatus::CONFIRMED,
                CooperativeOrderStatus::REFUSED,
                CooperativeOrderStatus::EXPIRED,
                CooperativeOrderStatus::PREPARING,
                CooperativeOrderStatus::READY_FOR_SHIPMENT => [],
                CooperativeOrderStatus::CANCELLED => [
                    CooperativeOrderStatus::AWAITING_COOPERATIVE,
                    CooperativeOrderStatus::CONFIRMED,
                    CooperativeOrderStatus::PREPARING,
                    CooperativeOrderStatus::READY_FOR_SHIPMENT,
                ],
                CooperativeOrderStatus::SHIPPED,
                CooperativeOrderStatus::DELIVERED,
                CooperativeOrderStatus::RETURNED => [],
                default => [],
            };

            if (! in_array($from, $allowedPreviousStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => ['Cette transition Root doit passer par le service métier dédié (décision, préparation ou livraison).'],
                ]);
            }

            if ($status === CooperativeOrderStatus::CANCELLED && in_array($from, [CooperativeOrderStatus::SHIPPED, CooperativeOrderStatus::DELIVERED], true)) {
                throw ValidationException::withMessages(['status' => ['Une sous-commande déjà prise en charge ou livrée ne peut pas être annulée par une simple intervention Root.']]);
            }

            $locked->status = $status;
            if (in_array($status, [CooperativeOrderStatus::CONFIRMED, CooperativeOrderStatus::PREPARING, CooperativeOrderStatus::READY_FOR_SHIPMENT, CooperativeOrderStatus::SHIPPED, CooperativeOrderStatus::DELIVERED], true)) {
                $locked->confirmed_at ??= now();
            }
            if ($status !== CooperativeOrderStatus::AWAITING_COOPERATIVE) {
                $locked->responded_at ??= now();
            }
            if ($status === CooperativeOrderStatus::REFUSED) {
                $locked->refused_at = now();
                $locked->refusal_reason = $reason;
            } elseif ($locked->refused_at !== null) {
                $locked->refused_at = null;
                $locked->refusal_reason = null;
            }
            if ($status === CooperativeOrderStatus::CANCELLED) {
                $locked->safety_cancelled_at = now();
                $this->orderItems->cancelActiveItems($locked, (string) $root->getKey(), $reason);
                $locked->safety_cancellation_reason = $reason;
            }

            if (in_array($status, [
                CooperativeOrderStatus::REFUSED,
                CooperativeOrderStatus::EXPIRED,
                CooperativeOrderStatus::CANCELLED,
            ], true) && ! in_array($from, [
                CooperativeOrderStatus::REFUSED,
                CooperativeOrderStatus::EXPIRED,
                CooperativeOrderStatus::CANCELLED,
                CooperativeOrderStatus::DELIVERED,
            ], true)) {
                $reservation = InventoryReservation::query()
                    ->where('cooperative_order_id', (string) $locked->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($reservation?->status === InventoryReservationStatus::ACTIVE->value) {
                    $this->inventoryReservations->releaseForSuborder(
                        (string) $locked->getKey(),
                        hash('sha256', (string) $locked->getKey().'|root-release|'.$status->value.'|v1'),
                        'Libération du stock après intervention Root : '.$reason,
                        (string) $root->getKey(),
                    );
                } elseif ($status === CooperativeOrderStatus::CANCELLED && $reservation?->status === InventoryReservationStatus::CONSUMED->value) {
                    $this->inventoryReservations->restoreAfterSafetyCancellation(
                        (string) $locked->getKey(),
                        hash('sha256', (string) $locked->getKey().'|root-safety-return|v1'),
                        'Retour de stock après annulation de sécurité par Root : '.$reason,
                        (string) $root->getKey(),
                    );
                }
            }

            $locked->forceFill(['updated_by' => (string) $root->getKey()])->save();
            $this->history('cooperative_order', (string) $locked->getKey(), $from->value, $status->value, $root, $reason, [
                'root_manual_status_override' => true,
                'parent_order_id' => (string) $locked->order_id,
            ]);

            if ($status === CooperativeOrderStatus::CANCELLED) {
                DB::afterCommit(static function () use ($locked, $root, $reason): void {
                    event(new CooperativeOrderCancelled(
                        (string) $locked->getKey(),
                        (string) $root->getKey(),
                        $reason,
                    ));
                });
            }

            // Parent order state is recalculated from the suborders so the
            // aggregate does not remain stale after a Root correction.
            $order = Order::query()->whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            if ($status === CooperativeOrderStatus::CANCELLED) {
                $order = $this->orderTotals->refresh((string) $order->getKey(), (string) $root->getKey());
            }
            $this->statusAggregation->refresh($order, $root, 'Mise à jour Root du statut de sous-commande : '.$reason);

            if ($status === CooperativeOrderStatus::CANCELLED) {
                $order->loadMissing('customer');
                $customer = $order->customer;
                if ($customer !== null) {
                    DB::afterCommit(static function () use ($customer, $order, $locked): void {
                        $customer->notify(new CustomerOrderLifecycleNotification(
                            $order,
                            'order.suborder_cancelled',
                            'Une partie de votre commande a été annulée',
                            'Une sous-commande a été annulée par le service administratif.',
                            $locked,
                        ));
                    });
                }
            }

            return $locked->refresh();
        }, 3);
    }

    private function history(string $type, string $id, string $from, string $to, User $root, string $reason, array $metadata): void
    {
        OrderStatusHistory::query()->create([
            'subject_type' => $type,
            'subject_id' => $id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_id' => (string) $root->getKey(),
            'actor_role' => 'super_admin_root',
            'reason' => $reason,
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }

    private function assertRoot(User $actor): void
    {
        abort_unless($actor->hasRole('super_admin_root'), 403);
    }

    private function reason(string $reason): string
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['reason' => ['Le motif Root est obligatoire (3 caractères minimum).']]);
        }

        return $reason;
    }
}
