<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Delivery;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Models\DeliveryShipmentEvent;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\DTOs\DeliveryOrderDetails;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DeliveryMissionPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_carrier_workspace_header_uses_the_account_locale(): void
    {
        $role = Role::query()->where('slug', 'delivery_carrier')->firstOrFail();
        $carrierUser = $this->carrierUser($role);
        $carrierUser->forceFill(['locale' => 'en'])->save();

        DeliveryCarrier::query()->create([
            'name' => 'Transporteur anglais',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->actingAs($carrierUser)
            ->get(route('delivery.missions.index'))
            ->assertOk()
            ->assertSee('Delivery missions')
            ->assertSee('DELIVERY')
            ->assertSee('MAHLINE — delivery workspace');
    }

    public function test_carrier_can_download_only_its_own_completed_mission_delivery_note(): void
    {
        $role = Role::query()->where('slug', 'delivery_carrier')->firstOrFail();
        $carrierUser = $this->carrierUser($role);
        $otherCarrierUser = $this->carrierUser($role);

        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur principal',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);
        $otherCarrier = DeliveryCarrier::query()->create([
            'name' => 'Autre transporteur',
            'user_id' => (string) $otherCarrierUser->getKey(),
            'contact_email' => (string) $otherCarrierUser->email,
            'is_global' => false,
            'is_active' => true,
        ]);

        $customer = User::factory()->create();
        $cooperative = Cooperative::factory()->active()->create();
        $pendingCooperative = Cooperative::factory()->active()->create();
        $foreignCooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-BL-PDF-001',
            'status' => OrderStatus::CONFIRMED,
            'currency' => 'MAD',
            'items_subtotal' => '50.00',
            'delivery_total' => '10.00',
            'grand_total' => '60.00',
            'delivery_address_snapshot' => ['street' => 'Rue test', 'city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);

        $completedSuborder = $this->suborder($order, $cooperative, 'CO-BL-PDF-001');
        $pendingSuborder = $this->suborder($order, $pendingCooperative, 'CO-BL-PDF-002');
        $foreignSuborder = $this->suborder($order, $foreignCooperative, 'CO-BL-PDF-003');

        $completedMission = DeliveryMission::query()->create([
            'carrier_id' => (string) $carrier->getKey(),
            'cooperative_order_id' => (string) $completedSuborder->getKey(),
            'status' => 'delivered',
            'cod_expected_amount' => '60.00',
            'cod_collected_amount' => '60.00',
            'picked_at' => now()->subHour(),
            'delivered_at' => now(),
        ]);
        $pendingMission = DeliveryMission::query()->create([
            'carrier_id' => (string) $carrier->getKey(),
            'cooperative_order_id' => (string) $pendingSuborder->getKey(),
            'status' => 'picking',
            'cod_expected_amount' => '60.00',
        ]);
        $foreignMission = DeliveryMission::query()->create([
            'carrier_id' => (string) $otherCarrier->getKey(),
            'cooperative_order_id' => (string) $foreignSuborder->getKey(),
            'status' => 'delivered',
            'cod_expected_amount' => '60.00',
            'cod_collected_amount' => '60.00',
            'delivered_at' => now(),
        ]);

        $details = new DeliveryOrderDetails(
            cooperativeOrderId: (string) $completedSuborder->getKey(),
            cooperativeOrderReference: (string) $completedSuborder->reference,
            orderReference: (string) $order->reference,
            customerName: 'Client PDF',
            customerTelephone: '0600000000',
            cooperativeName: (string) $cooperative->name,
            address: ['street' => 'Rue test', 'city' => 'Casablanca', 'country' => 'Maroc'],
            items: [[
                'name' => 'Huile',
                'variant' => 'Bouteille 1 L',
                'reference' => 'SKU-HUILE-1L',
                'reference_value' => '1',
                'unit' => 'Litre',
                'unit_code' => 'L',
                'quantity' => 2,
                'unit_price' => '25.00',
                'line_total' => '50.00',
            ]],
            itemsSubtotal: '50.00',
            deliveryFee: '10.00',
            grandTotal: '60.00',
            orderId: (string) $order->getKey(),
            customerId: (string) $customer->getKey(),
            cooperativeId: (string) $cooperative->getKey(),
            cooperativeOrderCount: 1,
        );

        $reader = \Mockery::mock(OrderDeliveryDetailsReader::class);
        $reader->shouldReceive('forSuborders')
            ->once()
            ->with([(string) $completedSuborder->getKey()])
            ->andReturn([(string) $completedSuborder->getKey() => $details]);
        $this->app->instance(OrderDeliveryDetailsReader::class, $reader);

        $response = $this->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->actingAs($carrierUser)
            ->get(route('delivery.missions.delivery-note', $completedMission));

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('%PDF', false);

        $this->assertStringContainsString('/Subtype /Image', $response->getContent());

        // Cache-Control directives are unordered; assert the policy, not their serialization order.
        $cacheControl = array_map(
            'trim',
            explode(',', (string) $response->headers->get('Cache-Control')),
        );
        $this->assertContains('private', $cacheControl);
        $this->assertContains('no-store', $cacheControl);

        $this->actingAs($carrierUser)
            ->get(route('delivery.missions.delivery-note', $pendingMission))
            ->assertNotFound();

        $this->actingAs($carrierUser)
            ->get(route('delivery.missions.delivery-note', $foreignMission))
            ->assertNotFound();
    }

    public function test_carrier_can_open_cancelled_mission_and_see_its_cancellation_history(): void
    {
        $role = Role::query()->where('slug', 'delivery_carrier')->firstOrFail();
        $carrierUser = $this->carrierUser($role);
        $carrier = DeliveryCarrier::query()->create([
            'name' => 'Transporteur principal',
            'user_id' => (string) $carrierUser->getKey(),
            'contact_email' => (string) $carrierUser->email,
            'is_global' => true,
            'is_active' => true,
        ]);

        $customer = User::factory()->create();
        $cooperative = Cooperative::factory()->active()->create();
        $order = Order::query()->create([
            'customer_id' => (string) $customer->getKey(),
            'reference' => 'CMD-DELIVERY-CANCELLED-001',
            'status' => OrderStatus::CANCELLED,
            'currency' => 'MAD',
            'items_subtotal' => '50.00',
            'delivery_total' => '10.00',
            'grand_total' => '60.00',
            'delivery_address_snapshot' => ['street' => 'Rue test', 'city' => 'Casablanca', 'country' => 'Maroc'],
            'placed_at' => now(),
        ]);
        $suborder = CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => 'CO-DELIVERY-CANCELLED-001',
            'status' => CooperativeOrderStatus::CANCELLED,
            'items_subtotal' => '50.00',
            'delivery_fee' => '10.00',
            'grand_total' => '60.00',
        ]);
        $mission = DeliveryMission::query()->create([
            'carrier_id' => (string) $carrier->getKey(),
            'cooperative_order_id' => (string) $suborder->getKey(),
            'status' => 'cancelled',
            'cod_expected_amount' => '60.00',
        ]);
        DeliveryShipmentEvent::query()->create([
            'delivery_mission_id' => (string) $mission->getKey(),
            'event_type' => 'cancelled',
            'actor_user_id' => null,
            'metadata' => ['reason' => 'Commande annulée avant la prise en charge.'],
            'occurred_at' => now(),
        ]);

        $details = new DeliveryOrderDetails(
            cooperativeOrderId: (string) $suborder->getKey(),
            cooperativeOrderReference: (string) $suborder->reference,
            orderReference: (string) $order->reference,
            customerName: 'Client annulé',
            customerTelephone: null,
            cooperativeName: (string) $cooperative->name,
            address: ['street' => 'Rue test', 'city' => 'Casablanca', 'country' => 'Maroc'],
            items: [],
            itemsSubtotal: '50.00',
            deliveryFee: '10.00',
            grandTotal: '60.00',
            orderId: (string) $order->getKey(),
            customerId: (string) $customer->getKey(),
            cooperativeId: (string) $cooperative->getKey(),
            cooperativeOrderCount: 1,
        );
        $reader = \Mockery::mock(OrderDeliveryDetailsReader::class);
        $reader->shouldReceive('forSuborders')
            ->once()
            ->with([(string) $suborder->getKey()])
            ->andReturn([(string) $suborder->getKey() => $details]);
        $this->app->instance(OrderDeliveryDetailsReader::class, $reader);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->actingAs($carrierUser)
            ->get(route('delivery.missions.show', $mission))
            ->assertOk()
            ->assertSee(__('delivery.cancelled'))
            ->assertSee(__('delivery.event_cancelled'))
            ->assertSeeText('Commande annulée avant la prise en charge.')
            ->assertDontSee(__('delivery.validate_picking'))
            ->assertDontSee(__('delivery.confirm_cod_delivery'));
    }

    private function carrierUser(Role $role): User
    {
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'emergency_locked_at' => null,
        ]);
        $user->roles()->attach($role->getKey());

        return $user;
    }

    private function suborder(Order $order, Cooperative $cooperative, string $reference): CooperativeOrder
    {
        return CooperativeOrder::query()->create([
            'order_id' => (string) $order->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'reference' => $reference,
            'status' => CooperativeOrderStatus::DELIVERED,
            'items_subtotal' => '50.00',
            'delivery_fee' => '10.00',
            'grand_total' => '60.00',
        ]);
    }
}
