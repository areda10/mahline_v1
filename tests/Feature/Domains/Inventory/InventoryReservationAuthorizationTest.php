<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Inventory\DTOs\InventoryReservationLineData;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Models\InventoryReservation;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InventoryReservationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_create_a_reservation_before_cooperative_confirmation(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $cooperative = Cooperative::factory()->active()->create();
        $customer = $this->customerFor($cooperative);

        $this->expectException(AuthorizationException::class);

        app(InventoryReservationManager::class)->reserveForSuborder(
            (string) Str::ulid(),
            (string) $cooperative->getKey(),
            [
                new InventoryReservationLineData(
                    orderItemId: (string) Str::ulid(),
                    stockableType: InventoryStockableType::PRODUCT,
                    stockableId: (string) Str::ulid(),
                    quantity: '1',
                    unitCode: 'u',
                ),
            ],
            'customer-reservation-attempt-001',
            (string) $customer->getKey(),
        );
    }

    public function test_customer_cannot_release_an_existing_cooperative_reservation(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $cooperative = Cooperative::factory()->active()->create();
        $customer = $this->customerFor($cooperative);
        $cooperativeOrderId = (string) Str::ulid();

        InventoryReservation::query()->create([
            'cooperative_order_id' => $cooperativeOrderId,
            'cooperative_id' => (string) $cooperative->getKey(),
            'status' => 'active',
            'idempotency_key' => 'manager-confirmation-reservation-001',
            'actor_id' => (string) $customer->getKey(),
            'actor_type' => 'customer',
            'reserved_at' => now(),
            'expires_at' => null,
        ]);

        $this->expectException(AuthorizationException::class);

        app(InventoryReservationManager::class)->releaseForSuborder(
            $cooperativeOrderId,
            'customer-release-attempt-001',
            'Tentative de libération client',
            (string) $customer->getKey(),
        );
    }

    private function customerFor(Cooperative $cooperative): User
    {
        $customer = User::factory()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
        ]);
        $customer->roles()->attach(Role::query()->where('slug', 'customer')->value('id'));

        return $customer;
    }
}
