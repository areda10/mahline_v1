<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Orders\Notifications\CooperativeOrderWorkflowNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CustomerOrderCancellationService
{
    public function __construct(
        private readonly OrderStatusAggregationService $statusAggregation,
        private readonly OrderItemCancellationService $orderItems,
        private readonly OrderTotalsAggregationService $orderTotals,
    ) {}

    public function cancel(CooperativeOrder $cooperativeOrder, User $customer, string $reason): CooperativeOrder
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => ['Le motif de l’annulation est obligatoire.'],
            ]);
        }

        $cancelledSuborder = DB::transaction(function () use ($cooperativeOrder, $customer, $reason): CooperativeOrder {
            // Lock order rows in the same order as the cooperative response workflow:
            // suborder first, then parent order. This serializes a concurrent confirm/cancel.
            $locked = CooperativeOrder::query()
                ->whereKey($cooperativeOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($locked->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((string) $order->customer_id !== (string) $customer->getKey()) {
                abort(404);
            }

            if ($locked->status !== CooperativeOrderStatus::AWAITING_COOPERATIVE) {
                throw ValidationException::withMessages([
                    'cooperative_order' => ['Cette sous-commande ne peut plus être annulée par le client : la coopérative a déjà pris une décision.'],
                ]);
            }

            $fromStatus = $locked->status->value;
            $locked->status = CooperativeOrderStatus::CANCELLED;
            $locked->forceFill(['updated_by' => (string) $customer->getKey()])->save();

            $this->orderItems->cancelActiveItems($locked, (string) $customer->getKey(), $reason);

            OrderStatusHistory::query()->create([
                'subject_type' => 'cooperative_order',
                'subject_id' => (string) $locked->getKey(),
                'from_status' => $fromStatus,
                'to_status' => CooperativeOrderStatus::CANCELLED->value,
                'actor_id' => (string) $customer->getKey(),
                'actor_role' => 'customer',
                'reason' => $reason,
                'metadata' => ['action' => 'customer_cancellation'],
                'occurred_at' => now(),
            ]);

            $order = $this->orderTotals->refresh(
                (string) $order->getKey(),
                (string) $customer->getKey(),
            );

            $this->statusAggregation->refresh(
                $order,
                $customer,
                'Annulation client d’une sous-commande encore en attente.',
            );

            app(CustomerOrderNotificationOutbox::class)->record(
                $customer,
                $order,
                'order.customer_cancelled',
                $locked,
                $reason,
            );

            $locked->load(['order', 'cooperative']);
            $recipients = User::query()
                ->where('status', 'active')
                ->whereNotNull('email_verified_at')
                ->whereNull('emergency_locked_at')
                ->where('cooperative_id', (string) $locked->cooperative_id)
                ->whereHas('cooperative', static fn ($query) => $query->where('status', 'active'))
                ->whereHas('roles', static fn ($query) => $query
                    ->where('slug', 'cooperative_admin')
                    ->where('roles.is_active', true))
                ->get();

            // Database notifications share the cancellation transaction: either
            // the cancellation and its operational alerts commit together, or neither does.
            foreach ($recipients as $recipient) {
                $recipient->notify(new CooperativeOrderWorkflowNotification(
                    $locked,
                    'order.cancelled_by_customer',
                    'notifications.order_cancelled_by_customer_title',
                    'notifications.order_cancelled_by_customer_message',
                ));
            }

            return $locked->refresh();
        }, 3);

        // Dispatch only after the cancellation transaction has committed. Finance
        // listens to this event to re-evaluate whether the immutable final COD
        // receipt can now be issued with the reduced expected suborder count.
        event(new CooperativeOrderCancelled(
            cooperativeOrderId: (string) $cancelledSuborder->getKey(),
            actorUserId: (string) $customer->getKey(),
            reason: $reason,
        ));

        return $cancelledSuborder->load(['order', 'cooperative']);
    }
}
