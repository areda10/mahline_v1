<?php

declare(strict_types=1);

namespace App\Domains\Audit\Policies;

use App\Core\Foundation\Policies\BasePolicy;
use App\Domains\Audit\Models\AuditEvent;
use App\Domains\Identity\Users\Models\User;

final class AuditEventPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAuthorized()
            && $user->hasRole('super_admin_root')
            && $user->hasPermission('audit.view');
    }

    public function view(User $user, AuditEvent $auditEvent): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditEvent $auditEvent): bool
    {
        return false;
    }

    public function delete(User $user, AuditEvent $auditEvent): bool
    {
        return false;
    }

    public function restore(User $user, AuditEvent $auditEvent): bool
    {
        return false;
    }

    public function forceDelete(User $user, AuditEvent $auditEvent): bool
    {
        return false;
    }
}
