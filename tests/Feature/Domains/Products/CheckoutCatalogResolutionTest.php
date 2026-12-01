<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Products\Contracts\CheckoutCatalog;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductVariant;
use App\Domains\Products\Models\ProductUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CheckoutCatalogResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_options_use_product_and_variant_names_within_the_requested_cooperative(): void
    {
        $cooperative = Cooperative::factory()->create();
        $otherCooperative = Cooperative::factory()->create();
        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'kg', 'dimension' => 'mass', 'sort_order' => 1, 'is_active' => true],
        );

        $simpleProduct = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Miel de montagne',
            'unit_id' => $unit->getKey(),
        ]);
        $variantProduct = Product::factory()->forCooperative($cooperative)->create([
            'name' => 'Huile d’olive',
            'product_type' => 'variant',
            'unit_id' => null,
        ]);
        ProductVariant::factory()->for($variantProduct)->create([
            'label' => 'Bouteille 1 L',
            'unit_id' => $unit->getKey(),
        ]);
        Product::factory()->forCooperative($otherCooperative)->create([
            'name' => 'Produit d’une autre coopérative',
            'unit_id' => $unit->getKey(),
        ]);

        $options = app(CheckoutCatalog::class)->inventoryOptionsForCooperative((string) $cooperative->getKey());

        $this->assertSame([
                'id' => (string) $variantProduct->activeVariants()->firstOrFail()->getKey(),
                'type' => 'variant',
                'label' => 'Huile d’olive · Bouteille 1 L',
                'unit_code' => 'kg',
            ],
                'id' => (string) $simpleProduct->getKey(),
                'type' => 'product',
                'label' => 'Miel de montagne',
                'unit_code' => 'kg',
            ],
            [

            [

        ], $options);
    }

    public function test_product_with_variants_is_reported_as_having_variants_when_a_variant_is_requested(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($product)->create();

        $data = app(CheckoutCatalog::class)->resolveForCheckout(
            (string) $product->getKey(),
            (string) $variant->getKey(),
        );

        $this->assertNotNull($data);
        $this->assertTrue($data->hasVariants);
        $this->assertTrue($data->variantRequested);
        $this->assertTrue($data->variantFound);
        $this->assertSame((string) $variant->getKey(), $data->variantId);
    }

    public function test_product_with_variants_is_reported_as_having_variants_when_no_variant_is_requested(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();

        $data = app(CheckoutCatalog::class)->resolveForCheckout(
            (string) $product->getKey(),
            null,
        );

        $this->assertNotNull($data);
        $this->assertTrue($data->hasVariants);
        $this->assertFalse($data->variantRequested);
    }

    public function test_missing_variant_is_not_reported_as_found(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();

        $data = app(CheckoutCatalog::class)->resolveForCheckout(
            (string) $product->getKey(),
            '01J00000000000000000000000',
        );

        $this->assertNotNull($data);
        $this->assertTrue($data->hasVariants);
        $this->assertTrue($data->variantRequested);
        $this->assertFalse($data->variantFound);
        $this->assertNull($data->variantId);
    }

    public function test_product_without_variants_is_reported_correctly(): void
    {
        $product = Product::factory()->create();

        $data = app(CheckoutCatalog::class)->resolveForCheckout(
            (string) $product->getKey(),
            null,
        );

        $this->assertNotNull($data);
        $this->assertFalse($data->hasVariants);
        $this->assertFalse($data->variantRequested);
    }
}
