<?php

declare(strict_types=1);

namespace App\Domains\Orders\Events;

final readonly class CooperativeOrderCancelled
{
    public function __construct(
        public string $cooperativeOrderId,
        public string $actorUserId,
        public string $reason,
    ) {}
}
