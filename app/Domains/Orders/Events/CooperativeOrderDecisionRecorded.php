<?php

declare(strict_types=1);

namespace App\Domains\Orders\Events;

/**
 * Public order lifecycle fact used by Finance to close a COD receipt once all
 * non-refused suborders have been delivered.
 */
final readonly class CooperativeOrderDecisionRecorded
{
    /** @param array<string, mixed> $snapshot */
    public function __construct(public array $snapshot) {}
}
