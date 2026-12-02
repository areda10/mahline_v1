<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\Invoice;
use App\Domains\Orders\Contracts\ConfirmedCooperativeOrderInvoiceSnapshotReader;

final class InvoiceReconciliationService
{
    public function __construct(
        private readonly InvoiceIssuanceService $invoices,
        private readonly ConfirmedCooperativeOrderInvoiceSnapshotReader $snapshots,
    ) {}

    /**
     * Backfill missing invoices for this customer's previously confirmed suborders.
     * Orders owns the order/item read model; Finance owns invoice idempotency.
     */
    public function reconcileCustomer(string $customerId): void
    {
        $existingSuborderIds = Invoice::query()
            ->where('customer_id', $customerId)
            ->pluck('cooperative_order_id')
            ->flip();

        foreach ($this->snapshots->forCustomer($customerId) as $snapshot) {
            $suborderId = (string) $snapshot['cooperative_order_id'];

            if ($existingSuborderIds->has($suborderId)) {
                continue;
            }

            $this->invoices->issue($snapshot);
            $existingSuborderIds->put($suborderId, true);
        }
    }
}
