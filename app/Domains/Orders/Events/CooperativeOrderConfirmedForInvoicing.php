<?php

declare(strict_types=1);

namespace App\Domains\Orders\Events;

/**
 * Public immutable snapshot emitted after a cooperative suborder is confirmed
 * and its stock reservation has succeeded.
 */
final readonly class CooperativeOrderConfirmedForInvoicing
{
    /** @param array<string, mixed> $snapshot */
    public function __construct(public array $snapshot) {}
}
