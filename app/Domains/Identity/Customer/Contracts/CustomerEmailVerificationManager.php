<?php

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Contracts;

use App\Domains\Identity\Users\Models\User;

interface CustomerEmailVerificationManager
{
    /**
     * Revoke outstanding customer email-verification links for this account.
     */
    public function revokePendingVerifications(User $user): void;
}
