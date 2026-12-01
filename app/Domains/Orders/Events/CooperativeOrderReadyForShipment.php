<?php

declare(strict_types=1);

namespace App\\Domains\\Orders\\Events;

use App\\Domains\\Orders\\Models\\CooperativeOrder;

final readonly class CooperativeOrderReadyForShipment
{
    public function __construct(public CooperativeOrder $cooperativeOrder) {}
}
