<?php

declare(strict_types=1);

namespace App\Domains\Localization\Contracts;

interface CustomerCheckoutAddressListReader
{
    /**
     * @return list<array{id: string, label: string, is_primary: bool}>
     */
    public function listForCustomer(string $customerId): array;
}
