<?php

declare(strict_types=1);

namespace App\Domains\Finance\Listeners;

use App\Domains\Finance\Events\CooperativeOrderConfirmedForInvoicing;
use App\Domains\Finance\Services\InvoiceIssuanceService;

final class IssueInvoiceForConfirmedSuborder
{
    public function __construct(private readonly InvoiceIssuanceService $invoices) {}

    public function handle(CooperativeOrderConfirmedForInvoicing $event): void
    {
        $this->invoices->issue($event->snapshot);
    }
}