<?php

declare(strict_types=1);

namespace App\Domains\Identity\Password\Contracts;

use App\Domains\Identity\Users\Models\User;

interface PasswordHistoryManager
{
    /** Reject a candidate matching the current or a recently used password. */
    public function assertNotReused(User $user, string $candidate): void;

    /**
     * Archive the current password hash inside the caller's transaction.
     */
    public function archiveCurrentPassword(User $user): void;
}
