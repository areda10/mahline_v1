<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Services;

use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Notifications\DeliveryMissionAssignedNotification;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;

final class DeliveryMissionAssignmentNotifier
{
    public function notify(DeliveryMission $mission): void
    {
        $mission->loadMissing(['carrier', 'cooperativeOrder']);

        $userId = $mission->carrier?->user_id;
        if (! is_string($userId) || $userId === '') {
            return;
        }

        $carrierUser = User::query()
            ->whereKey($userId)
            ->where('status', UserStatus::Active->value)
            ->whereNotNull('email_verified_at')
            ->whereNull('emergency_locked_at')
            ->first();

        if ($carrierUser === null || ! $carrierUser->hasRole('delivery_carrier')) {
            return;
        }

        $carrierUser->notify(new DeliveryMissionAssignedNotification($mission));
    }
}
