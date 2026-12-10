<?php

declare(strict_types=1);

namespace App\Domains\Orders\Jobs;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Notifications\CustomerOrderCancelledNotification;
use App\Domains\Orders\Notifications\CustomerOrderLifecycleNotification;
use App\Domains\Orders\Notifications\OrderPreparationStartedNotification;
use App\Domains\Orders\Notifications\OrderReadyForShipmentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class DeliverCustomerOrderNotification implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public int $uniqueFor = 3600;

    public function __construct(public readonly string $outboxId) {}

    public function uniqueId(): string
    {
        return $this->outboxId;
    }

    public function handle(): void
    {
        $row = DB::transaction(function (): ?object {
            $outbox = DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->lockForUpdate()
                ->first();

            if ($outbox === null || ! in_array($outbox->status, ['queued', 'sending'], true)) {
                return null;
            }

            DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->update([
                    'status' => 'sending',
                    'attempts' => DB::raw('attempts + 1'),
                    'last_error' => null,
                    'updated_at' => now(),
                ]);

            return $outbox;
        }, 3);

        if ($row === null) {
            return;
        }

        $recipient = User::query()->findOrFail($row->recipient_id);
        $order = Order::query()->findOrFail($row->order_id);
        $suborder = $row->cooperative_order_id === null
            ? null
            : CooperativeOrder::query()->with(['cooperative', 'order'])->findOrFail($row->cooperative_order_id);

        $notification = match ($row->event) {
            'order.preparation_started' => new OrderPreparationStartedNotification($suborder),
            'order.ready_for_shipment' => new OrderReadyForShipmentNotification($suborder),
            'order.customer_cancelled' => new CustomerOrderCancelledNotification($suborder, (string) $row->reason),
            'order.created' => new CustomerOrderLifecycleNotification(
                $order,
                'order.created',
                'notifications.order_created_title',
                'notifications.order_created_message',
            ),
            'order.confirmed' => new CustomerOrderLifecycleNotification(
                $order,
                'order.confirmed',
                'Votre commande a été validée',
                'Les coopératives ont confirmé votre commande.',
            ),
            'order.shipped' => new CustomerOrderLifecycleNotification(
                $order,
                'order.shipped',
                'Votre sous-commande est prise en charge',
                'Le transporteur a récupéré votre sous-commande.',
                $suborder,
            ),
            'order.delivered' => new CustomerOrderLifecycleNotification(
                $order,
                'order.delivered',
                'Votre sous-commande a été livrée',
                'Le transporteur a confirmé la remise de votre sous-commande.',
                $suborder,
            ),
            'order.suborder_cancelled' => new CustomerOrderLifecycleNotification(
                $order,
                'order.suborder_cancelled',
                'Une partie de votre commande a été annulée',
                'Une sous-commande a été annulée par le service administratif.',
                $suborder,
            ),
            default => throw new \InvalidArgumentException('Unsupported customer order notification event: '.$row->event),
        };

        // Keep database notification identity stable across outbox retries.
        $notification->id = (string) $row->id;
        Notification::sendNow($recipient, $notification, [$row->channel]);

        DB::table('customer_order_notification_outbox')
            ->where('id', $this->outboxId)
            ->where('status', 'sending')
            ->update([
                'status' => 'sent',
                'sent_at' => now(),
                'last_error' => null,
                'updated_at' => now(),
            ]);
    }

    public function failed(?Throwable $exception): void
    {
        DB::table('customer_order_notification_outbox')
            ->where('id', $this->outboxId)
            ->where('status', '!=', 'sent')
            ->update([
                'status' => 'failed',
                'available_at' => now()->addMinutes(5),
                'last_error' => mb_substr($exception?->getMessage() ?? 'Échec de livraison de notification.', 0, 4000),
                'updated_at' => now(),
            ]);
    }
}
