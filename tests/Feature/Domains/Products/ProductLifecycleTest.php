<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products;

use App\Domains\Categories\Models\Category;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductVariant;
use App\Domains\Products\Models\ProductUnit;
use Database\Seeders\ProductUnitSeeder;
use App\Domains\Products\Services\ProductService;
use App\Domains\Products\Services\ProductVariantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ProductLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_soft_deleting_a_product_preserves_variant_rows_and_states(): void
    {
        $product = Product::factory()->create([
            'product_type' => 'variant',
            'unit_id' => null,
            'is_active' => true,
        ]);
        $activeVariant = ProductVariant::factory()->for($product)->create([
            'is_active' => true,
        ]);
        $inactiveVariant = ProductVariant::factory()->for($product)->inactive()->create();

        $service = app(ProductService::class);

        $this->assertTrue($service->delete($product));

        $this->assertSoftDeleted('products', ['id' => $product->getKey()]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $activeVariant->getKey(),
            'is_active' => true,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $inactiveVariant->getKey(),
            'is_active' => false,
            'deleted_at' => null,
        ]);
    }

    public function test_restoring_a_product_does_not_change_variant_states(): void
    {
        $product = Product::factory()->create([
            'product_type' => 'variant',
            'unit_id' => null,
            'is_active' => true,
        ]);
        $category = Category::factory()
            ->forCooperative((string) $product->cooperative_id)
            ->create();
        $product->categories()->attach($category);
        $activeVariant = ProductVariant::factory()->for($product)->create([
            'is_active' => true,
        ]);
        $inactiveVariant = ProductVariant::factory()->for($product)->inactive()->create();

        $service = app(ProductService::class);
        $service->delete($product);

        $trashedProduct = Product::withTrashed()->findOrFail($product->getKey());

        $this->assertTrue($service->restore($trashedProduct));

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'deleted_at' => null,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $activeVariant->getKey(),
            'is_active' => true,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $inactiveVariant->getKey(),
            'is_active' => false,
            'deleted_at' => null,
        ]);
    }

    public function test_product_service_rejects_zero_price_even_when_called_without_http_validation(): void
    {
        $this->seed(ProductUnitSeeder::class);
        $unitId = (string) ProductUnit::query()->where('code', 'u')->value('id');

        $product = Product::factory()->create([
            'product_type' => 'simple',
            'unit_id' => $unitId,
            'reference_value' => '1',
            'price' => '25.00',
        ]);
        $category = Category::factory()
            ->forCooperative((string) $product->cooperative_id)
            ->create();
        $product->categories()->attach($category);

        try {
            app(ProductService::class)->update(
                $product,
                (string) $product->cooperative_id,
                ['price' => '0'],
            );
            $this->fail('Le service métier doit refuser un prix nul même sans validation HTTP.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('price', $exception->errors());
        }

        $this->assertSame('25.00', $product->fresh()->price);
    }

    public function test_variant_cannot_be_updated_when_parent_product_is_inactive(): void
    {
        $product = Product::factory()->inactive()->create([
            'product_type' => 'variant',
            'unit_id' => null,
        ]);
        $variant = ProductVariant::factory()->for($product)->create();

        try {
            app(ProductVariantService::class)->update($variant, ['sku' => 'UPDATED-SKU']);
            $this->fail('Une variante d’un produit inactif ne doit pas être modifiable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product', $exception->errors());
        }
    }

    public function test_variant_cannot_be_updated_when_parent_product_is_soft_deleted(): void
    {
        $product = Product::factory()->create([
            'product_type' => 'variant',
            'unit_id' => null,
        ]);
        $variant = ProductVariant::factory()->for($product)->create();
        $product->delete();

        try {
            app(ProductVariantService::class)->update($variant, ['sku' => 'UPDATED-SKU']);
            $this->fail('Une variante d’un produit supprimé ne doit pas être modifiable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product', $exception->errors());
        }
    }
}
