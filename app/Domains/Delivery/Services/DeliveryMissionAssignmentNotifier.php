<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Services;

use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Notifications\DeliveryMissionAssignedNotification;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Support\Facades\DB;

class DeliveryMissionAssignmentNotifier
{
    public function notify(DeliveryMission $mission): void
    {
        DB::transaction(function () use ($mission): void {
            $lockedMission = DeliveryMission::query()
                ->whereKey($mission->getKey())
                ->lockForUpdate()
                ->with(['carrier', 'cooperativeOrder'])
                ->first();

            if ($lockedMission === null || $lockedMission->status !== 'awaiting_pickup') {
                return;
            }

            $userId = $lockedMission->carrier?->user_id;
            if (! is_string($userId) || $userId === '') {
                return;
            }

            $carrierUser = User::query()
                ->whereKey($userId)
                ->where('status', UserStatus::Active->value)
                ->whereNotNull('email_verified_at')
                ->whereNull('emergency_locked_at')
                ->whereHas('roles', static fn ($roles) => $roles
                    ->where('slug', 'delivery_carrier')
                    ->where('roles.is_active', true))
                ->first();

            if ($carrierUser === null) {
                return;
            }

            $alreadyNotified = $carrierUser->notifications()
                ->where('type', DeliveryMissionAssignedNotification::class)
                ->where('data->delivery_mission_id', (string) $lockedMission->getKey())
                ->exists();

            if (! $alreadyNotified) {
                $carrierUser->notify(new DeliveryMissionAssignedNotification($lockedMission));
            }
        }, 3);
    }
}
