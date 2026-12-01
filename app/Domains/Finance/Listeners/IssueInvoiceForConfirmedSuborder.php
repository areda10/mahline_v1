<?php

declare(strict_types=1);

namespace App\Domains\Finance\Listeners;

use App\Domains\Finance\Services\InvoiceIssuanceService;
use App\Domains\Orders\Events\CooperativeOrderConfirmedForInvoicing;

final class IssueInvoiceForConfirmedSuborder
{
    public function __construct(private readonly InvoiceIssuanceService $invoices) {}

    public function handle(CooperativeOrderConfirmedForInvoicing $event): void
    {
        $this->invoices->issue($event->snapshot);
    }
}
