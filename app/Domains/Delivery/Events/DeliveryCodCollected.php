<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Events;

/**
 * Public immutable fact emitted after Delivery has committed an exact COD
 * collection and the delivered transition.
 */
final readonly class DeliveryCodCollected
{
    /** @param array<string, mixed> $delivery */
    public function __construct(public array $delivery) {}
}
