<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Services\Reports\InventoryReportService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InventoryReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_user_can_export_only_their_simplified_cooperative_pdf_report(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $user = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) Str::ulid(),
            'unit_code' => 'u',
            'quantity_on_hand' => '8.000',
        ]);

        $pdf = app(InventoryReportService::class)->pdf(
            (string) $cooperative->getKey(),
            (string) $user->getKey(),
        );

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf);
    }

    public function test_inventory_movement_resolves_its_user_actor_for_the_full_report(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) Str::ulid(),
            'unit_code' => 'u',
            'quantity_on_hand' => '1.000',
        ]);

        InventoryMovement::query()->create([
            'stock_id' => (string) $stock->getKey(),
            'cooperative_id' => (string) $cooperative->getKey(),
            'movement_type' => 'manual_adjustment_in',
            'quantity_delta' => '1.000',
            'reserved_delta' => '0.000',
            'reserved_normal_delta' => '0.000',
            'reserved_quarantine_delta' => '0.000',
            'quarantined_delta' => '0.000',
            'quarantine_authorized_delta' => '0.000',
            'balance_before' => ['quantity_on_hand' => '0.000'],
            'balance_after' => ['quantity_on_hand' => '1.000'],
            'unit_code' => 'u',
            'reason' => 'Correction de contrôle',
            'actor_id' => (string) $admin->getKey(),
            'actor_type' => User::class,
            'occurred_at' => now(),
        ]);

        $movement = InventoryMovement::query()->with('actor')->firstOrFail();

        $this->assertInstanceOf(User::class, $movement->actor);
        $this->assertSame((string) $admin->getKey(), (string) $movement->actor->getKey());

        $pdf = app(InventoryReportService::class)->pdf(
            (string) $cooperative->getKey(),
            (string) $admin->getKey(),
        );

        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_user_cannot_export_another_cooperatives_inventory_report(): void
    {
        $ownCooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $user = $this->userWithRole('user', [
            'cooperative_id' => $ownCooperative->getKey(),
        ]);

        $this->expectException(AuthorizationException::class);

        app(InventoryReportService::class)->pdf(
            (string) $otherCooperative->getKey(),
            (string) $user->getKey(),
        );
    }

    private function userWithRole(string $roleSlug, array $attributes = []): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        $user = User::factory()->create(array_merge([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ], $attributes));
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
