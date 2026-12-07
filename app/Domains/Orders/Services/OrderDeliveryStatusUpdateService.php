<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Contracts\OrderDeliveryStatusUpdater;
use App\Shared\Contracts\OrderSafetyHoldManager;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Orders\Notifications\CustomerOrderLifecycleNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderDeliveryStatusUpdateService implements OrderDeliveryStatusUpdater
{
    public function __construct(
        private readonly OrderStatusAggregationService $aggregation,
        private readonly OrderSafetyHoldManager $safetyHolds,
    ) {}

    public function markShipped(string $cooperativeOrderId, string $actorUserId): void
    {
        $this->record($cooperativeOrderId, $actorUserId, CooperativeOrderStatus::READY_FOR_SHIPMENT, CooperativeOrderStatus::SHIPPED);
    }

    public function markDelivered(string $cooperativeOrderId, string $actorUserId): void
    {
        $this->record($cooperativeOrderId, $actorUserId, CooperativeOrderStatus::SHIPPED, CooperativeOrderStatus::DELIVERED);
    }

    public function markDeliveredByRoot(string $cooperativeOrderId, User $root, string $reason): void
    {
        abort_unless($root->hasRole('super_admin_root'), 403);

        DB::transaction(function () use ($cooperativeOrderId, $root, $reason): void {
            $locked = CooperativeOrder::query()->whereKey($cooperativeOrderId)->lockForUpdate()->firstOrFail();
            $this->safetyHolds->assertCanShip((string) $locked->getKey());
            $from = $locked->status;
            if (! in_array($from, [CooperativeOrderStatus::READY_FOR_SHIPMENT, CooperativeOrderStatus::SHIPPED], true)) {
                throw ValidationException::withMessages(['mission' => ['La sous-commande doit être prête à l’envoi ou prise en charge pour être déclarée livrée.']]);
            }

            $locked->forceFill([
                'status' => CooperativeOrderStatus::DELIVERED,
                'updated_by' => (string) $root->getKey(),
            ])->save();

            OrderStatusHistory::query()->create([
                'subject_type' => 'cooperative_order',
                'subject_id' => (string) $locked->getKey(),
                'from_status' => $from->value,
                'to_status' => CooperativeOrderStatus::DELIVERED->value,
                'actor_id' => (string) $root->getKey(),
                'actor_role' => 'super_admin_root',
                'reason' => 'Confirmation transporteur par téléphone : '.$reason,
                'metadata' => ['workflow' => 'root_carrier_confirmation', 'carrier_confirmation' => true],
                'occurred_at' => now(),
            ]);

            $order = Order::query()->with('customer')->findOrFail($locked->order_id);
            $this->aggregation->refresh($order, $root, 'Livraison confirmée par Root après confirmation du transporteur.');
            if ($order->customer !== null) {
                $customer = $order->customer;
                DB::afterCommit(static function () use ($customer, $order, $locked): void {
                    $customer->notify(new CustomerOrderLifecycleNotification(
                        $order,
                        'order.delivered',
                        'Votre sous-commande a été livrée',
                        'La livraison de votre sous-commande a été confirmée.',
                        $locked,
                    ));
                });
            }
        }, 3);
    }

    private function record(string $cooperativeOrderId, string $actorUserId, CooperativeOrderStatus $from, CooperativeOrderStatus $to): void
    {
        DB::transaction(function () use ($cooperativeOrderId, $actorUserId, $from, $to): void {
            $actor = User::query()->whereKey($actorUserId)->firstOrFail();
            abort_unless($actor->hasRole('delivery_carrier'), 403);
            $locked = CooperativeOrder::query()->whereKey($cooperativeOrderId)->lockForUpdate()->firstOrFail();
            $this->safetyHolds->assertCanShip((string) $locked->getKey());

            if ($locked->status !== $from) {
                throw ValidationException::withMessages([
                    'mission' => ['Le statut commercial de cette sous-commande ne permet pas cette étape logistique.'],
                ]);
            }

            $locked->forceFill([
                'status' => $to,
                'updated_by' => (string) $actor->getKey(),
            ])->save();

            OrderStatusHistory::query()->create([
                'subject_type' => 'cooperative_order',
                'subject_id' => (string) $locked->getKey(),
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_id' => (string) $actor->getKey(),
                'actor_role' => 'delivery_carrier',
                'reason' => null,
                'metadata' => ['workflow' => 'delivery_mission'],
                'occurred_at' => now(),
            ]);

            $order = Order::query()->with('customer')->findOrFail($locked->order_id);
            $this->aggregation->refresh($order, $actor, 'Mise à jour du statut après événement Delivery.');

            $customer = $order->customer;
            if ($customer !== null) {
                $event = $to === CooperativeOrderStatus::SHIPPED ? 'order.shipped' : 'order.delivered';
                $title = $to === CooperativeOrderStatus::SHIPPED ? 'Votre sous-commande est prise en charge' : 'Votre sous-commande a été livrée';
                $message = $to === CooperativeOrderStatus::SHIPPED
                    ? 'Le transporteur a récupéré votre sous-commande.'
                    : 'Le transporteur a confirmé la remise de votre sous-commande.';
                DB::afterCommit(static function () use ($customer, $order, $event, $title, $message, $locked): void {
                    $customer->notify(new CustomerOrderLifecycleNotification($order, $event, $title, $message, $locked));
                });
            }
        }, 3);
    }
}
