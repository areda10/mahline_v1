<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\SuperAdminRoot\Http\Controllers;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use App\Domains\Products\Services\ProductVariantService;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulate the same-origin Fetch Metadata header sent by browsers.
        $this->withHeader('Sec-Fetch-Site', 'same-origin');

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $this->seed(ProductUnitSeeder::class);
    }

    public function test_root_product_form_displays_only_active_registered_units(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create']);
        $cooperative = Cooperative::factory()->active()->create();

        $inactive = ProductUnit::query()->where('code', 'ml')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.create', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->assertOk()
            ->assertViewIs('super-admin-root.cooperatives.products.create')
            ->assertSee('Kilogramme (kg)')
            ->assertSee('Gramme (g)')
            ->assertSee('Litre (L)')
            ->assertSee('Unité / pièce (u)')
            ->assertSee('Type de produit *')
            ->assertSee('Produit simple')
            ->assertSee('Produit avec variantes')
            ->assertDontSee('Millilitre (ml)')
            ->assertSee('name="unit_id"', false)
            ->assertSee('name="translations[ar][name]"', false)
            ->assertSee('name="translations[en][name]"', false);
    }

    public function test_root_product_form_displays_category_names_in_the_selected_locale(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create']);
        $cooperative = Cooperative::factory()->active()->create();
        Category::factory()->forCooperative($cooperative)->create([
            'name' => 'Miel',
            'translations' => [
                'en' => ['name' => 'Honey'],
                'ar' => ['name' => 'عسل'],
            ],
        ]);

        // The authenticated account locale takes precedence over app()->setLocale().
        $root->forceFill(['locale' => 'en'])->save();

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.create', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Honey')
            ->assertDontSee('Miel</option>', false);
    }

    public function test_root_product_create_and_edit_forms_use_the_account_locale_for_categories(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create', 'products.update']);
        $root->forceFill(['locale' => 'ar'])->save();
        $cooperative = Cooperative::factory()->active()->create();
        $category = Category::factory()->forCooperative($cooperative)->create([
            'name' => 'Miel',
            'translations' => [
                'en' => ['name' => 'Honey'],
                'ar' => ['name' => 'عسل'],
            ],
        ]);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.create', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->assertOk()
            ->assertSee('عسل')
            ->assertDontSeeText('Miel');

        $product = Product::factory()->forCooperative($cooperative)->create();
        $product->categories()->attach($category->getKey());

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.edit', [
                'cooperative' => $cooperative->getKey(),
                'product' => $product->getKey(),
            ]))
            ->assertOk()
            ->assertSee('عسل')
            ->assertDontSeeText('Miel');
    }

    public function test_root_product_index_displays_available_stock_as_integer_pieces(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.view']);
        $cooperative = Cooperative::factory()->active()->create();
        $unitId = (string) ProductUnit::query()->where('code', 'kg')->value('id');
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitId,
            'reference_value' => '1.000',
            'is_active' => true,
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '200.000',
            'quantity_reserved_normal' => '5.000',
            'quantity_quarantined' => '2.000',
            'quantity_quarantine_authorized' => '1.000',
            'quantity_reserved_quarantine' => '1.000',
        ]);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.index', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->assertOk()
            ->assertViewHas('stockQuantities', fn (array $quantities): bool => ($quantities[(string) $product->getKey()] ?? null) === '193'
            );
    }

    public function test_root_product_creation_rejects_a_missing_unit(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create']);
        $cooperative = Cooperative::factory()->active()->create();

        $this->actingAs($root)
            ->from(route('root.backoffice.cooperatives.products.create', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->post(route('root.backoffice.cooperatives.products.store', [
                'cooperative' => $cooperative->getKey(),
            ]), [
                'name' => 'Produit sans unité',
                'price' => '25.00',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['unit_id']);
    }

    public function test_root_can_create_a_variant_product_with_independent_units_and_prices(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create', 'products.update']);
        $cooperative = Cooperative::factory()->active()->create();
        $category = Category::factory()->forCooperative($cooperative)->create();
        $unitId = (string) ProductUnit::query()->where('code', 'g')->value('id');

        $this->actingAs($root)
            ->post(route('root.backoffice.cooperatives.products.store', [
                'cooperative' => $cooperative->getKey(),
            ]), [
                'product_type' => 'variant',
                'name' => 'Miel naturel',
                'description' => 'Miel de la coopérative',
                'category_ids' => [$category->getKey()],
                'variants' => [
                    ['name' => 'Pot 250 g', 'price' => '45.00', 'unit_id' => $unitId, 'reference_value' => '250', 'sku' => 'MIEL-250'],
                    ['name' => 'Pot 500 g', 'price' => '80.00', 'unit_id' => $unitId, 'reference_value' => '500', 'sku' => 'MIEL-500'],
                ],
                'is_active' => '1',
            ])
            ->assertRedirect();

        $product = Product::query()->where('cooperative_id', $cooperative->getKey())
            ->where('name', 'Miel naturel')->firstOrFail();

        $this->assertSame('variant', $product->product_type);
        $this->assertNull($product->unit_id);
        $this->assertNull($product->price);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->getKey(),
            'label' => 'Pot 250 g',
            'price' => '45.00',
            'unit_id' => $unitId,
            'reference_value' => '250.000',
            'sku' => 'MIEL-250',
        ]);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->getKey(),
            'label' => 'Pot 500 g',
            'price' => '80.00',
            'unit_id' => $unitId,
            'sku' => 'MIEL-500',
        ]);
        $this->assertSame(2, ProductVariant::query()->where('product_id', $product->getKey())->count());

        $variant = ProductVariant::query()->where('product_id', $product->getKey())->firstOrFail();

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.variants.edit', [
                'cooperative' => $cooperative->getKey(),
                'product' => $product->getKey(),
                'variant' => $variant->getKey(),
            ]))
            ->assertOk()
            ->assertSee(__('catalogue.variant_unit_change'));

    }

    public function test_root_can_create_a_product_with_arabic_and_english_content_translations(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create']);
        $cooperative = Cooperative::factory()->active()->create();
        $category = Category::factory()->forCooperative($cooperative)->create();
        $unitId = (string) ProductUnit::query()->where('code', 'ml')->value('id');

        $this->actingAs($root)
            ->post(route('root.backoffice.cooperatives.products.store', [
                'cooperative' => $cooperative->getKey(),
            ]), [
                'product_type' => 'simple',
                'name' => 'Huile d’argan',
                'description' => 'Huile naturelle',
                'price' => '120.00',
                'unit_id' => $unitId,
                'reference_value' => '500',
                'category_ids' => [$category->getKey()],
                'translations' => [
                    'ar' => ['name' => 'زيت الأركان', 'description' => 'زيت طبيعي'],
                    'en' => ['name' => 'Argan oil', 'description' => 'Natural oil'],
                ],
            ])
            ->assertRedirect();

        $product = Product::query()
            ->where('cooperative_id', $cooperative->getKey())
            ->where('name', 'Huile d’argan')
            ->firstOrFail();

        $this->assertSame('زيت الأركان', data_get($product->translations, 'ar.name'));
        $this->assertSame('Argan oil', data_get($product->translations, 'en.name'));
    }

    public function test_root_variant_product_requires_at_least_one_variant(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create']);
        $cooperative = Cooperative::factory()->active()->create();
        $category = Category::factory()->forCooperative($cooperative)->create();

        $this->actingAs($root)
            ->from(route('root.backoffice.cooperatives.products.create', ['cooperative' => $cooperative->getKey()]))
            ->post(route('root.backoffice.cooperatives.products.store', ['cooperative' => $cooperative->getKey()]), [
                'product_type' => 'variant',
                'name' => 'Miel sans format',
                'category_ids' => [$category->getKey()],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['variants']);
    }

    public function test_root_can_edit_variant_parent_when_all_variants_are_soft_deleted(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.update', 'products.delete']);
        $cooperative = Cooperative::factory()->active()->create();
        $category = Category::factory()->forCooperative($cooperative)->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'product_type' => 'variant',
            'price' => null,
            'unit_id' => null,
            'is_active' => true,
        ]);
        $product->categories()->attach($category->getKey());

        $variant = app(ProductVariantService::class)->create($product, [
            'name' => 'Variante archivée',
            'price' => '10.00',
            'unit_id' => (string) ProductUnit::query()->where('code', 'kg')->value('id'),
            'reference_value' => '1',
        ]);
        app(ProductVariantService::class)->delete($variant);

        $this->actingAs($root)
            ->put(route('root.backoffice.cooperatives.products.update', [
                'cooperative' => $cooperative->getKey(),
                'product' => $product->getKey(),
            ]), [
                'name' => 'Produit parent Root modifié',
            ])
            ->assertRedirect(route('root.backoffice.cooperatives.products.show', [
                'cooperative' => $cooperative->getKey(),
                'product' => $product->getKey(),
            ]));

        $this->assertSame('Produit parent Root modifié', $product->fresh()->name);
        $this->assertSame('variant', $product->fresh()->product_type);
    }

    public function test_root_product_edit_form_renders_the_translated_variant_type_label(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.update']);
        $cooperative = Cooperative::factory()->active()->create();
        $product = Product::factory()->forCooperative($cooperative)->create([
            'product_type' => 'variant',
        ]);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.edit', [
                'cooperative' => $cooperative->getKey(),
                'product' => $product->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Produit avec variantes — Le type ne peut pas être modifié.')
            ->assertDontSee("{{ __('catalogue.prod_variant') }}");
    }

    public function test_root_product_creation_rejects_fractional_reference_values_for_gram_unit(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create']);
        $cooperative = Cooperative::factory()->active()->create();
        $gramUnitId = (string) ProductUnit::query()->where('code', 'g')->value('id');

        $this->actingAs($root)
            ->from(route('root.backoffice.cooperatives.products.create', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->post(route('root.backoffice.cooperatives.products.store', [
                'cooperative' => $cooperative->getKey(),
            ]), [
                'name' => 'Produit root fractionnaire',
                'price' => '25.00',
                'unit_id' => $gramUnitId,
                'reference_value' => '250.5',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['reference_value']);

        $this->assertDatabaseMissing('products', [
            'cooperative_id' => $cooperative->getKey(),
            'name' => 'Produit root fractionnaire',
        ]);
    }


    public function test_root_simple_and_variant_reference_inputs_enforce_positive_integer_steps(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create', 'products.update']);
        $cooperative = Cooperative::factory()->active()->create();

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.create', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->assertOk()
            ->assertSee('id="reference_value" name="reference_value" type="number" min="1" max="999999999" step="1"', false)
            ->assertSee('type="number" min="1" max="999999999" step="1" name="variants[0][reference_value]"', false);

        $product = Product::factory()->forCooperative($cooperative)->create([
            'product_type' => 'variant',
            'price' => null,
            'unit_id' => null,
            'reference_value' => null,
        ]);
        $variant = app(ProductVariantService::class)->create($product, [
            'name' => 'Format entier',
            'price' => '12.00',
            'unit_id' => (string) ProductUnit::query()->where('code', 'ml')->value('id'),
            'reference_value' => '500',
        ]);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.products.variants.edit', [
                'cooperative' => $cooperative->getKey(),
                'product' => $product->getKey(),
                'variant' => $variant->getKey(),
            ]))
            ->assertOk()
            ->assertSee('id="reference_value" name="reference_value" type="number" min="1" max="999999999" step="1"', false);
    }

    public function test_root_variant_creation_rejects_fractional_reference_values(): void
    {
        $root = $this->actor(['cooperatives.view', 'products.create', 'products.update']);
        $cooperative = Cooperative::factory()->active()->create();
        $category = Category::factory()->forCooperative($cooperative)->create();
        $unitId = (string) ProductUnit::query()->where('code', 'ml')->value('id');

        $this->actingAs($root)
            ->from(route('root.backoffice.cooperatives.products.create', [
                'cooperative' => $cooperative->getKey(),
            ]))
            ->post(route('root.backoffice.cooperatives.products.store', [
                'cooperative' => $cooperative->getKey(),
            ]), [
                'product_type' => 'variant',
                'name' => 'Produit variante fractionnaire',
                'category_ids' => [$category->getKey()],
                'variants' => [[
                    'name' => 'Format 500.5 ml',
                    'price' => '12.00',
                    'unit_id' => $unitId,
                    'reference_value' => '500.5',
                ]],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['variants.0.reference_value']);

        $this->assertDatabaseMissing('products', [
            'cooperative_id' => $cooperative->getKey(),
            'name' => 'Produit variante fractionnaire',
        ]);
    }

    private function actor(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(
            ['slug' => 'super_admin_root'],
            ['name' => 'Super Admin Root', 'is_active' => true],
        );

        foreach ($permissions as $slug) {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug, 'is_active' => true],
            );
            $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        }

        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        return $user;
    }
}
