<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Domains\Products\Models\ProductVariant;
use App\Domains\Products\Services\ProductService;
use App\Domains\Products\Services\ProductVariantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ProductInventoryUnitGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_unit_can_change_after_inventory_stock_is_initialized_without_converting_stock(): void
    {
        $cooperative = Cooperative::factory()->create();
        $unitKg = $this->unit('kg');
        $unitG = $this->unit('g');
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitKg->getKey(),
            'reference_value' => '1.000',
        ]);
        $this->attachActiveCategory($product, $cooperative);

        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '200.000',
        ]);

        app(ProductService::class)->update(
            $product,
            (string) $cooperative->getKey(),
            ['unit_id' => (string) $unitG->getKey()],
        );

        $this->assertSame((string) $unitG->getKey(), (string) $product->fresh()->unit_id);
        $this->assertSame('1.000', $product->fresh()->reference_value);
        $this->assertSame('200.000', $stock->fresh()->quantity_on_hand);
        $this->assertSame('u', $stock->fresh()->unit_code);
    }

    public function test_variant_unit_can_change_after_inventory_stock_is_initialized_without_converting_stock(): void
    {
        $cooperative = Cooperative::factory()->create();
        $unitKg = $this->unit('kg');
        $unitG = $this->unit('g');
        $product = Product::factory()->forCooperative($cooperative)->create([
            'product_type' => 'variant',
            'unit_id' => null,
        ]);
        $variant = ProductVariant::factory()->for($product)->create([
            'unit_id' => $unitKg->getKey(),
            'reference_value' => '1.000',
        ]);

        $stock = InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::VARIANT->value,
            'stockable_id' => (string) $variant->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '75.000',
        ]);

        app(ProductVariantService::class)->update($variant, [
            'unit_id' => (string) $unitG->getKey(),
        ]);

        $this->assertSame((string) $unitG->getKey(), (string) $variant->fresh()->unit_id);
        $this->assertSame('1.000', $variant->fresh()->reference_value);
        $this->assertSame('75.000', $stock->fresh()->quantity_on_hand);
        $this->assertSame('u', $stock->fresh()->unit_code);
    }

    public function test_product_reference_value_cannot_change_after_inventory_stock_is_initialized(): void
    {
        $cooperative = Cooperative::factory()->create();
        $unitKg = $this->unit('kg');
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitKg->getKey(),
            'reference_value' => '1.000',
        ]);
        $this->attachActiveCategory($product, $cooperative);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::PRODUCT->value,
            'stockable_id' => (string) $product->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '0.000',
        ]);

        try {
            app(ProductService::class)->update(
                $product,
                (string) $cooperative->getKey(),
                ['unit_id' => (string) $unitKg->getKey(), 'reference_value' => '2'],
            );
            $this->fail('La valeur de référence du produit ne doit plus changer après initialisation du stock.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reference_value', $exception->errors());
        }
    }

    public function test_variant_reference_value_cannot_change_after_inventory_stock_is_initialized(): void
    {
        $cooperative = Cooperative::factory()->create();
        $unitKg = $this->unit('kg');
        $product = Product::factory()->forCooperative($cooperative)->create([
            'product_type' => 'variant',
            'unit_id' => null,
        ]);
        $variant = ProductVariant::factory()->for($product)->create([
            'unit_id' => $unitKg->getKey(),
            'reference_value' => '1.000',
        ]);

        InventoryStock::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'stockable_type' => InventoryStockableType::VARIANT->value,
            'stockable_id' => (string) $variant->getKey(),
            'unit_code' => 'u',
            'quantity_on_hand' => '0.000',
        ]);

        try {
            app(ProductVariantService::class)->update($variant, [
                'unit_id' => (string) $unitKg->getKey(),
                'reference_value' => '2',
            ]);
            $this->fail('La valeur de référence de la variante ne doit plus changer après initialisation du stock.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reference_value', $exception->errors());
        }
    }

    public function test_inventory_catalog_exposes_reference_values_for_products_and_variants(): void
    {
        $cooperative = Cooperative::factory()->create();
        $unitG = $this->unit('g');
        $unitMl = $this->unit('ml');

        $simple = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unitG->getKey(),
            'reference_value' => '500.000',
        ]);
        $variantProduct = Product::factory()->forCooperative($cooperative)->create([
            'product_type' => 'variant',
            'unit_id' => null,
            'price' => null,
        ]);
        $variant = ProductVariant::factory()->for($variantProduct)->create([
            'unit_id' => $unitMl->getKey(),
            'reference_value' => '250.000',
            'label' => 'Petite bouteille',
        ]);

        $options = app(ProductService::class)->inventoryOptionsForCooperative((string) $cooperative->getKey());

        $simpleOption = collect($options)->firstWhere('id', (string) $simple->getKey());
        $variantOption = collect($options)->firstWhere('id', (string) $variant->getKey());

        $this->assertNotNull($simpleOption);
        $this->assertNotNull($variantOption);
        $this->assertSame((string) $simple->name.' · 500', $simpleOption['label']);
        $this->assertSame((string) $variantProduct->name.' · Petite bouteille · 250', $variantOption['label']);
        $this->assertSame('g', $simpleOption['unit_code']);
        $this->assertSame('ml', $variantOption['unit_code']);

        $resolved = app(ProductService::class)->resolveForInventory('variant', (string) $variant->getKey());
        $this->assertNotNull($resolved);
        $this->assertSame('250.000', $resolved->referenceValue);
    }


    private function attachActiveCategory(Product $product, Cooperative $cooperative): void
    {
        $category = Category::factory()->forCooperative($cooperative)->create();
        $product->categories()->attach($category->getKey());
    }

    private function unit(string $code): ProductUnit
    {
        return ProductUnit::query()->firstOrCreate(
            ['code' => $code],
            [
                'label' => $code,
                'dimension' => in_array($code, ['kg', 'g'], true) ? 'mass' : 'count',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );
    }
}
