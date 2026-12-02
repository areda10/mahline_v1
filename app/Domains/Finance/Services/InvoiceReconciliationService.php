<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\OrderItem;

final class InvoiceReconciliationService
{
    public function __construct(private readonly InvoiceIssuanceService $invoices) {}

    /**
     * Backfill invoices for this customer's previously confirmed suborders.
     * Existing invoices are preserved by the idempotent issuance service.
     */
    public function reconcileCustomer(User $customer): void
    {
        CooperativeOrder::query()
            ->whereNotNull('confirmed_at')
            ->whereNotExists(static fn ($query) => $query
                ->selectRaw('1')
                ->from('finance_invoices')
                ->whereColumn('finance_invoices.cooperative_order_id', 'cooperative_orders.id'))
            ->whereHas('order', static fn ($query) => $query->where('customer_id', (string) $customer->getKey()))
            ->with(['order.customer', 'cooperative', 'items'])
            ->orderBy('id')
            ->chunkById(100, function ($suborders): void {
                foreach ($suborders as $suborder) {
                    $order = $suborder->order;

                    if ($order === null) {
                        continue;
                    }

                    $items = $suborder->items
                        ->filter(static fn (OrderItem $item): bool => $item->status->value === 'active')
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
                        continue;
                    }

                    $this->invoices->issue([
                        'order_id' => (string) $order->getKey(),
                        'cooperative_order_id' => (string) $suborder->getKey(),
                        'cooperative_id' => (string) $suborder->cooperative_id,
                        'customer_id' => (string) $order->customer_id,
                        'order_reference' => (string) $order->reference,
                        'cooperative_order_reference' => (string) $suborder->reference,
                        'cooperative_name' => (string) ($suborder->cooperative?->name ?? 'Coopérative'),
                        'customer_name' => (string) ($order->customer?->display_name ?? 'Client'),
                        'customer_telephone' => $order->customer?->telephone === null ? null : (string) $order->customer->telephone,
                        'delivery_address' => is_array($order->delivery_address_snapshot) ? $order->delivery_address_snapshot : [],
                        'currency' => (string) $order->currency,
                        'items_subtotal' => (string) $suborder->items_subtotal,
                        'delivery_fee' => (string) $suborder->delivery_fee,
                        'grand_total' => (string) $suborder->grand_total,
                        'issued_at' => $suborder->confirmed_at?->toIso8601String(),
                        'items' => $items,
                    ]);
                }
            });
    }
}
