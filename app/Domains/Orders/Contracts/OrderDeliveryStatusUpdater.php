<?php

declare(strict_types=1);

namespace App\Domains\Orders\Contracts;

use App\Domains\Identity\Users\Models\User;

interface OrderDeliveryStatusUpdater
{
    public function markShipped(string $cooperativeOrderId, string $actorUserId): void;

    public function markDelivered(string $cooperativeOrderId, string $actorUserId): void;

    public function markDeliveredByRoot(string $cooperativeOrderId, User $root, string $reason): void;
}
