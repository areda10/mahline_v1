<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CustomerOrderNotificationOutbox
{
    public function record(
        User $recipient,
        Order $order,
        string $event,
        ?CooperativeOrder $cooperativeOrder = null,
        ?string $reason = null,
    ): void {
        $channels = in_array($event, [
            'order.created',
            'order.confirmed',
            'order.customer_cancelled',
            'order.shipped',
            'order.delivered',
            'order.suborder_cancelled',
        ], true) ? ['database', 'mail'] : ['database'];

        $subjectId = $cooperativeOrder === null
            ? (string) $order->getKey()
            : (string) $cooperativeOrder->getKey();

        foreach ($channels as $channel) {
            $dispatchKey = hash('sha256', implode('|', [
                (string) $recipient->getKey(),
                $event,
                $subjectId,
                $channel,
            ]));

            DB::table('customer_order_notification_outbox')->insertOrIgnore([
                'id' => (string) Str::ulid(),
                'dispatch_key' => $dispatchKey,
                'recipient_id' => (string) $recipient->getKey(),
                'order_id' => (string) $order->getKey(),
                'cooperative_order_id' => $cooperativeOrder === null ? null : (string) $cooperativeOrder->getKey(),
                'event' => $event,
                'reason' => $reason,
                'channel' => $channel,
                'status' => 'pending',
                'attempts' => 0,
                'available_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
