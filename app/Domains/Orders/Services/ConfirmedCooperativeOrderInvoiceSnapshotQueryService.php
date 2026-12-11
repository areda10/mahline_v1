<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Contracts\ConfirmedCooperativeOrderInvoiceSnapshotReader;
use App\Domains\Orders\Enums\OrderItemStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\OrderItem;

final class ConfirmedCooperativeOrderInvoiceSnapshotQueryService implements ConfirmedCooperativeOrderInvoiceSnapshotReader
{
    public function forCustomer(string $customerId): iterable
    {
        return CooperativeOrder::query()
            ->whereNotNull('confirmed_at')
            ->whereHas('order', static fn ($query) => $query->where('customer_id', $customerId))
            ->with(['order.customer', 'cooperative', 'items'])
            ->orderBy('id')
            ->lazyById(100)
            ->map(fn (CooperativeOrder $suborder): ?array => $this->snapshot($suborder))
            ->filter(static fn (?array $snapshot): bool => $snapshot !== null);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshot(CooperativeOrder $suborder): ?array
    {
        $order = $suborder->order;

        if ($order === null) {
            return null;
        }

        $items = $suborder->items
            ->filter(static fn (OrderItem $item): bool => $item->status === OrderItemStatus::ACTIVE)
            ->map(static function (OrderItem $item): array {
                return [
                    'product' => is_array($item->product_snapshot) ? $item->product_snapshot : [],
                    'quantity' => (string) $item->quantity,
                    'unit' => (string) $item->unit,
                    'unit_price' => (string) $item->unit_price,
                    'tax_rate' => (string) $item->tax_rate,
                    'tax_amount' => (string) $item->tax_amount,
                    'line_total' => (string) $item->line_total,
                ];
            })
            ->values()
            ->all();

        if ($items === []) {
            return null;
        }

        return [
            'order_id' => (string) $order->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'cooperative_id' => (string) $suborder->cooperative_id,
            'customer_id' => (string) $order->customer_id,
            'order_reference' => (string) $order->reference,
            'cooperative_order_reference' => (string) $suborder->reference,
            'cooperative_name' => (string) ($suborder->cooperative?->name ?? 'Coopérative'),
            'customer_name' => (string) ($order->customer?->display_name ?? 'Client'),
            'customer_email' => (string) ($order->customer?->email ?? ''),
            'customer_telephone' => $order->customer?->telephone === null ? null : (string) $order->customer->telephone,
            'customer_locale' => in_array($order->customer?->locale, ['fr', 'ar', 'en'], true) ? $order->customer->locale : 'fr',
            'delivery_address' => is_array($order->delivery_address_snapshot) ? $order->delivery_address_snapshot : [],
            'currency' => (string) $order->currency,
            'items_subtotal' => (string) $suborder->items_subtotal,
            'delivery_fee' => (string) $suborder->delivery_fee,
            'grand_total' => (string) $suborder->grand_total,
            'issued_at' => $suborder->confirmed_at?->toIso8601String(),
            'items' => $items,
        ];
    }
}
