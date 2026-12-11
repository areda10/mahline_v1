<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Delivery;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Notifications\DeliveryMissionAssignedNotification;
use App\Domains\Delivery\Services\DeliveryMissionAssignmentNotifier;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DeliveryNotificationRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_new_mission_notification_is_sent_only_to_the_assigned_active_carrier(): void
    {
        Notification::fake();

        $cooperative = Cooperative::factory()->active()->create();
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-DELIVERY-NOTIFY-001',
            'status' => OrderStatus::CONFIRMED,
            'currency' => 'MAD',
            'items_subtotal' => '60.00',
            'delivery_total' => '0.00',
            'grand_total' => '60.00',
            'delivery_address_snapshot' => ['city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'CMD-DELIVERY-NOTIFY-001-C1',
            'status' => CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
            'response_deadline_at' => now()->addHours(12),
        ]);

        $carrierUser = $this->userWithRole('delivery_carrier');
        $carrierUser->forceFill(['locale' => 'en'])->save();
        $otherCarrierUser = $this->userWithRole('delivery_carrier');
        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur test',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => (string) $carrier->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => 'awaiting_pickup',
            'cod_expected_amount' => '60.00',
        ]);

        $notifier = app(DeliveryMissionAssignmentNotifier::class);
        $notifier->notify($mission);
        // Notification::fake() intercepts database writes, so persist a row to
        // exercise the notifier's database-backed idempotency guard.
        $carrierUser->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => DeliveryMissionAssignedNotification::class,
            'data' => ['delivery_mission_id' => (string) $mission->getKey()],
        ]);
        $notifier->notify($mission);

        Notification::assertSentToTimes($carrierUser, DeliveryMissionAssignedNotification::class, 1);
        Notification::assertSentTo(
            $carrierUser,
            DeliveryMissionAssignedNotification::class,
            static fn (DeliveryMissionAssignedNotification $notification, array $channels): bool => $channels === ['database']
                && $notification->toDatabase($carrierUser)['delivery_mission_id'] === (string) $mission->getKey()
                && $notification->toDatabase($carrierUser)['title'] === 'New delivery mission'
                && $notification->toDatabase($carrierUser)['message'] === 'The mission for sub-order '.$suborder->reference.' has been assigned to you.'
                && $notification->toDatabase($carrierUser)['cooperative_order_id'] === (string) $suborder->getKey()
                && $notification->toDatabase($carrierUser)['url'] === route('delivery.missions.show', $mission, absolute: false),
        );
        Notification::assertNotSentTo($otherCarrierUser, DeliveryMissionAssignedNotification::class);
    }

    private function userWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'emergency_locked_at' => null,
        ]);
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
