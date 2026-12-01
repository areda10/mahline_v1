<?php

declare(strict_types=1);

namespace App\Domains\Finance\Events;

final readonly class DeliveryCodCollected
{
    /** @param array<string, mixed> $delivery */
    public function __construct(public array $delivery) {}
}