<?php

declare(strict_types=1);

namespace App\Domains\Identity\Services;

use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Contracts\DeliveryCarrierAccountProvisioner;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class DeliveryCarrierAccountProvisioningService implements DeliveryCarrierAccountProvisioner
{
    public function create(
        string $name,
        string $email,
        string $telephone,
        string $temporaryPassword,
        string $createdBy,
    ): string {
        return DB::transaction(function () use ($name, $email, $telephone, $temporaryPassword, $createdBy): string {
            $role = Role::query()
                ->where('slug', 'delivery_carrier')
                ->where('is_active', true)
                ->first();

            if ($role === null) {
                throw ValidationException::withMessages([
                    'carrier' => ['Le rôle Identity du transporteur est absent. Exécutez les seeders de rôles et permissions.'],
                ]);
            }

            $user = User::query()->create([
                'first_name' => $name,
                'last_name' => 'Transporteur',
                'display_name' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'password' => Hash::make($temporaryPassword),
                'status' => UserStatus::Active,
                'locale' => 'fr',
                'timezone' => 'Africa/Casablanca',
            ]);

            $user->forceFill([
                'email_verified_at' => now(),
                'must_change_password' => true,
                'created_by' => $createdBy,
                'updated_by' => $createdBy,
            ])->save();

            $user->roles()->sync([$role->getKey()]);

            return (string) $user->getKey();
        }, 3);
    }
}
