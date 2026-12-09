<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryCountManager;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Inventory\Models\InventoryCountItem;
use App\Domains\Inventory\Models\InventoryCountItemEvent;
use App\Domains\Inventory\Models\InventoryCountSession;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Services\Counts\InventoryCountQueryService;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class InventoryCountServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_counting_can_be_partial_and_corrections_are_historized_until_validation(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $counter = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
        ]);

        $first = $this->stock($cooperative, '10.000');
        $second = $this->stock($cooperative, '20.000');

        $manager = app(InventoryCountManager::class);
        $sessionId = $manager->createSession(
            (string) $cooperative->getKey(),
            [(string) $first->getKey(), (string) $second->getKey()],
            (string) $admin->getKey(),
            'count-session-create-001',
        );

        $items = InventoryCountItem::query()->where('session_id', $sessionId)->get()->keyBy('stock_id');
        $firstItem = $items->get((string) $first->getKey());
        $secondItem = $items->get((string) $second->getKey());

        $manager->recordCount(
            (string) $firstItem->getKey(),
            '9.000',
            'Écart constaté lors du premier comptage.',
            (string) $counter->getKey(),
        );
        $manager->recordCount(
            (string) $firstItem->getKey(),
            '8.000',
            'Correction après recomptage contradictoire.',
            (string) $counter->getKey(),
        );

        $this->assertSame(2, InventoryCountItemEvent::query()
            ->where('count_item_id', $firstItem->getKey())
            ->count());

        $manager->validateSession($sessionId, (string) $admin->getKey());

        $session = InventoryCountSession::query()->findOrFail($sessionId);
        $first->refresh();
        $second->refresh();
        $secondItem->refresh();

        $this->assertSame('partially_validated', $session->status);
        $this->assertSame('8.000', $first->quantity_on_hand);
        $this->assertNull($first->active_count_session_id);
        $this->assertSame($sessionId, $second->active_count_session_id);
        $this->assertSame('pending_count', $secondItem->status);

        $manager->recordCount(
            (string) $secondItem->getKey(),
            '21.000',
            'Surplus constaté au second comptage.',
            (string) $counter->getKey(),
        );
        $manager->validateSession($sessionId, (string) $admin->getKey());

        $session->refresh();
        $second->refresh();

        $this->assertSame('completed', $session->status);
        $this->assertSame('21.000', $second->quantity_on_hand);
        $this->assertNull($second->active_count_session_id);
    }

    public function test_full_inventory_session_snapshots_every_stock_line_in_its_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $first = $this->stock($cooperative, '10.000');
        $second = $this->stock($cooperative, '20.000');
        $outside = $this->stock($otherCooperative, '30.000');

        $manager = app(InventoryCountManager::class);
        $sessionId = $manager->createSession(
            (string) $cooperative->getKey(),
            [],
            (string) $admin->getKey(),
            'full-count-session-create-001',
            'full',
        );

        $session = InventoryCountSession::query()->with('items')->findOrFail($sessionId);
        $this->assertSame('full', $session->inventory_type);
        $this->assertCount(2, $session->items);
        $this->assertEqualsCanonicalizing(
            [(string) $first->getKey(), (string) $second->getKey()],
            $session->items->pluck('stock_id')->map(static fn ($id): string => (string) $id)->all(),
        );
        $this->assertSame($sessionId, $first->fresh()->active_count_session_id);
        $this->assertSame($sessionId, $second->fresh()->active_count_session_id);
        $this->assertNull($outside->fresh()->active_count_session_id);

        $listing = app(InventoryCountQueryService::class)->sessionsForCooperative(
            (string) $cooperative->getKey(),
            (string) $admin->getKey(),
        );
        $this->assertSame('full', $listing[0]['inventory_type']);
        $this->assertSame(2, $listing[0]['items_count']);

        $detail = app(InventoryCountQueryService::class)->show(
            $sessionId,
            (string) $admin->getKey(),
        );
        $this->assertSame($admin->display_name, $detail['participants'][0]['name']);
        $this->assertArrayNotHasKey('user_id', $detail['participants'][0]);
    }

    public function test_full_inventory_session_cannot_silently_skip_stock_locked_by_another_session(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $first = $this->stock($cooperative, '10.000');
        $second = $this->stock($cooperative, '20.000');
        $manager = app(InventoryCountManager::class);
        $existingSession = $manager->createSession(
            (string) $cooperative->getKey(),
            [(string) $first->getKey()],
            (string) $admin->getKey(),
            'partial-count-lock-existing-001',
        );

        try {
            $manager->createSession(
                (string) $cooperative->getKey(),
                [],
                (string) $admin->getKey(),
                'full-count-lock-conflict-001',
                'full',
            );
            $this->fail('A full inventory must not silently omit a stock line locked by another session.');
        } catch (InventoryReservationConflict) {
            $this->assertSame($existingSession, $first->fresh()->active_count_session_id);
            $this->assertNull($second->fresh()->active_count_session_id);
        }
    }

    public function test_count_discrepancy_cannot_adjust_a_product_that_became_inactive(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = $this->stock($cooperative, '5.000');
        $manager = app(InventoryCountManager::class);
        $sessionId = $manager->createSession(
            (string) $cooperative->getKey(),
            [(string) $stock->getKey()],
            (string) $admin->getKey(),
            'inactive-count-create-001',
        );
        $item = InventoryCountItem::query()->where('session_id', $sessionId)->firstOrFail();
        $manager->recordCount(
            (string) $item->getKey(),
            '4.000',
            'Écart physique constaté.',
            (string) $admin->getKey(),
        );
        Product::query()->whereKey($stock->stockable_id)->update(['is_active' => false]);

        $this->expectException(InventoryReservationConflict::class);
        $manager->validateSession($sessionId, (string) $admin->getKey());
    }

    public function test_count_without_discrepancy_can_finalize_after_product_deactivation(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = $this->stock($cooperative, '5.000');
        $manager = app(InventoryCountManager::class);
        $sessionId = $manager->createSession(
            (string) $cooperative->getKey(),
            [(string) $stock->getKey()],
            (string) $admin->getKey(),
            'inactive-count-create-002',
        );
        $item = InventoryCountItem::query()->where('session_id', $sessionId)->firstOrFail();
        $manager->recordCount(
            (string) $item->getKey(),
            '5.000',
            null,
            (string) $admin->getKey(),
        );
        Product::query()->whereKey($stock->stockable_id)->update(['is_active' => false]);

        $manager->validateSession($sessionId, (string) $admin->getKey());

        $this->assertSame('completed', InventoryCountSession::query()->findOrFail($sessionId)->status);
    }

    public function test_cancelled_count_session_preserves_records_and_releases_all_locks(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = $this->stock($cooperative, '5.000');

        $manager = app(InventoryCountManager::class);
        $sessionId = $manager->createSession(
            (string) $cooperative->getKey(),
            [(string) $stock->getKey()],
            (string) $admin->getKey(),
            'count-session-create-002',
        );
        $item = InventoryCountItem::query()->where('session_id', $sessionId)->firstOrFail();

        $manager->recordCount(
            (string) $item->getKey(),
            '4.000',
            'Comptage provisoire.',
            (string) $admin->getKey(),
        );
        $manager->cancelSession(
            $sessionId,
            'Session abandonnée après interruption.',
            (string) $admin->getKey(),
        );

        $session = InventoryCountSession::query()->findOrFail($sessionId);
        $item->refresh();
        $stock->refresh();

        $this->assertSame('cancelled', $session->status);
        $this->assertSame('counted', $item->status);
        $this->assertSame('4.000', $item->counted_quantity);
        $this->assertNull($stock->active_count_session_id);
        $this->assertSame('5.000', $stock->quantity_on_hand);
    }

    public function test_count_session_listing_is_scoped_and_does_not_expose_counted_quantities(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $counter = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = $this->stock($cooperative, '8.000');

        $sessionId = app(InventoryCountManager::class)->createSession(
            (string) $cooperative->getKey(),
            [(string) $stock->getKey()],
            (string) $admin->getKey(),
            'count-session-list-001',
        );

        $sessions = app(InventoryCountQueryService::class)->sessionsForCooperative(
            (string) $cooperative->getKey(),
            (string) $counter->getKey(),
        );

        $this->assertCount(1, $sessions);
        $this->assertSame($sessionId, $sessions[0]['id']);
        $this->assertSame(1, $sessions[0]['items_count']);
        $this->assertSame('partial', $sessions[0]['inventory_type']);
        $product = Product::query()->findOrFail($stock->stockable_id);
        $this->assertSame([$product->name], $sessions[0]['product_names']);
        $this->assertArrayNotHasKey('cooperative_name', $sessions[0]);
        $this->assertArrayNotHasKey('expected_quantity', $sessions[0]);
        $this->assertArrayNotHasKey('counted_quantity', $sessions[0]);
    }

    public function test_count_workspace_redacts_theoretical_quantity_for_counter_users(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $counter = $this->userWithRole('user', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = $this->stock($cooperative, '10.000');
        $sessionId = app(InventoryCountManager::class)->createSession(
            (string) $cooperative->getKey(),
            [(string) $stock->getKey()],
            (string) $admin->getKey(),
            'count-session-workspace-001',
        );

        $this->actingAs($counter);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->get(route('backoffice.inventory.count-sessions.workspace', ['sessionId' => $sessionId]))
            ->assertOk()
            ->assertViewIs('backoffice.inventory.count-sessions.show')
            ->assertSee('Enregistrer')
            ->assertSee('readInventoryCountJsonResponse', false)
            ->assertDontSee('response.json()', false)
            ->assertDontSee('Théorique');

        $this->actingAs($admin);

        $this->get(route('backoffice.inventory.count-sessions.workspace', ['sessionId' => $sessionId]))
            ->assertOk()
            ->assertSee('Théorique');
    }

    public function test_count_adjustment_on_legacy_stock_writes_canonical_piece_unit(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $stock = $this->stock($cooperative, '5.000');

        $manager = app(InventoryCountManager::class);
        $sessionId = $manager->createSession(
            (string) $cooperative->getKey(),
            [(string) $stock->getKey()],
            (string) $admin->getKey(),
            'count-canonical-unit-create-001',
        );
        $item = InventoryCountItem::query()->where('session_id', $sessionId)->firstOrFail();

        $manager->recordCount(
            (string) $item->getKey(),
            '4.000',
            'Un article manquant au comptage physique.',
            (string) $admin->getKey(),
        );
        $manager->validateSession($sessionId, (string) $admin->getKey());

        $movement = InventoryMovement::query()
            ->where('reference_type', 'inventory_count_session')
            ->where('reference_id', $sessionId)
            ->firstOrFail();

        $this->assertSame('kg', $stock->fresh()->unit_code);
        $this->assertSame('u', $movement->unit_code);
        $this->assertSame('-1.000', $movement->quantity_delta);
    }

    private function stock(Cooperative $cooperative, string $quantity): InventoryStock
    {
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

        return InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'kg',
            'quantity_on_hand' => $quantity,
        ]);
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
