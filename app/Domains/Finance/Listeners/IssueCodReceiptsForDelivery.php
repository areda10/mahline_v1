<?php

declare(strict_types=1);

namespace App\Domains\Finance\Listeners;

use App\Domains\Delivery\Events\DeliveryCodCollected;
use App\Domains\Finance\Services\CodReceiptIssuanceService;

final class IssueCodReceiptsForDelivery
{
    public function __construct(private readonly CodReceiptIssuanceService $receipts) {}

    public function handle(DeliveryCodCollected $event): void
    {
        $this->receipts->issueForDeliveredSuborder($event->delivery);
    }
}
