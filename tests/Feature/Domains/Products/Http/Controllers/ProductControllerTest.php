<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products\Http\Controllers;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Concerns\CreatesAuthorizedCooperativeAdmin;
use Tests\TestCase;

final class ProductControllerTest extends TestCase
{
    use CreatesAuthorizedCooperativeAdmin;
    use RefreshDatabase;

    private Cooperative $cooperative;

    private Category $category;

    private string $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulate the same-origin Fetch Metadata header sent by browsers.
        $this->withHeader('Sec-Fetch-Site', 'same-origin');

        $this->seed(ProductUnitSeeder::class);
        $this->unitId = (string) ProductUnit::query()->where('code', 'kg')->value('id');

        $this->cooperative = Cooperative::factory()
            ->active()
            ->create();

        $user = $this->createCooperativeAdminFor($this->cooperative);

        $this->actingAs($user);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->category = Category::factory()
            ->forCooperative($this->cooperative)
            ->create([
                'is_active' => true,
            ]);
    }

    public function test_product_unit_labels_follow_the_current_interface_locale(): void
    {
        $unit = ProductUnit::query()->where('code', 'kg')->firstOrFail();

        app()->setLocale('en');
        self::assertSame('Kilogram (kg)', $unit->localized_label);

        app()->setLocale('ar');
        self::assertSame('كيلوغرام (kg)', $unit->localized_label);

        app()->setLocale('fr');
        self::assertSame('Kilogramme (kg)', $unit->localized_label);
    }

    public function test_product_form_displays_category_names_in_the_selected_locale(): void
    {
        $this->category->forceFill([
            'translations' => [
                'en' => ['name' => 'Global Honey'],
                'ar' => ['name' => 'عسل عالمي'],
            ],
        ])->save();

        // Category translations follow the authenticated account preference.
        auth()->user()->forceFill(['locale' => 'en'])->save();

        $this->get(route('backoffice.products.create', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Global Honey')
            ->assertDontSee('— '.$this->category->name.'</option>', false);
    }

    public function test_product_index_returns_successful_response(): void
    {
        $response = $this->get(route(
            'backoffice.products.index',
            ['cooperative' => $this->cooperative->getKey()],
        ));

        $response->assertOk()
            ->assertViewIs('backoffice.products.index');
    }

    public function test_product_index_uses_localized_product_category_and_cooperative_names(): void
    {
        $actor = auth()->user();
        $actor->forceFill(['locale' => 'en'])->save();
        $this->cooperative->forceFill([
            'translations' => ['en' => ['name' => 'Cooperative English']],
        ])->save();
        $this->category->forceFill([
            'translations' => ['en' => ['name' => 'Organic food']],
        ])->save();

        $product = Product::factory()->forCooperative($this->cooperative)->create([
            'unit_id' => $this->unitId,
            'reference_value' => '500.000',
            'translations' => [
                'en' => [
                    'name' => 'Mountain honey',
                    'description' => 'Natural mountain honey',
                ],
            ],
        ]);
        $product->categories()->attach($this->category->getKey());

        $this->get(route('backoffice.products.index', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Cooperative English')
            ->assertSee('Mountain honey')
            ->assertSee('Natural mountain honey')
            ->assertSee('Organic food')
            ->assertSee('View')
            ->assertSee('Edit')
            ->assertDontSee('Miel de montagne');
    }

    public function test_product_index_displays_available_stock_as_integer_pieces(): void
    {
        $product = Product::factory()->forCooperative($this->cooperative)->create([
            'unit_id' => $this->unitId,
            'reference_value' => '1.000',
            'is_active' => true,
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $this->cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '200.000',
            'quantity_reserved_normal' => '5.000',
            'quantity_quarantined' => '2.000',
            'quantity_quarantine_authorized' => '1.000',
            'quantity_reserved_quarantine' => '1.000',
        ]);

        $this->get(route('backoffice.products.index', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertViewHas('stockQuantities', fn (array $quantities): bool => ($quantities[(string) $product->getKey()] ?? null) === '193'
            );
    }

    public function test_product_show_displays_available_stock_using_inventory_piece_calculation(): void
    {
        $product = Product::factory()->forCooperative($this->cooperative)->create([
            'unit_id' => $this->unitId,
            'reference_value' => '1.000',
            'is_active' => true,
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $this->cooperative->getKey(),
            'stockable_type' => 'product',
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '200.000',
            'quantity_reserved_normal' => '5.000',
            'quantity_quarantined' => '2.000',
            'quantity_quarantine_authorized' => '1.000',
            'quantity_reserved_quarantine' => '1.000',
        ]);

        $this->get(route('backoffice.products.show', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))
            ->assertOk()
            ->assertSee('193 pièces');
    }

    public function test_variant_product_type_and_variant_column_use_distinct_labels(): void
    {
        $product = Product::factory()->forCooperative($this->cooperative)->create([
            'unit_id' => $this->unitId,
            'reference_value' => '1.000',
            'product_type' => 'variant',
            'is_active' => true,
        ]);

        $this->get(route('backoffice.products.show', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Produit avec variantes')
            ->assertSee('<th>Variante</th>', false);
    }

    public function test_product_create_form_uses_localized_product_type_and_variant_labels(): void
    {
        $this->get(route('backoffice.products.create', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Type de produit *')
            ->assertSee('Produit simple')
            ->assertSee('Produit avec variantes');
    }

    public function test_product_detail_translates_missing_stock_and_product_deletion_action(): void
    {
        $product = Product::factory()->forCooperative($this->cooperative)->create([
            'unit_id' => $this->unitId,
            'reference_value' => '1.000',
            'is_active' => true,
        ]);

        $this->get(route('backoffice.products.show', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Non initialisé')
            ->assertSee('Supprimer le produit')
            ->assertSee('0 / 10 image(s) active(s).')
            ->assertSee('JPG, PNG ou WebP');
    }

    public function test_product_can_be_created_with_a_category(): void
    {
        $response = $this->post(route(
            'backoffice.products.store',
            ['cooperative' => $this->cooperative->getKey()],
        ), [
            'name' => 'Miel de montagne',
            'description' => 'Miel naturel',
            'price' => '125.50',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
            'is_active' => true,
            'category_ids' => [
                $this->category->getKey(),
            ],
            'catalog_ids' => [],
        ]);

        $product = Product::query()
            ->where('cooperative_id', $this->cooperative->getKey())
            ->where('name', 'Miel de montagne')
            ->firstOrFail();

        $response->assertRedirectToRoute(
            'backoffice.products.show',
            [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $product->getKey(),
            ],
        );

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Miel de montagne',
            'price' => '125.50',
            'reference_value' => '1.000',
            'currency' => 'MAD',
            'slug' => 'miel-de-montagne',
            'is_active' => true,
            'deleted_at' => null,
        ]);

        $this->assertDatabaseHas('category_product', [
            'category_id' => $this->category->getKey(),
            'product_id' => $product->getKey(),
        ]);
    }

    public function test_gram_product_accepts_an_integer_reference_value(): void
    {
        $gramUnitId = (string) ProductUnit::query()->where('code', 'g')->value('id');

        $this->post(route('backoffice.products.store', [
            'cooperative' => $this->cooperative->getKey(),
        ]), [
            'name' => 'Produit 500 grammes',
            'price' => '25.00',
            'unit_id' => $gramUnitId,
            'reference_value' => '500',
            'category_ids' => [$this->category->getKey()],
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Produit 500 grammes',
            'reference_value' => '500.000',
        ]);
    }

    public function test_fractional_reference_values_are_rejected_for_every_supported_unit(): void
    {
        foreach (['kg', 'g', 'l', 'ml', 'u'] as $unitCode) {
            $unitId = (string) ProductUnit::query()->where('code', $unitCode)->value('id');

            $this->from(route('backoffice.products.create', [
                'cooperative' => $this->cooperative->getKey(),
            ]))->post(route('backoffice.products.store', [
                'cooperative' => $this->cooperative->getKey(),
            ]), [
                'name' => 'Produit fractionnaire '.$unitCode,
                'price' => '25.00',
                'unit_id' => $unitId,
                'reference_value' => '1.5',
                'category_ids' => [$this->category->getKey()],
            ])->assertRedirect()->assertSessionHasErrors(['reference_value']);

            $this->assertDatabaseMissing('products', [
                'cooperative_id' => $this->cooperative->getKey(),
                'name' => 'Produit fractionnaire '.$unitCode,
            ]);
        }
    }

    public function test_product_creation_requires_an_active_registered_unit(): void
    {
        $response = $this->from(route(
            'backoffice.products.create',
            ['cooperative' => $this->cooperative->getKey()],
        ))->post(route(
            'backoffice.products.store',
            ['cooperative' => $this->cooperative->getKey()],
        ), [
            'name' => 'Produit sans unité',
            'price' => '20.00',
            'category_ids' => [$this->category->getKey()],
        ]);

        $response->assertRedirect()->assertSessionHasErrors(['unit_id']);

        $this->assertDatabaseMissing('products', [
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Produit sans unité',
        ]);
    }

    public function test_product_creation_rejects_an_inactive_unit(): void
    {
        $unit = ProductUnit::query()->whereKey($this->unitId)->firstOrFail();
        $unit->update(['is_active' => false]);

        $this->from(route(
            'backoffice.products.create',
            ['cooperative' => $this->cooperative->getKey()],
        ))->post(route(
            'backoffice.products.store',
            ['cooperative' => $this->cooperative->getKey()],
        ), [
            'name' => 'Produit unité inactive',
            'price' => '20.00',
            'unit_id' => $this->unitId,
            'category_ids' => [$this->category->getKey()],
        ])->assertRedirect()->assertSessionHasErrors(['unit_id']);
    }

    public function test_product_creation_requires_a_name(): void
    {
        $response = $this->from(route(
            'backoffice.products.create',
            ['cooperative' => $this->cooperative->getKey()],
        ))->post(route(
            'backoffice.products.store',
            ['cooperative' => $this->cooperative->getKey()],
        ), [
            'description' => 'Produit sans nom',
            'unit_id' => $this->unitId,
            'category_ids' => [$this->category->getKey()],
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseMissing('products', [
            'cooperative_id' => $this->cooperative->getKey(),
            'description' => 'Produit sans nom',
        ]);
    }

    public function test_simple_product_update_requires_a_registered_unit(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create(['name' => 'Produit historique sans unité']);

        $this->patch(route('backoffice.products.update', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]), [
            'name' => 'Produit modifié sans unité',
        ])->assertRedirect()->assertSessionHasErrors(['unit_id']);

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'name' => 'Produit historique sans unité',
        ]);
    }

    public function test_product_can_be_updated(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create([
                'name' => 'Ancien produit',
                'slug' => 'ancien-produit',
                'is_active' => true,
            ]);

        $product->categories()->attach($this->category->getKey());

        $response = $this->patch(route(
            'backoffice.products.update',
            [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $product->getKey(),
            ],
        ), [
            'name' => 'Produit modifié',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
        ]);

        $response->assertRedirectToRoute(
            'backoffice.products.show',
            [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $product->getKey(),
            ],
        );

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'name' => 'Produit modifié',
            'slug' => 'produit-modifie',
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }

    public function test_product_can_be_deleted_logically(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create();

        $response = $this->delete(route(
            'backoffice.products.destroy',
            [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $product->getKey(),
            ],
        ));

        $response->assertRedirectToRoute(
            'backoffice.products.index',
            ['cooperative' => $this->cooperative->getKey()],
        );

        $this->assertSoftDeleted('products', [
            'id' => $product->getKey(),
        ]);
    }

    public function test_inactive_product_can_be_reactivated(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->inactive()
            ->create();

        $product->categories()->attach($this->category->getKey());

        $response = $this->patch(route(
            'backoffice.products.reactivate',
            [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $product->getKey(),
            ],
        ));

        $response->assertRedirectToRoute(
            'backoffice.products.show',
            [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $product->getKey(),
            ],
        );

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }

    public function test_product_from_another_cooperative_is_not_found(): void
    {
        $otherCooperative = Cooperative::factory()
            ->active()
            ->create();

        $foreignProduct = Product::factory()
            ->forCooperative($otherCooperative)
            ->create();

        $response = $this->get(route(
            'backoffice.products.show',
            [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $foreignProduct->getKey(),
            ],
        ));

        $response->assertNotFound();
    }

    public function test_product_from_another_cooperative_cannot_be_updated_or_deleted(): void
    {
        $otherCooperative = Cooperative::factory()->active()->create();
        $foreignProduct = Product::factory()
            ->forCooperative($otherCooperative)
            ->create(['name' => 'Produit privé']);

        $this->patch(route('backoffice.products.update', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $foreignProduct->getKey(),
        ]), ['name' => 'Tentative de modification'])
            ->assertNotFound();

        $this->delete(route('backoffice.products.destroy', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $foreignProduct->getKey(),
        ]))->assertNotFound();

        $this->assertDatabaseHas('products', [
            'id' => $foreignProduct->getKey(),
            'cooperative_id' => $otherCooperative->getKey(),
            'name' => 'Produit privé',
            'deleted_at' => null,
        ]);
    }

    public function test_simple_product_creation_requires_at_least_one_category(): void
    {
        $this->from(route('backoffice.products.create', [
            'cooperative' => $this->cooperative->getKey(),
        ]))->post(route('backoffice.products.store', [
            'cooperative' => $this->cooperative->getKey(),
        ]), [
            'name' => 'Produit sans catégorie',
            'price' => '20.00',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
            'is_active' => true,
            'category_ids' => [],
        ])->assertRedirect()->assertSessionHasErrors(['category_ids']);

        $this->assertDatabaseMissing('products', [
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Produit sans catégorie',
        ]);
    }

    public function test_product_index_can_filter_active_and_inactive_products(): void
    {
        $active = Product::factory()->forCooperative($this->cooperative)->create([
            'name' => 'Produit actif filtré',
            'is_active' => true,
        ]);
        $inactive = Product::factory()->forCooperative($this->cooperative)->inactive()->create([
            'name' => 'Produit inactif filtré',
        ]);

        $this->get(route('backoffice.products.index', [
            'cooperative' => $this->cooperative->getKey(),
            'status' => 'active',
        ]))->assertOk()->assertSee('Produit actif filtré')->assertDontSee('Produit inactif filtré');

        $this->get(route('backoffice.products.index', [
            'cooperative' => $this->cooperative->getKey(),
            'status' => 'inactive',
        ]))->assertOk()->assertSee('Produit inactif filtré')->assertDontSee('Produit actif filtré');
    }

    public function test_uncategorized_legacy_product_must_receive_a_category_before_update(): void
    {
        $product = Product::factory()->forCooperative($this->cooperative)->create([
            'unit_id' => $this->unitId,
            'reference_value' => '1.000',
        ]);

        $this->patch(route('backoffice.products.update', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]), [
            'name' => 'Produit à catégoriser',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
        ])->assertRedirect()->assertSessionHasErrors(['category_ids']);

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'name' => $product->name,
        ]);
    }
}
