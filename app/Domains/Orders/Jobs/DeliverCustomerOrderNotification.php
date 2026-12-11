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
use Illuminate\Support\Str;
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

    public int $timeout = 60;

    public bool $failOnTimeout = true;

    public int $uniqueFor = 180;

    private ?string $leaseToken = null;

    private const LEASE_SECONDS = 180;

    public function __construct(public readonly string $outboxId) {}

    public function uniqueId(): string
    {
        return $this->outboxId;
    }

    public function handle(): void
    {
        $this->leaseToken = (string) Str::uuid();

        $row = DB::transaction(function (): ?object {
            $outbox = DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->lockForUpdate()
                ->first();

            // A running attempt is never claimable, even when its queue job is redelivered.
            if ($outbox === null || $outbox->status !== 'queued') {
                return null;
            }

            $updated = DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->where('status', 'queued')
                ->update([
                    'status' => 'sending',
                    'lease_token' => $this->leaseToken,
                    'lease_expires_at' => now()->addSeconds(self::LEASE_SECONDS),
                    'attempts' => DB::raw('attempts + 1'),
                    'last_error' => null,
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                return null;
            }

            return $outbox;
        }, 3);

        if ($row === null) {
            $this->leaseToken = null;

            return;
        }

        try {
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
                    'notifications.order_confirmed_title',
                    'notifications.order_confirmed_message',
                ),
                'order.shipped' => new CustomerOrderLifecycleNotification(
                    $order,
                    'order.shipped',
                    'notifications.order_shipped_title',
                    'notifications.order_shipped_message',
                    $suborder,
                ),
                'order.delivered' => new CustomerOrderLifecycleNotification(
                    $order,
                    'order.delivered',
                    'notifications.order_delivered_title',
                    'notifications.order_delivered_message',
                    $suborder,
                ),
                'order.suborder_cancelled' => new CustomerOrderLifecycleNotification(
                    $order,
                    'order.suborder_cancelled',
                    'notifications.order_suborder_cancelled_title',
                    'notifications.order_suborder_cancelled_message',
                    $suborder,
                ),
                default => throw new \InvalidArgumentException('Unsupported customer order notification event: '.$row->event),
            };

            // Recheck ownership immediately before the external/database side effect.
            // A worker whose lease expired or was reclaimed must not send.
            $ownsLease = DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->where('status', 'sending')
                ->where('lease_token', $this->leaseToken)
                ->where('lease_expires_at', '>', now())
                ->exists();

            if (! $ownsLease) {
                return;
            }

            // Keep database notification identity stable across outbox retries.
            $notification->id = (string) $row->id;
            Notification::sendNow($recipient, $notification, [$row->channel]);

            DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->where('status', 'sending')
                ->where('lease_token', $this->leaseToken)
                ->where('lease_expires_at', '>', now())
                ->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'lease_token' => null,
                    'lease_expires_at' => null,
                    'last_error' => null,
                    'updated_at' => now(),
                ]);
        } catch (Throwable $exception) {
            // Release only this attempt's lease. A stale worker cannot fail a newer attempt.
            $attempts = (int) DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->where('lease_token', $this->leaseToken)
                ->value('attempts');

            $delay = [60, 300, 900][min(max($attempts - 1, 0), 2)];

            DB::table('customer_order_notification_outbox')
                ->where('id', $this->outboxId)
                ->where('status', 'sending')
                ->where('lease_token', $this->leaseToken)
                ->update([
                    'status' => 'failed',
                    'available_at' => now()->addSeconds($delay),
                    'lease_token' => null,
                    'lease_expires_at' => null,
                    'last_error' => mb_substr($exception->getMessage(), 0, 4000),
                    'updated_at' => now(),
                ]);

            throw $exception;
        } finally {
            $this->leaseToken = null;
        }
    }

    public function failed(?Throwable $exception): void
    {
        // The lease may already belong to a later attempt. Never mutate an outbox
        // row here without the token that owned the side effect.
        report($exception ?? new \RuntimeException('Customer order notification job failed.'));
    }
}
