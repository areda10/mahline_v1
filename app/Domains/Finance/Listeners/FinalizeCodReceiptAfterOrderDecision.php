<?php

declare(strict_types=1);

namespace App\Domains\Finance\Listeners;

use App\Domains\Finance\Services\CodReceiptIssuanceService;
use App\Domains\Orders\Events\CooperativeOrderDecisionRecorded;

final class FinalizeCodReceiptAfterOrderDecision
{
    public function __construct(private readonly CodReceiptIssuanceService $receipts) {}

    public function handle(CooperativeOrderDecisionRecorded $event): void
    {
        $this->receipts->issueFinalIfComplete($event->snapshot);
    }
}
