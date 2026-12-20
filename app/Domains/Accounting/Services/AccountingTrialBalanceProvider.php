<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

interface AccountingTrialBalanceProvider
{
    /**
     * @return array<string, mixed>
     */
    public function trialBalance(
        string $cooperativeId,
        string $startsOn,
        string $endsOn,
        ?string $accountFrom = null,
        ?string $accountTo = null,
        string $currency = 'MAD',
    ): array;
}
