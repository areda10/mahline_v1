<?php

declare(strict_types=1);

namespace App\Domains\Orders\Contracts;

use App\Domains\Orders\DTOs\DeliveryOrderDetails;

interface OrderDeliveryDetailsReader
{
    /**
     * @param  list<string>  $cooperativeOrderIds
     * @return array<string, DeliveryOrderDetails> Keyed by cooperative order ID.
     */
    public function forSuborders(array $cooperativeOrderIds): array;
}
