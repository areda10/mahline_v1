<?php

declare(strict_types=1);

namespace Tests\Framework\Domains\Products\Services;

use App\Domains\Audit\Models\AuditEvent;
use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use App\Domains\Products\Repositories\ProductRepository;
use App\Domains\Products\Services\ProductService;
use App\Domains\Products\Services\ProductVariantService;
use App\Shared\Contracts\StockUnitChangeGuard;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductService $service;

    private string $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductUnitSeeder::class);
        $this->unitId = (string) ProductUnit::query()->where('code', 'kg')->value('id');
        $this->service = app(ProductService::class);
    }

    public function test_it_creates_a_product_for_the_given_cooperative(): void
    {
        $cooperative = Cooperative::factory()->create();
        $category = Category::factory()
            ->forCooperative($cooperative)
            ->create();
        $actor = User::factory()->create();

        $product = $this->createProduct(
            (string) $cooperative->getKey(),
            [
                'name' => 'Miel naturel',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'slug' => 'miel-naturel',
                'description' => 'Miel produit au Maroc.',
                'is_active' => true,
                'category_ids' => [$category->getKey()],
            ],
            $actor,
        );

        $this->assertSame(
            $cooperative->getKey(),
            $product->cooperative_id,
        );

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'cooperative_id' => $cooperative->getKey(),
            'name' => 'Miel naturel',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
            'is_active' => true,
        ]);

        self::assertSame((string) $actor->getKey(), $product->fresh()->created_by);
        self::assertDatabaseHas('audit_events', [
            'event_key' => 'product.created',
            'subject_type' => Product::class,
            'subject_id' => $product->getKey(),
            'actor_id' => $actor->getKey(),
        ]);
        self::assertInstanceOf(AuditEvent::class, AuditEvent::query()
            ->where('subject_id', $product->getKey())
            ->firstOrFail());
    }

    public function test_it_creates_initial_variants_for_an_inactive_parent_product(): void
    {
        $cooperative = Cooperative::factory()->create();

        $product = $this->createProduct((string) $cooperative->getKey(), [
            'product_type' => 'variant',
            'name' => 'Produit en préparation',
            'is_active' => false,
            'category_ids' => [],
            'variants' => [[
                'name' => 'Format 250 g',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'price' => '15.00',
                'is_active' => true,
            ]],
        ]);

        $this->assertFalse($product->is_active);
        $this->assertCount(1, $product->variants);
        $this->assertSame('15.00', $product->variants->first()->price);
    }

    public function test_it_allows_changing_product_unit_after_stock_initialization_without_changing_reference_value(): void
    {
        $cooperative = Cooperative::factory()->create();
        $product = $this->createProduct((string) $cooperative->getKey(), [
            'name' => 'Huile 500 ml',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
            'category_ids' => [],
        ]);
        $mlUnitId = (string) ProductUnit::query()->where('code', 'ml')->value('id');

        app()->instance(StockUnitChangeGuard::class, new class implements StockUnitChangeGuard
        {
            public function hasStockRecord(string $stockableType, string $stockableId): bool
            {
                return $stockableType === 'product';
            }
        });
        $this->service = app(ProductService::class);

        $updated = $this->service->update($product, (string) $cooperative->getKey(), [
            'unit_id' => $mlUnitId,
        ]);

        $this->assertSame($mlUnitId, (string) $updated->unit_id);
        $this->assertSame('1.000', $updated->reference_value);
    }

    public function test_it_preserves_an_inactive_current_unit_when_updating_a_product(): void
    {
        $cooperative = Cooperative::factory()->create();
        $product = $this->createProduct((string) $cooperative->getKey(), [
            'name' => 'Produit avec unité conservée',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
            'is_active' => true,
        ]);
        ProductUnit::query()->whereKey($this->unitId)->update(['is_active' => false]);

        $updated = $this->service->update(
            $product,
            (string) $cooperative->getKey(),
            ['name' => 'Produit renommé'],
        );

        $this->assertSame('Produit renommé', $updated->name);
        $this->assertSame($this->unitId, (string) $updated->unit_id);
    }

    public function test_variant_product_remains_editable_after_all_variants_are_soft_deleted(): void
    {
        $cooperative = Cooperative::factory()->create();
        $product = $this->createProduct((string) $cooperative->getKey(), [
            'product_type' => 'variant',
            'name' => 'Produit à variantes',
            'is_active' => true,
            'category_ids' => [],
            'variants' => [[
                'name' => 'Format initial',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'price' => '12.00',
            ]],
        ]);
        $variant = $product->variants->firstOrFail();
        app(ProductVariantService::class)->delete($variant);

        $updated = $this->service->update(
            $product,
            (string) $cooperative->getKey(),
            ['name' => 'Produit à variantes modifié'],
        );

        $this->assertSame('variant', $updated->product_type);
        $this->assertSame('Produit à variantes modifié', $updated->name);
        $this->assertSame(0, $updated->variants->count());
    }

    public function test_checkout_does_not_fall_back_to_parent_price_for_a_variant(): void
    {
        $cooperative = Cooperative::factory()->create();
        $product = $this->createProduct((string) $cooperative->getKey(), [
            'product_type' => 'variant',
            'name' => 'Produit sans prix parent',
            'is_active' => true,
            'category_ids' => [],
            'variants' => [[
                'name' => 'Format',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'price' => '12.00',
            ]],
        ]);
        $variant = $product->variants->firstOrFail();
        Product::query()->whereKey($product->getKey())->update(['price' => '99.00']);
        ProductVariant::query()->whereKey($variant->getKey())->update(['price' => null]);

        $resolved = $this->service->resolveForCheckout(
            (string) $product->getKey(),
            (string) $variant->getKey(),
        );

        $this->assertNull($resolved?->effectivePrice);
    }

    public function test_it_accepts_piece_unit_for_a_simple_product(): void
    {
        $cooperative = Cooperative::factory()->create();
        $pieceUnit = ProductUnit::query()->where('code', 'u')->firstOrFail();

        $product = $this->createProduct(
            (string) $cooperative->getKey(),
            [
                'name' => 'Produit vendu à la pièce',
                'unit_id' => (string) $pieceUnit->getKey(),
                'reference_value' => '1',
            ],
        );

        $this->assertSame('u', $product->unit->code);
    }

    public function test_it_rejects_product_creation_without_a_registered_unit(): void
    {
        $cooperative = Cooperative::factory()->create();

        $this->expectException(ValidationException::class);

        $this->createProduct(
            (string) $cooperative->getKey(),
            ['name' => 'Produit sans unité'],
        );
    }

    public function test_product_creation_requires_at_least_one_active_category(): void
    {
        $cooperative = Cooperative::factory()->create();

        try {
            $this->service->create((string) $cooperative->getKey(), [
                'name' => 'Produit sans catégorie',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'price' => '10.00',
            ]);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('category_ids', $exception->errors());

            return;
        }

        $this->fail('La création d’un produit sans catégorie active doit être refusée.');
    }

    public function test_it_does_not_return_another_cooperatives_product(): void
    {
        $firstCooperative = Cooperative::factory()->create();
        $secondCooperative = Cooperative::factory()->create();

        $product = $this->createProduct(
            (string) $firstCooperative->getKey(),
            [
                'name' => 'Miel naturel',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'slug' => 'miel-naturel',
                'is_active' => true,
            ],
        );

        $this->assertSame(
            $firstCooperative->getKey(),
            $product->cooperative_id,
        );

        // Un filtre de repository doit exclure ce produit
        // lorsqu'on recherche les produits de la seconde coopérative.
        $repository = app(
            ProductRepository::class,
        );

        $this->assertSame(
            0,
            $repository
                ->paginateForCooperative(
                    (string) $secondCooperative->getKey(),
                )
                ->total(),
        );
    }

    public function test_it_deactivates_a_product_without_deleting_it(): void
    {
        $cooperative = Cooperative::factory()->create();

        $product = $this->createProduct(
            (string) $cooperative->getKey(),
            [
                'name' => 'Amlou traditionnel',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'slug' => 'amlou-traditionnel',
                'is_active' => true,
            ],
        );

        $this->service->deactivate($product);

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'is_active' => false,
            'deleted_at' => null,
        ]);
    }

    public function test_restoring_product_without_an_active_category_keeps_it_inactive(): void
    {
        $cooperative = Cooperative::factory()->create();
        $product = $this->createProduct((string) $cooperative->getKey(), [
            'name' => 'Produit sans catégorie',
            'unit_id' => $this->unitId,
            'reference_value' => '1',
            'is_active' => true,
            'category_ids' => [],
        ]);

        $this->assertTrue($product->is_active);
        $product->categories()->firstOrFail()->update(['is_active' => false]);

        $this->service->delete($product);
        $restored = $this->service->restore($product);

        $this->assertTrue($restored);
        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'deleted_at' => null,
            'is_active' => false,
        ]);
    }

    public function test_it_soft_deletes_a_product(): void
    {
        $cooperative = Cooperative::factory()->create();

        $product = $this->createProduct(
            (string) $cooperative->getKey(),
            [
                'name' => 'Huile d'.'argan',
                'unit_id' => $this->unitId,
                'reference_value' => '1',
                'slug' => 'huile-argan',
                'is_active' => true,
            ],
        );

        $this->service->delete($product);

        $this->assertSoftDeleted('products', [
            'id' => $product->getKey(),
        ]);
    }

    /**
     * Les scénarios de service utilisent une catégorie active par défaut,
     * conformément à la règle métier de création des produits.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createProduct(
        string $cooperativeId,
        array $attributes,
        ?User $actor = null,
    ): Product {
        if (($attributes['category_ids'] ?? []) === []) {
            $category = Category::factory()
                ->forCooperative($cooperativeId)
                ->create();

            $attributes['category_ids'] = [(string) $category->getKey()];
        }

        if (($attributes['product_type'] ?? 'simple') === 'simple' && ! array_key_exists('price', $attributes)) {
            $attributes['price'] = '10.00';
        }

        return $this->service->create($cooperativeId, $attributes, $actor);
    }
}
