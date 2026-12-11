<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryQuarantineManager;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Inventory\DTOs\InventoryReservationLineData;
use App\Domains\Inventory\Enums\InventoryInspectionResult;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryQuarantine;
use App\Domains\Inventory\Models\InventoryQuarantineAuthorization;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Services\Quarantine\InventoryQuarantineQueryService;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InventoryQuarantineServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_quarantine_authorization_is_allocated_and_revocation_protects_existing_reservation(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stockableId = (string) $this->stockableProduct($cooperative)->getKey();

        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => $stockableId,
            'unit_code' => 'u',
            'quantity_on_hand' => '10.000',
        ]);

        $quarantineId = app(InventoryQuarantineManager::class)->receiveReturn(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            $stockableId,
            '2.000',
            'customer_return',
            (string) Str::ulid(),
            'Retour client reçu et isolé.',
            (string) $admin->getKey(),
            'test-quarantine-receive-01',
        );

        app(InventoryQuarantineManager::class)->inspect(
            $quarantineId,
            InventoryInspectionResult::NON_COMPLIANT,
            'Produit non conforme mais éligible à une vente conditionnelle.',
            (string) $admin->getKey(),
            'test-quarantine-inspect-01',
        );

        $authorizationId = app(InventoryQuarantineManager::class)->authorizeSale(
            $quarantineId,
            '2.000',
            'Vente conditionnelle sous responsabilité de la coopérative.',
            (string) $admin->getKey(),
            'test-quarantine-authorize-01',
        );

        $cooperativeOrderId = (string) Str::ulid();
        $orderItemId = (string) Str::ulid();
        app(InventoryReservationManager::class)->reserveForSuborder(
            $cooperativeOrderId,
            (string) $cooperative->getKey(),
            [
                new InventoryReservationLineData(
                    orderItemId: $orderItemId,
                    stockableType: InventoryStockableType::PRODUCT,
                    stockableId: $stockableId,
                    quantity: '11.000',
                    unitCode: 'kg',
                ),
            ],
            'test-quarantine-reservation-01',
            (string) $admin->getKey(),
        );

        $authorization = InventoryQuarantineAuthorization::query()->findOrFail($authorizationId);
        $this->assertSame('1.000', $authorization->quantity_reserved);
        $this->assertSame('2.000', $authorization->quantity_remaining);

        app(InventoryQuarantineManager::class)->revokeSale(
            $authorizationId,
            'Révocation de précaution.',
            (string) $admin->getKey(),
            'test-quarantine-revoke-01',
        );

        $authorization->refresh();
        $quarantine = InventoryQuarantine::query()->findOrFail($quarantineId);
        $stock->refresh();

        $this->assertSame('revoked', $authorization->status);
        $this->assertSame('1.000', $authorization->quantity_reserved);
        $this->assertSame('1.000', $authorization->quantity_remaining);
        $this->assertSame('1.000', $stock->quantity_quarantine_authorized);
        $this->assertSame('1.000', $stock->quantity_reserved_quarantine);
        $this->assertSame('1.000', $quarantine->quantity_authorized);

        app(InventoryReservationManager::class)->releaseForSuborder(
            $cooperativeOrderId,
            'test-quarantine-release-01',
            'Sous-commande annulée avant confirmation.',
            (string) $admin->getKey(),
        );

        $authorization->refresh();
        $quarantine->refresh();
        $stock->refresh();
        $reservation = InventoryReservation::query()
            ->where('cooperative_order_id', $cooperativeOrderId)
            ->firstOrFail();

        $this->assertSame('released', $reservation->status);
        $this->assertSame('0.000', $authorization->quantity_reserved);
        $this->assertSame('0.000', $authorization->quantity_remaining);
        $this->assertSame('0.000', $quarantine->quantity_authorized);
        $this->assertSame('non_compliant', $quarantine->status);
        $this->assertSame('0.000', $stock->quantity_quarantine_authorized);
        $this->assertSame('0.000', $stock->quantity_reserved_quarantine);
        $this->assertSame('12.000', $stock->quantity_on_hand);
        $this->assertSame('2.000', $stock->quantity_quarantined);
    }

    public function test_consuming_a_quarantine_sale_decrements_the_quarantine_batch_and_authorization(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stockableId = (string) $this->stockableProduct($cooperative)->getKey();
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => $stockableId,
            'unit_code' => 'u',
            'quantity_on_hand' => '10.000',
        ]);

        $quarantineId = app(InventoryQuarantineManager::class)->receiveReturn(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            $stockableId,
            '2.000',
            'customer_return',
            (string) Str::ulid(),
            'Retour isolé avant inspection.',
            (string) $admin->getKey(),
            'test-quarantine-consume-receive-01',
        );

        app(InventoryQuarantineManager::class)->inspect(
            $quarantineId,
            InventoryInspectionResult::NON_COMPLIANT,
            'Vente conditionnelle autorisée sous responsabilité de la coopérative.',
            (string) $admin->getKey(),
            'test-quarantine-consume-inspect-01',
        );

        $authorizationId = app(InventoryQuarantineManager::class)->authorizeSale(
            $quarantineId,
            '2.000',
            'Autorisation conditionnelle limitée à 2 unités de stock.',
            (string) $admin->getKey(),
            'test-quarantine-consume-authorize-01',
        );

        $cooperativeOrderId = (string) Str::ulid();
        app(InventoryReservationManager::class)->reserveForSuborder(
            $cooperativeOrderId,
            (string) $cooperative->getKey(),
            [
                new InventoryReservationLineData(
                    orderItemId: (string) Str::ulid(),
                    stockableType: InventoryStockableType::PRODUCT,
                    stockableId: $stockableId,
                    quantity: '12.000',
                    unitCode: 'kg',
                ),
            ],
            'test-quarantine-consume-reserve-01',
            (string) $admin->getKey(),
        );

        app(InventoryReservationManager::class)->consumeForSuborder(
            $cooperativeOrderId,
            'test-quarantine-consume-commit-01',
            (string) $admin->getKey(),
        );

        $stock->refresh();
        $quarantine = InventoryQuarantine::query()->findOrFail($quarantineId);
        $authorization = InventoryQuarantineAuthorization::query()->findOrFail($authorizationId);

        $this->assertSame('0.000', $stock->quantity_on_hand);
        $this->assertSame('0.000', $stock->quantity_quarantined);
        $this->assertSame('0.000', $stock->quantity_quarantine_authorized);
        $this->assertSame('0.000', $stock->quantity_reserved);
        $this->assertSame('0.000', $quarantine->quantity_remaining);
        $this->assertSame('0.000', $quarantine->quantity_authorized);
        $this->assertSame('exhausted', $quarantine->status);
        $this->assertSame('0.000', $authorization->quantity_remaining);
        $this->assertSame('exhausted', $authorization->status);
    }

    public function test_return_quarantine_cannot_add_stock_to_an_inactive_product(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $product = $this->stockableProduct($cooperative);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '3.000',
        ]);
        $product->update(['is_active' => false]);

        $this->expectException(InventoryReservationConflict::class);

        app(InventoryQuarantineManager::class)->receiveReturn(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            (string) $product->getKey(),
            '1.000',
            'customer_return',
            (string) Str::ulid(),
            'Retour à isoler mais produit inactif.',
            (string) $admin->getKey(),
            'inactive-product-return-001',
        );
    }

    public function test_quarantine_listing_is_scoped_to_authorized_managers(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stockableId = (string) $this->stockableProduct($cooperative)->getKey();
        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => $stockableId,
            'unit_code' => 'u',
            'quantity_on_hand' => '3.000',
        ]);

        app(InventoryQuarantineManager::class)->receiveReturn(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            $stockableId,
            '1.000',
            'customer_return',
            (string) Str::ulid(),
            'Retour reçu en attente de contrôle.',
            (string) $admin->getKey(),
            'test-quarantine-list-01',
        );

        $rows = app(InventoryQuarantineQueryService::class)->index(
            (string) $cooperative->getKey(),
            (string) $admin->getKey(),
        );

        $this->assertCount(1, $rows);
        $this->assertSame('pending_inspection', $rows[0]['status']);
        $this->assertSame('1.000', $rows[0]['quantity_remaining']);
        $this->assertSame($stockableId, $rows[0]['stockable_id']);
    }

    public function test_quarantine_operations_on_canonical_stock_write_canonical_piece_unit(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $product = $this->stockableProduct($cooperative);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '5.000',
        ]);

        $quarantineId = app(InventoryQuarantineManager::class)->receiveReturn(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            (string) $product->getKey(),
            '1.000',
            'customer_return',
            (string) Str::ulid(),
            'Retour client à isoler.',
            (string) $admin->getKey(),
            'quarantine-canonical-unit-001',
        );

        $movement = InventoryMovement::query()
            ->where('reference_type', 'inventory_quarantine')
            ->where('reference_id', $quarantineId)
            ->firstOrFail();
        $rows = app(InventoryQuarantineQueryService::class)->index(
            (string) $cooperative->getKey(),
            (string) $admin->getKey(),
        );

        $this->assertSame('u', $stock->fresh()->unit_code);
        $this->assertSame('u', $movement->unit_code);
        $this->assertSame('u', $rows[0]['unit_code']);
        $this->assertSame('1.000', $rows[0]['quantity_remaining']);
    }

    public function test_duplicate_return_source_with_a_new_idempotency_key_is_a_conflict_without_double_receipt(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stockableId = (string) $this->stockableProduct($cooperative)->getKey();
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => $stockableId,
            'unit_code' => 'u',
            'quantity_on_hand' => '5.000',
        ]);
        $sourceId = (string) Str::ulid();
        $service = app(InventoryQuarantineManager::class);

        $firstId = $service->receiveReturn(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            $stockableId,
            '2.000',
            'customer_return',
            $sourceId,
            'Retour client reçu et isolé.',
            (string) $admin->getKey(),
            'duplicate-source-first-key',
        );

        try {
            $service->receiveReturn(
                (string) $cooperative->getKey(),
                InventoryStockableType::PRODUCT,
                $stockableId,
                '2.000',
                'customer_return',
                $sourceId,
                'Retour client reçu et isolé.',
                (string) $admin->getKey(),
                'duplicate-source-second-key',
            );
            $this->fail('A return source must not be received twice with different idempotency keys.');
        } catch (InventoryReservationConflict $exception) {
            $this->assertStringContainsString('already been received', $exception->getMessage());
        }

        $this->assertSame('7.000', $stock->fresh()->quantity_on_hand);
        $this->assertSame('2.000', $stock->fresh()->quantity_quarantined);
        $this->assertSame(1, InventoryQuarantine::query()
            ->where('stock_id', (string) $stock->getKey())
            ->where('source_type', 'customer_return')
            ->where('source_id', $sourceId)
            ->count());
        $this->assertDatabaseHas('inventory_quarantines', ['id' => $firstId]);
    }

    private function stockableProduct(Cooperative $cooperative): Product
    {
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );

        return Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
            'price' => '10.00',
            'currency' => 'MAD',
            'is_active' => true,
        ]);
    }

    private function userWithRole(string $roleSlug, array $attributes = []): User
    {
        $role = Role::query()
            ->where('slug', $roleSlug)
            ->firstOrFail();

        $user = User::factory()->create(array_merge([
            'status' => 'active',
            'email_verified_at' => now(),
        ], $attributes));
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
