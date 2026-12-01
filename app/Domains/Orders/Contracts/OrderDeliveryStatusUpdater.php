<?php

declare(strict_types=1);

namespace App\Domains\Orders\Contracts;

use App\Domains\Identity\Users\Models\User;

interface OrderDeliveryStatusUpdater
{
    public function markShipped(string $cooperativeOrderId, User $actor): void;

    public function markDelivered(CooperativeOrder $suborder, User $actor): void;
}
