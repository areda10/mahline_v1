<?php

declare(strict_types=1);

namespace App\Domains\Orders\Events;

final readonly class CooperativeOrderReadyForShipment
{
    public function __construct(
        public string $cooperativeOrderId,
        public string $status,
        public string $codExpectedAmount,
    ) {}
}
