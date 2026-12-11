<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\DTOs\DeliveryOrderDetails;
use App\Domains\Orders\Enums\OrderItemStatus;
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
            ->with(['order.customer', 'cooperative', 'items' => static fn ($query) => $query->where('status', OrderItemStatus::ACTIVE)])
            ->get()
            ->mapWithKeys(function (CooperativeOrder $suborder): array {
                $order = $suborder->order;
                $customer = $order?->customer;

                $items = $suborder->items->map(static function ($item): array {
                    $snapshot = $item->product_snapshot ?? [];

                    return [
                        'name' => (string) ($snapshot['product_name'] ?? $snapshot['name'] ?? 'Article'),
                        'variant' => isset($snapshot['variant_label']) ? (string) $snapshot['variant_label'] : null,
                        'reference' => isset($snapshot['sku']) ? (string) $snapshot['sku'] : (isset($snapshot['product_slug']) ? (string) $snapshot['product_slug'] : (isset($snapshot['product_id']) ? (string) $snapshot['product_id'] : null)),
                        'reference_value' => isset($snapshot['reference_value']) ? (string) $snapshot['reference_value'] : null,
                        'unit_code' => (string) ($snapshot['unit'] ?? $item->unit ?? ''),
                        'unit_price' => (string) $item->unit_price,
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
                    grandTotal: (string) $suborder->grand_total,
                    orderId: (string) $suborder->order_id,
                    customerId: (string) ($order?->customer_id ?? ''),
                    cooperativeId: (string) $suborder->cooperative_id,
                    cooperativeOrderCount: $order?->cooperativeOrders()->whereNotIn('status', ['refused', 'expired', 'cancelled'])->count() ?? 1,
                );

                return [(string) $suborder->getKey() => $details];
            })
            ->all();
    }
}
