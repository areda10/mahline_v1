<?php

declare(strict_types=1);

namespace App\\Domains\\Orders\\Contracts;

use App\\Domains\\Identity\\Users\\Models\\User;
use App\\Domains\\Orders\\Models\\CooperativeOrder;

interface OrderDeliveryStatusUpdater
{
    public function markShipped(CooperativeOrder $suborder, User $actor): void;

    public function markDelivered(CooperativeOrder $suborder, User $actor): void;
}
