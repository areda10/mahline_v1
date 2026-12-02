<?php

declare(strict_types=1);

namespace App\Domains\Orders\Contracts;

interface ConfirmedCooperativeOrderInvoiceSnapshotReader
{
    /**
     * Read immutable invoice snapshots for this customer's confirmed suborders.
     *
     * @return iterable<array<string, mixed>>
     */
    public function forCustomer(string $customerId): iterable;
}
