<?php

declare(strict_types=1);

namespace App\Domains\Finance\Events;

final readonly class CooperativeOrderConfirmedForInvoicing
{
    /** @param array<string, mixed> $snapshot */
    public function __construct(public array $snapshot) {}
}