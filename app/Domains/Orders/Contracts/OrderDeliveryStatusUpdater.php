<?php

declare(strict_types=1);

namespace App\Domains\Orders\Contracts;


interface OrderDeliveryStatusUpdater
{
    public function markShipped(string $cooperativeOrderId, string $actorUserId): void;

    public function markDelivered(string $cooperativeOrderId, string $actorUserId): void;
}
