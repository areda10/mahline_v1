<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryCountManager;
use App\Domains\Inventory\Contracts\InventoryStockManager;
use App\Domains\Inventory\DTOs\InventoryCheckoutLineData;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Inventory\Models\InventoryCountSession;
use App\Domains\Inventory\Models\InventoryIdempotencyRecord;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Services\Reservations\InventoryCheckoutAvailabilityService;
use App\Domains\Inventory\Services\Stock\InventoryStockQueryService;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InventoryStockServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_stock_initialization_accepts_zero_then_first_positive_receipt(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
            'price' => '10.00',
            'currency' => 'MAD',
        ]);
        $manager = app(InventoryStockManager::class);

        $stockId = $manager->initialize(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            (string) $product->getKey(),
            'u',
            '0.000',
            'Création du suivi avant la première réception.',
            (string) $admin->getKey(),
            'stock-init-zero-allowed-001',
        );

        $this->assertSame('0.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
        $this->assertSame(1, InventoryMovement::query()->where('stock_id', $stockId)->count());

        $manager->receive(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            (string) $product->getKey(),
            '4.000',
            'Première réception de stock.',
            (string) $admin->getKey(),
            'stock-receive-first-positive-001',
            'production_entry',
        );

        $this->assertSame('4.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
        $this->assertSame(2, InventoryMovement::query()->where('stock_id', $stockId)->count());
    }

    public function test_new_stock_initialization_is_blocked_during_an_active_full_inventory(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $existingProduct = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
            'price' => '10.00',
            'currency' => 'MAD',
        ]);
        $newProduct = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
            'price' => '10.00',
            'currency' => 'MAD',
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $existingProduct->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '5.000',
        ]);

        $sessionId = app(InventoryCountManager::class)->createSession(
            (string) $cooperative->getKey(),
            [],
            (string) $admin->getKey(),
            'full-inventory-lock-stock-init-001',
            'full',
        );

        try {
            app(InventoryStockManager::class)->initialize(
                (string) $cooperative->getKey(),
                InventoryStockableType::PRODUCT,
                (string) $newProduct->getKey(),
                'u',
                '1.000',
                'Initialisation interdite pendant le comptage complet.',
                (string) $admin->getKey(),
                'full-inventory-block-new-stock-001',
            );
            $this->fail('New stock lines must not be created during a full physical inventory.');
        } catch (InventoryReservationConflict) {
            $this->assertSame($sessionId, $stock->fresh()->active_count_session_id);
            $this->assertDatabaseMissing('inventory_stocks', [
                'cooperative_id' => $cooperative->getKey(),
                'stockable_id' => $newProduct->getKey(),
            ]);
            $this->assertSame('in_progress', InventoryCountSession::query()->findOrFail($sessionId)->status);
        }
    }

    public function test_new_stock_initialization_is_blocked_for_an_inactive_product(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
            'is_active' => false,
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(InventoryStockManager::class)->initialize(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            (string) $product->getKey(),
            'kg',
            '1.000',
            'Initialisation refusée pour un produit inactif.',
            (string) $admin->getKey(),
            'inactive-product-stock-init-001',
        );
    }

    public function test_idempotent_stock_replays_remain_safe_after_product_deactivation(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
            'price' => '10.00',
            'currency' => 'MAD',
            'is_active' => true,
        ]);
        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();

        $stockId = $manager->initialize(
            $cooperativeId, InventoryStockableType::PRODUCT, $productId,
            'kg', '2.000', 'Initialisation initiale.', $actorId, 'idempotent-inactive-init-001',
        );
        $manager->receive(
            $cooperativeId, InventoryStockableType::PRODUCT, $productId,
            '2.000', 'Réception initiale.', $actorId, 'idempotent-inactive-receive-001',
        );

        $product->update(['is_active' => false]);

        $replayedStockId = $manager->initialize(
            $cooperativeId, InventoryStockableType::PRODUCT, $productId,
            'kg', '2.000', 'Initialisation initiale.', $actorId, 'idempotent-inactive-init-001',
        );
        $replayedReceiveId = $manager->receive(
            $cooperativeId, InventoryStockableType::PRODUCT, $productId,
            '2.000', 'Réception initiale.', $actorId, 'idempotent-inactive-receive-001',
        );

        $this->assertSame($stockId, $replayedStockId);
        $this->assertSame($stockId, $replayedReceiveId);
        $this->assertSame('4.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
        $this->assertSame(2, InventoryMovement::query()->where('stock_id', $stockId)->count());
    }

    public function test_new_receipts_and_adjustments_are_blocked_after_product_deactivation(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
            'is_active' => true,
        ]);
        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();
        $stockId = $manager->initialize(
            $cooperativeId, InventoryStockableType::PRODUCT, $productId,
            'kg', '5.000', 'Initialisation avant désactivation.', $actorId, 'inactive-stock-op-init-001',
        );
        $product->update(['is_active' => false]);

        try {
            $manager->receive(
                $cooperativeId, InventoryStockableType::PRODUCT, $productId,
                '1.000', 'Réception interdite.', $actorId, 'inactive-stock-op-receive-001',
            );
            $this->fail('Une nouvelle réception doit être refusée.');
        } catch (\InvalidArgumentException) {
            $this->assertTrue(true);
        }

        try {
            $manager->adjust(
                $cooperativeId, InventoryStockableType::PRODUCT, $productId,
                '1.000', 'Ajustement interdit.', $actorId, 'inactive-stock-op-adjust-001',
            );
            $this->fail('Un nouvel ajustement doit être refusé.');
        } catch (\InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->assertSame('5.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
        $this->assertSame(1, InventoryMovement::query()->where('stock_id', $stockId)->count());
    }

    public function test_parent_product_with_variants_cannot_own_a_stock_balance(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => null,
            'price' => '10.00',
            'currency' => 'MAD',
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'unit_id' => $unit->getKey(),
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(InventoryStockManager::class)->initialize(
            (string) $cooperative->getKey(),
            InventoryStockableType::PRODUCT,
            (string) $product->getKey(),
            'kg',
            '5.000',
            'Le parent ne porte pas de stock lorsque des variantes existent.',
            (string) $admin->getKey(),
            'stock-parent-with-variants-001',
        );
    }

    public function test_variant_stock_initialization_is_blocked_when_parent_product_is_inactive(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'product_type' => 'variant',
            'unit_id' => null,
            'price' => null,
            'is_active' => false,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'unit_id' => $unit->getKey(),
            'is_active' => true,
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(InventoryStockManager::class)->initialize(
            (string) $cooperative->getKey(),
            InventoryStockableType::VARIANT,
            (string) $variant->getKey(),
            'kg',
            '1.000',
            'Initialisation refusée car le parent est inactif.',
            (string) $admin->getKey(),
            'inactive-parent-variant-stock-001',
        );
    }

    public function test_variant_owns_its_own_stock_balance(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => null,
            'price' => '10.00',
            'currency' => 'MAD',
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->getKey(),
            'unit_id' => $unit->getKey(),
        ]);

        $stockId = app(InventoryStockManager::class)->initialize(
            (string) $cooperative->getKey(),
            InventoryStockableType::VARIANT,
            (string) $variant->getKey(),
            'kg',
            '2.000',
            'Stock initial de la variante.',
            (string) $admin->getKey(),
            'stock-variant-init-001',
        );

        $stock = InventoryStock::query()->findOrFail($stockId);
        $this->assertSame('variant', $stock->stockable_type);
        $this->assertSame((string) $variant->getKey(), (string) $stock->stockable_id);
        $this->assertSame('2.000', $stock->quantity_on_hand);
    }

    public function test_stock_status_is_rupture_while_item_is_locked_for_physical_count(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $user = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) Str::ulid(),
            'unit_code' => 'kg',
            'quantity_on_hand' => '5.000',
            'active_count_session_id' => (string) Str::ulid(),
        ]);

        $status = app(InventoryStockQueryService::class)->show(
            (string) $stock->getKey(),
            (string) $user->getKey(),
        );

        $this->assertSame('Rupture de stock', $status['status']);
        $this->assertArrayNotHasKey('quantity_on_hand', $status);
    }

    public function test_a_stock_balance_cannot_be_initialized_twice_with_a_different_request(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);
        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();

        $stockId = $manager->initialize(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            'kg',
            '7',
            'Ouverture initiale.',
            $actorId,
            'stock-single-init-001',
        );

        try {
            $manager->initialize(
                $cooperativeId,
                InventoryStockableType::PRODUCT,
                $productId,
                'kg',
                '9',
                'Tentative de seconde ouverture.',
                $actorId,
                'stock-single-init-002',
            );
            $this->fail('Une seconde initialisation doit être refusée.');
        } catch (InventoryReservationConflict) {
            $this->assertSame('7.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
            $this->assertSame('u', InventoryStock::query()->findOrFail($stockId)->unit_code);
            $this->assertSame(1, InventoryMovement::query()->where('stock_id', $stockId)->count());
        }
    }

    public function test_checkout_accepts_piece_stock_for_a_product_with_a_commercial_content_unit(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $stockableId = (string) Str::ulid();
        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => $stockableId,
            'unit_code' => 'u',
            'quantity_on_hand' => '5.000',
        ]);

        $preview = app(InventoryCheckoutAvailabilityService::class)->preview([
            new InventoryCheckoutLineData(
                lineKey: 'checkout-line-piece-unit',
                cooperativeId: (string) $cooperative->getKey(),
                stockableType: InventoryStockableType::PRODUCT,
                stockableId: $stockableId,
                quantity: '2',
                unitCode: 'ml',
            ),
        ]);

        $this->assertCount(1, $preview->cooperatives);
        $this->assertTrue($preview->cooperatives[0]->available);
        $this->assertSame([], $preview->cooperatives[0]->unavailableLineKeys);
    }

    public function test_receipt_rejects_manual_adjustment_movement_type(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);
        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();
        $stockId = $manager->initialize(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            'u',
            '3',
            'Initialisation.',
            $actorId,
            'receipt-adjust-separation-init',
        );

        try {
            $manager->receive(
                $cooperativeId,
                InventoryStockableType::PRODUCT,
                $productId,
                '2',
                'Une correction ne doit pas être une réception.',
                $actorId,
                'receipt-adjust-separation-invalid',
                'manual_adjustment_in',
            );
            $this->fail('Le service de réception ne doit pas accepter une correction.');
        } catch (\InvalidArgumentException) {
            $this->assertSame('3.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
            $this->assertSame(1, InventoryMovement::query()->where('stock_id', $stockId)->count());
        }
    }

    public function test_adjustment_uses_piece_ledger_after_commercial_unit_change(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $kgUnit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $mlUnit = ProductUnit::query()->firstOrCreate(
            ['code' => 'ml'],
            ['label' => 'Millilitre', 'dimension' => 'volume', 'sort_order' => 40, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $kgUnit->getKey(),
        ]);
        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();
        $stockId = $manager->initialize(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            'u',
            '10',
            'Stock initial.',
            $actorId,
            'adjust-piece-unit-init',
        );

        $product->update(['unit_id' => $mlUnit->getKey()]);

        $manager->adjust(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            '-2',
            'Écart constaté lors du contrôle physique.',
            $actorId,
            'adjust-piece-unit-negative',
        );
        $manager->adjust(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            '1',
            'Correction positive documentée.',
            $actorId,
            'adjust-piece-unit-positive',
        );

        $stock = InventoryStock::query()->findOrFail($stockId);
        $movements = InventoryMovement::query()->where('stock_id', $stockId)->orderBy('id')->get();

        $this->assertSame('9.000', $stock->quantity_on_hand);
        $this->assertSame('u', $stock->unit_code);
        $this->assertSame('manual_adjustment_out', $movements[1]->movement_type);
        $this->assertSame('-2.000', $movements[1]->quantity_delta);
        $this->assertSame('manual_adjustment_in', $movements[2]->movement_type);
        $this->assertSame('1.000', $movements[2]->quantity_delta);
        $this->assertSame(['u'], $movements->pluck('unit_code')->unique()->all());
        $this->assertSame('10.000', $movements[1]->balance_before['quantity_on_hand']);
        $this->assertSame('8.000', $movements[1]->balance_after['quantity_on_hand']);
    }

    public function test_receipts_and_adjustments_reject_non_canonical_legacy_stock_units(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'kg',
            'quantity_on_hand' => '5.000',
        ]);
        $manager = app(InventoryStockManager::class);

        foreach ([
            fn () => $manager->receive(
                (string) $cooperative->getKey(),
                InventoryStockableType::PRODUCT,
                (string) $product->getKey(),
                '2',
                'Réception sur un ancien registre non normalisé.',
                (string) $admin->getKey(),
                'legacy-stock-receive-rejected',
            ),
            fn () => $manager->adjust(
                (string) $cooperative->getKey(),
                InventoryStockableType::PRODUCT,
                (string) $product->getKey(),
                '1',
                'Ajustement sur un ancien registre non normalisé.',
                (string) $admin->getKey(),
                'legacy-stock-adjust-rejected',
            ),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Une opération ne doit pas écrire dans un registre qui n’utilise pas l’unité canonique u.');
            } catch (InventoryReservationConflict $exception) {
                $this->assertSame('The inventory ledger must use the canonical piece unit.', $exception->getMessage());
            }
        }

        $this->assertSame('5.000', $stock->fresh()->quantity_on_hand);
        $this->assertSame('kg', $stock->fresh()->unit_code);
        $this->assertSame(0, InventoryMovement::query()->where('stock_id', $stock->getKey())->count());
    }

    public function test_receipt_idempotency_replay_does_not_duplicate_stock_and_rejects_key_reuse_with_new_payload(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);
        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();
        $stockId = $manager->initialize(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            'u',
            '5',
            'Initialisation.',
            $actorId,
            'receipt-idempotency-init',
        );

        $firstResult = $manager->receive(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            '3',
            'Réception fournisseur.',
            $actorId,
            'receipt-idempotency-key',
            'purchase_receipt',
        );
        $replayResult = $manager->receive(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            '3',
            'Réception fournisseur.',
            $actorId,
            'receipt-idempotency-key',
            'purchase_receipt',
        );

        $this->assertSame($stockId, $firstResult);
        $this->assertSame($firstResult, $replayResult);
        $this->assertSame('8.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
        $this->assertSame(2, InventoryMovement::query()->where('stock_id', $stockId)->count());
        $this->assertSame(1, InventoryIdempotencyRecord::query()
            ->where('subject_type', 'inventory_stock')
            ->where('subject_id', $stockId)
            ->where('operation', 'receive')
            ->where('idempotency_key', 'receipt-idempotency-key')
            ->count());

        try {
            $manager->receive(
                $cooperativeId,
                InventoryStockableType::PRODUCT,
                $productId,
                '4',
                'Réception différente avec la même clé.',
                $actorId,
                'receipt-idempotency-key',
                'purchase_receipt',
            );
            $this->fail('Une clé d’idempotence ne peut pas être réutilisée avec une autre demande.');
        } catch (InventoryReservationConflict) {
            $this->assertSame('8.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
            $this->assertSame(2, InventoryMovement::query()->where('stock_id', $stockId)->count());
        }
    }

    public function test_adjustment_idempotency_replay_does_not_apply_the_delta_twice(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);
        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();
        $stockId = $manager->initialize(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            'u',
            '10',
            'Initialisation.',
            $actorId,
            'adjust-idempotency-init',
        );

        $firstResult = $manager->adjust(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            '-2',
            'Écart de comptage.',
            $actorId,
            'adjust-idempotency-key',
        );
        $replayResult = $manager->adjust(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            '-2',
            'Écart de comptage.',
            $actorId,
            'adjust-idempotency-key',
        );

        $this->assertSame($stockId, $firstResult);
        $this->assertSame($firstResult, $replayResult);
        $this->assertSame('8.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
        $this->assertSame(2, InventoryMovement::query()->where('stock_id', $stockId)->count());
        $this->assertSame(1, InventoryIdempotencyRecord::query()
            ->where('subject_type', 'inventory_stock')
            ->where('subject_id', $stockId)
            ->where('operation', 'adjust')
            ->where('idempotency_key', 'adjust-idempotency-key')
            ->count());

        try {
            $manager->adjust(
                $cooperativeId,
                InventoryStockableType::PRODUCT,
                $productId,
                '-1',
                'Nouvel écart avec la même clé.',
                $actorId,
                'adjust-idempotency-key',
            );
            $this->fail('Une clé d’ajustement ne peut pas être réutilisée avec un delta différent.');
        } catch (InventoryReservationConflict) {
            $this->assertSame('8.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
            $this->assertSame(2, InventoryMovement::query()->where('stock_id', $stockId)->count());
        }
    }

    public function test_stock_mutations_are_rejected_outside_the_actor_cooperative_scope(): void
    {
        $ownerCooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $ownerCooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($otherCooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $otherCooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '6.000',
        ]);

        try {
            app(InventoryStockManager::class)->receive(
                (string) $otherCooperative->getKey(),
                InventoryStockableType::PRODUCT,
                (string) $product->getKey(),
                '2',
                'Tentative hors périmètre.',
                (string) $admin->getKey(),
                'cross-cooperative-stock-receipt',
            );
            $this->fail('Un administrateur coopératif ne doit pas modifier le stock d’une autre coopérative.');
        } catch (AuthorizationException) {
            $this->assertSame('6.000', $stock->fresh()->quantity_on_hand);
            $this->assertSame(0, InventoryMovement::query()->where('stock_id', $stock->getKey())->count());
        }
    }

    public function test_stock_mutations_require_the_specific_inventory_permission(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $user = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '6.000',
        ]);

        try {
            app(InventoryStockManager::class)->receive(
                (string) $cooperative->getKey(),
                InventoryStockableType::PRODUCT,
                (string) $product->getKey(),
                '2',
                'Tentative sans permission.',
                (string) $user->getKey(),
                'missing-inventory-permission-receipt',
            );
            $this->fail('Un utilisateur sans permission de réception ne doit pas modifier le stock.');
        } catch (AuthorizationException) {
            $this->assertSame('6.000', $stock->fresh()->quantity_on_hand);
            $this->assertSame(0, InventoryMovement::query()->where('stock_id', $stock->getKey())->count());
        }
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
