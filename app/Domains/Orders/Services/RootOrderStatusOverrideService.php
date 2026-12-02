<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RootOrderStatusOverrideService
{
    public function __construct(private readonly InventoryReservationManager $inventoryReservations) {}

    public function updateOrder(Order $order, User $root, OrderStatus $status, string $reason): Order
    {
        $this->assertRoot($root);
        $reason = $this->reason($reason);

        return DB::transaction(function () use ($order, $root, $status, $reason): Order {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if ($from === $status) {
                throw ValidationException::withMessages(['status' => ['La commande possède déjà ce statut.']]);
            }

            $locked->status = $status;
            if ($status === OrderStatus::CONFIRMED && $locked->confirmed_at === null) {
                $locked->confirmed_at = now();
            }
            if ($status === OrderStatus::CANCELLED) {
                $locked->cancelled_at = now();
                $locked->cancellation_reason = $reason;
            } elseif ($locked->cancelled_at !== null) {
                $locked->cancelled_at = null;
                $locked->cancellation_reason = null;
            }

            $locked->forceFill(['updated_by' => (string) $root->getKey()])->save();
            $this->history('order', (string) $locked->getKey(), $from->value, $status->value, $root, $reason, [
                'root_manual_status_override' => true,
            ]);

            return $locked->refresh();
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
                $this->inventoryReservations->releaseForSuborder(
                    (string) $locked->getKey(),
                    hash('sha256', (string) $locked->getKey().'|root-release|'.$status->value.'|v1'),
                    'Libération du stock après intervention Root : '.$reason,
                    (string) $root->getKey(),
                );
            }

            $locked->forceFill(['updated_by' => (string) $root->getKey()])->save();
            $this->history('cooperative_order', (string) $locked->getKey(), $from->value, $status->value, $root, $reason, [
                'root_manual_status_override' => true,
                'parent_order_id' => (string) $locked->order_id,
            ]);

            // Parent order state is recalculated from the suborders so the
            // aggregate does not remain stale after a Root correction.
            $order = Order::query()->whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            app(OrderStatusAggregationService::class)->refresh($order, $root, 'Mise à jour Root du statut de sous-commande : '.$reason);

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
