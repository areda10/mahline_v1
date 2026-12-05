<?php

declare(strict_types=1);

namespace App\Domains\Orders\Contracts;

interface ReadyForShipmentSuborderReader
{
    /**
     * @return iterable<array{cooperative_order_id: string, grand_total: string}>
     */
    public function forDeliveryReconciliation(): iterable;
}
