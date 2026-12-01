<?php

declare(strict_types=1);

namespace App\Domains\Identity\Password\Contracts;

use App\Domains\Identity\Users\Models\User;

interface PasswordHistoryManager
{
    /**
     * Archive the current password hash inside the caller's transaction.
     */
    public function archiveCurrentPassword(User $user): void;
}
