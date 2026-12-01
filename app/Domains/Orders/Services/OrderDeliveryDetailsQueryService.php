<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\DTOs\DeliveryOrderDetails;
use App\Domains\Orders\Models\CooperativeOrder;

final class OrderDeliveryDetailsQueryService implements OrderDeliveryDetailsReader
{
    public function forSuborders(array $cooperativeOrderIds): array
    {
        if ($cooperativeOrderIds === []) {
            return [];
        }

        return CooperativeOrder::query()
            ->whereIn('id', array_values(array_unique($cooperativeOrderIds)))
            ->with(['order.customer', 'cooperative', 'items'])
            ->get()
            ->mapWithKeys(function (CooperativeOrder $suborder): array {
                $order = $suborder->order;
                $customer = $order?->customer;

                $items = $suborder->items->map(static function ($item): array {
                    $snapshot = $item->product_snapshot ?? [];

                    return [
                        'name' => (string) ($snapshot['product_name'] ?? $snapshot['name'] ?? 'Article'),
                        'variant' => isset($snapshot['variant_label']) ? (string) $snapshot['variant_label'] : null,
                        'quantity' => (string) $item->quantity,
                        'unit' => (string) ($snapshot['unit_label'] ?? $item->unit ?? ''),
                        'line_total' => (string) $item->line_total,
                    ];
                })->values()->all();

                $details = new DeliveryOrderDetails(
                    cooperativeOrderId: (string) $suborder->getKey(),
                    cooperativeOrderReference: (string) $suborder->reference,
                    orderReference: (string) ($order?->reference ?? ''),
                    customerName: (string) ($customer?->display_name ?? 'Client'),
                    customerTelephone: $customer?->telephone === null ? null : (string) $customer->telephone,
                    cooperativeName: (string) ($suborder->cooperative?->name ?? 'Coopérative'),
                    address: is_array($order?->delivery_address_snapshot) ? $order->delivery_address_snapshot : [],
                    items: $items,
                    itemsSubtotal: (string) $suborder->items_subtotal,
                    deliveryFee: (string) $suborder->delivery_fee,
                    grandTotal: (string) $suborder->grand_total,\n                    orderId: (string) $suborder->order_id,\n                    customerId: (string) ($order?->customer_id ?? ''),\n                    cooperativeId: (string) $suborder->cooperative_id,\n                    cooperativeOrderCount: $order?->cooperativeOrders()->whereIn('status', ['confirmed', 'preparing', 'ready_for_shipment', 'shipped', 'delivered'])->count() ?? 1,
                );

                return [(string) $suborder->getKey() => $details];
            })
            ->all();
    }
}
