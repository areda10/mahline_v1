<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryCountManager;
use App\Domains\Inventory\Contracts\InventoryStockManager;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Inventory\Models\InventoryStockThreshold;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Concerns\CreatesAuthorizedCooperativeAdmin;
use Tests\TestCase;

final class InventoryWorkspaceTest extends TestCase
{
    use CreatesAuthorizedCooperativeAdmin;
    use RefreshDatabase;

    public function test_root_can_initialize_stock_using_cooperative_and_product_names_instead_of_ulids(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $role = Role::query()->where('slug', 'super_admin_root')->firstOrFail();
        $root = User::factory()->create();
        $root->roles()->attach($role->getKey());
        $this->actingAs($root);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $cooperative = Cooperative::factory()->active()->create(['name' => 'Coopérative Atlas']);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'kg', 'dimension' => 'mass', 'sort_order' => 1, 'is_active' => true],
        );
        Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Miel Atlas',
            'unit_id' => $unit->getKey(),
            'is_active' => true,
        ]);

        $this->get(route('backoffice.inventory.index'))
            ->assertOk()
            ->assertSee('Initialiser un stock')
            ->assertSee('Coopérative Atlas')
            ->assertSee('Miel Atlas')
            ->assertDontSee('Identifiant ULID de la coopérative')
            ->assertDontSee('Identifiant ULID du produit ou de la variante')
            ->assertSee('readInventoryJsonResponse', false)
            ->assertDontSee('response.json()', false);
    }

    public function test_cooperative_admin_super_admin_and_root_can_create_full_inventory_within_their_scope(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $cooperativeAdminCoop = Cooperative::factory()->active()->create();
        $superAdminCoop = Cooperative::factory()->active()->create();
        $rootCoop = Cooperative::factory()->active()->create();

        $cooperativeAdmin = $this->createCooperativeAdminFor($cooperativeAdminCoop);

        $superAdmin = User::factory()->create();
        $superAdmin->roles()->attach(Role::query()->where('slug', 'super_admin')->value('id'));
        $superAdmin->cooperatives()->attach($superAdminCoop->getKey());

        $root = User::factory()->create();
        $root->roles()->attach(Role::query()->where('slug', 'super_admin_root')->value('id'));

        $actors = [
            [$cooperativeAdmin, $cooperativeAdminCoop, 'coop-admin-full-count-001'],
            [$superAdmin, $superAdminCoop, 'super-admin-full-count-001'],
            [$root, $rootCoop, 'root-full-count-001'],
        ];

        foreach ($actors as [$actor, $cooperative, $key]) {
            $unit = ProductUnit::query()->firstOrCreate(
                ['code' => 'kg'],
                ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 1, 'is_active' => true],
            );
            $product = Product::factory()->forCooperative($cooperative)->create([
                'name' => 'Stock '.$key,
                'unit_id' => $unit->getKey(),
                'is_active' => true,
            ]);
            InventoryStock::query()->create([
                'cooperative_id' => (string) $cooperative->getKey(),
                'stockable_type' => InventoryStockableType::PRODUCT->value,
                'stockable_id' => (string) $product->getKey(),
                'unit_code' => 'u',
                'quantity_on_hand' => '12.000',
            ]);

            $this->actingAs($actor)
                ->get(route('backoffice.inventory.index'))
                ->assertOk()
                ->assertSee(__('operations.create_full_inventory'))
                ->assertSee(__('operations.create_partial_inventory'));

            $created = $this->actingAs($actor)
                ->postJson(route('backoffice.inventory.count-sessions.create', [
                    'cooperativeId' => $cooperative->getKey(),
                ]), [
                    'inventory_type' => 'full',
                    'idempotency_key' => $key,
                ])
                ->assertCreated()
                ->assertJsonStructure(['session_id']);

            $sessionId = (string) $created->json('session_id');
            $this->get(route('backoffice.inventory.count-sessions.workspace', ['sessionId' => $sessionId]))
                ->assertOk()
                ->assertSee(__('operations.inventory_full'));
            $this->get(route('backoffice.inventory.index'))
                ->assertOk()
                ->assertSee(__('operations.inventory_full'));

            $this->assertDatabaseHas('inventory_count_sessions', [
                'cooperative_id' => $cooperative->getKey(),
                'inventory_type' => 'full',
                'status' => 'in_progress',
            ]);
        }
    }

    public function test_partial_inventory_route_uses_only_selected_stock_lines(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->createCooperativeAdminFor($cooperative);
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 1, 'is_active' => true],
        );
        $firstProduct = Product::factory()->forCooperative($cooperative)->create(['unit_id' => $unit->getKey()]);
        $secondProduct = Product::factory()->forCooperative($cooperative)->create(['unit_id' => $unit->getKey()]);
        $first = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $firstProduct->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '4.000',
        ]);
        $second = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $secondProduct->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '8.000',
        ]);

        $response = $this->actingAs($admin)->postJson(route('backoffice.inventory.count-sessions.create', [
            'cooperativeId' => $cooperative->getKey(),
        ]), [
            'inventory_type' => 'partial',
            'stock_ids' => [(string) $first->getKey()],
            'idempotency_key' => 'partial-inventory-route-001',
        ], ['Idempotency-Key' => ''])->assertCreated();

        $this->assertDatabaseHas('inventory_count_sessions', [
            'id' => $response->json('session_id'),
            'inventory_type' => 'partial',
        ]);
        $this->assertSame($response->json('session_id'), $first->fresh()->active_count_session_id);
        $this->assertNull($second->fresh()->active_count_session_id);
    }

    public function test_full_inventory_creation_returns_http_409_when_any_stock_is_already_locked(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->createCooperativeAdminFor($cooperative);
        $this->actingAs($admin);

        $this->mock(InventoryCountManager::class)
            ->shouldReceive('createSession')
            ->once()
            ->andThrow(new InventoryReservationConflict('A selected stock item is already locked.'));

        $this->postJson(route('backoffice.inventory.count-sessions.create', [
            'cooperativeId' => $cooperative->getKey(),
        ]), [
            'inventory_type' => 'full',
            'idempotency_key' => 'full-inventory-conflict-001',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', __('operations.inventory_stock_conflict'));
    }

    public function test_inventory_initialization_options_exclude_products_that_already_have_a_stock_record(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->createCooperativeAdminFor($cooperative);
        $this->actingAs($admin);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'ml'],
            ['label' => 'Millilitre (ml)', 'dimension' => 'volume', 'sort_order' => 4, 'is_active' => true],
        );
        $initialized = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Huile déjà initialisée',
            'unit_id' => $unit->getKey(),
        ]);
        Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Miel sans stock',
            'unit_id' => $unit->getKey(),
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $initialized->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '10.000',
        ]);

        $response = $this->get(route('backoffice.inventory.index'));

        $response->assertOk()
            // The initialized product remains visible in the stock table, but not as an initialization option.
            ->assertSee('Huile déjà initialisée')
            ->assertSee('>Miel sans stock · ml</option>', false)
            ->assertDontSee('>Huile déjà initialisée · ml</option>', false);
    }

    public function test_user_can_read_available_stock_quantities_but_not_management_thresholds(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $cooperative = Cooperative::factory()->active()->create();
        $user = User::factory()->create(['cooperative_id' => (string) $cooperative->getKey()]);
        $user->roles()->attach(Role::query()->where('slug', 'user')->value('id'));
        $this->actingAs($user);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'ml'],
            ['label' => 'Millilitre (ml)', 'dimension' => 'volume', 'sort_order' => 4, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Huile confidentielle',
            'unit_id' => $unit->getKey(),
            'reference_value' => '500',
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '200.000',
        ]);
        InventoryStockThreshold::query()->create([
            'stock_id' => (string) $stock->getKey(),
            'low_stock_threshold' => '200.000',
            'updated_by' => (string) $user->getKey(),
        ]);

        $this->getJson(route('backoffice.inventory.stocks.index.all'))
            ->assertOk()
            ->assertJsonPath('data.0.status', 'Stock faible')
            ->assertJsonPath('data.0.available_quantity', '200')
            ->assertJsonPath('data.0.available_pieces', '200')
            ->assertJsonPath('data.0.low_stock_threshold', '');

        $this->getJson(route('backoffice.inventory.stocks.show', ['stockId' => $stock->getKey()]))
            ->assertOk()
            ->assertJsonPath('data.available_quantity', '200')
            ->assertJsonPath('data.available_pieces', '200')
            ->assertJsonPath('data.low_stock_threshold', '');

        $this->get(route('backoffice.inventory.index'))
            ->assertOk()
            ->assertSee('<th>Quantité disponible</th>', false)
            ->assertSee('200 pièces');
    }

    public function test_zero_available_stock_displays_out_of_stock_and_zero_pieces(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->createCooperativeAdminFor($cooperative);
        $this->actingAs($admin);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 1, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Produit épuisé',
            'unit_id' => $unit->getKey(),
        ]);
        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '0.000',
        ]);

        $this->getJson(route('backoffice.inventory.stocks.show', ['stockId' => $stock->getKey()]))
            ->assertOk()
            ->assertJsonPath('data.status', 'Rupture de stock')
            ->assertJsonPath('data.available_quantity', '0')
            ->assertJsonPath('data.available_pieces', '0');

        $this->get(route('backoffice.inventory.index'))
            ->assertOk()
            ->assertSee('Rupture de stock')
            ->assertSee('0 pièces');
    }

    public function test_inventory_workspace_shows_status_and_available_quantities(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->createCooperativeAdminFor($cooperative);
        $this->actingAs($admin);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'ml'],
            ['label' => 'Millilitre (ml)', 'dimension' => 'volume', 'sort_order' => 4, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Huile d’argan 500 ml',
            'unit_id' => $unit->getKey(),
            'reference_value' => '500.000',
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'ml',
            'quantity_on_hand' => '200.000',
        ]);

        InventoryStockThreshold::query()->create([
            'stock_id' => InventoryStock::query()
                ->where('cooperative_id', (string) $cooperative->getKey())
                ->where('stockable_id', (string) $product->getKey())
                ->value('id'),
            'low_stock_threshold' => '200.000',
            'updated_by' => (string) $admin->getKey(),
        ]);

        $response = $this->get(route('backoffice.inventory.index'));

        $response->assertOk()
            ->assertViewIs('backoffice.inventory.index')
            ->assertSee('Stock faible')
            ->assertSee($cooperative->name)
            ->assertSee('Produit ou variante')
            ->assertSee('Huile d’argan 500 ml')
            ->assertSee('u')
            ->assertSee('200')
            ->assertSee('pièces')
            ->assertDontSee('200 ml');
    }

    public function test_stock_receipt_returns_http_409_when_physical_inventory_locks_the_stock(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->createCooperativeAdminFor($cooperative);
        $this->actingAs($admin);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $manager = $this->mock(InventoryStockManager::class);
        $manager->shouldReceive('receive')
            ->once()
            ->andThrow(new InventoryReservationConflict(
                'This stock is locked by an active physical inventory count.',
            ));

        $this->postJson(route('backoffice.inventory.stocks.receive', [
            'cooperativeId' => $cooperative->getKey(),
        ]), [
            'stockable_type' => 'product',
            'stockable_id' => (string) str()->ulid(),
            'quantity' => '10',
            'reason' => 'Réception de 10 pièces',
            'movement_type' => 'purchase_receipt',
            'idempotency_key' => 'inventory-receipt-conflict-001',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', __('operations.inventory_stock_conflict'));
    }

    public function test_inventory_workspace_shows_each_stock_action_only_with_its_own_permission(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->createCooperativeAdminFor($cooperative);
        $role = Role::query()->where('slug', 'cooperative_admin')->firstOrFail();
        $adjustPermission = Permission::query()->where('slug', 'inventory.stock.adjust')->firstOrFail();
        $role->permissions()->detach($adjustPermission->getKey());

        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 1, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Stock réception seule',
            'unit_id' => $unit->getKey(),
            'is_active' => true,
        ]);
        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '5.000',
        ]);

        $this->actingAs($admin)
            ->get(route('backoffice.inventory.index'))
            ->assertOk()
            ->assertSee(__('operations.stock_entry'))
            ->assertDontSee(__('operations.manual_adjustment'));
    }
}
