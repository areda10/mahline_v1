<?php

declare(strict_types=1);

namespace App\\Domains\\Finance\\Listeners;

use App\\Domains\\Finance\\Services\\CodReceiptIssuanceService;
use App\\Domains\\Orders\\Contracts\\OrderDeliveryDetailsReader;
use App\\Domains\\Orders\\Events\\CooperativeOrderCancelled;

final class FinalizeCodReceiptAfterCooperativeOrderCancellation
{
    public function __construct(
        private readonly OrderDeliveryDetailsReader $deliveryDetails,
        private readonly CodReceiptIssuanceService $receipts,
    ) {}

    public function handle(CooperativeOrderCancelled $event): void
    {
        $details = $this->deliveryDetails->forSuborders([$event->cooperativeOrderId])[$event->cooperativeOrderId] ?? null;

        if ($details === null) {
            return;
        }

        // A cancelled suborder is no longer part of the expected COD collection
        // count. Re-evaluate the immutable final receipt after the cancellation
        // event has committed in Orders.
        $this->receipts->issueFinalIfComplete([
            'order_id' => $details->orderId,
            'customer_id' => $details->customerId,
            'order_reference' => $details->orderReference,
            'expected_suborder_count' => $details->cooperativeOrderCount,
        ]);
    }
}
