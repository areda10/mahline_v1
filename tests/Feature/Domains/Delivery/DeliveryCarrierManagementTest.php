<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Delivery;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionAssignmentNotifier;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Contracts\DeliveryCarrierAccountProvisioner;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

final class DeliveryCarrierManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_root_carrier_setup_screen_uses_the_account_locale(): void
    {
        $root = User::factory()->create(['locale' => 'en']);
        $root->roles()->attach(Role::query()->where('slug', 'super_admin_root')->value('id'));

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->actingAs($root)
            ->get(route('root.backoffice.delivery-carrier.create'))
            ->assertOk()
            ->assertSee('Delivery company')
            ->assertSee('Create the V1 carrier')
            ->assertSee('Company name')
            ->assertSee('Temporary password');
    }

    public function test_initial_carrier_assignment_includes_only_missions_awaiting_pickup(): void
    {
        $root = User::factory()->create();
        $root->roles()->attach(Role::query()->where('slug', 'super_admin_root')->value('id'));

        $eligibleMission = $this->mission('awaiting_pickup', 'DELIVERY-ASSIGN-ELIGIBLE');
        $cancelledMission = $this->mission('cancelled', 'DELIVERY-ASSIGN-CANCELLED');
        $deliveredMission = $this->mission('delivered', 'DELIVERY-ASSIGN-DELIVERED');

        $accounts = Mockery::mock(DeliveryCarrierAccountProvisioner::class);
        $accounts->shouldReceive('create')->once()->andReturn((string) Str::ulid());

        $notifier = Mockery::mock(DeliveryMissionAssignmentNotifier::class);
        $notifier->shouldReceive('notify')
            ->once()
            ->with(Mockery::on(fn (DeliveryMission $mission): bool => (string) $mission->getKey() === (string) $eligibleMission->getKey()));

        $this->app->instance(DeliveryCarrierAccountProvisioner::class, $accounts);
        $this->app->instance(DeliveryMissionAssignmentNotifier::class, $notifier);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->actingAs($root)
            ->post(route('root.backoffice.delivery-carrier.store'), [
                'name' => 'Transporteur global',
                'email' => 'carrier.global@example.test',
                'telephone' => '+212600000000',
                'password' => 'Temporary-Password-2026!',
            ])
            ->assertRedirect(route('root.backoffice.delivery-carrier.create'))
            ->assertSessionHas('success');

        $carrier = DeliveryCarrier::query()->where('is_global', true)->firstOrFail();

        $this->assertSame((string) $carrier->getKey(), (string) $eligibleMission->fresh()->carrier_id);
        $this->assertNull($cancelledMission->fresh()->carrier_id);
        $this->assertNull($deliveredMission->fresh()->carrier_id);
    }

    private function mission(string $status, string $reference): DeliveryMission
    {
        $cooperative = Cooperative::factory()->active()->create();
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => $reference,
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
            'reference' => $reference.'-C1',
            'status' => $status === 'cancelled' ? CooperativeOrderStatus::CANCELLED : CooperativeOrderStatus::READY_FOR_SHIPMENT,
            'items_subtotal' => '60.00',
            'delivery_fee' => '0.00',
            'grand_total' => '60.00',
        ]);

        return DeliveryMission::query()->create([
            'carrier_id' => null,
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => $status,
            'cod_expected_amount' => '60.00',
            'cod_collected_amount' => $status === 'delivered' ? '60.00' : null,
        ]);
    }
}
