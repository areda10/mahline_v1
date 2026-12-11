<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Catalog\Views;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Products\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Concerns\CreatesAuthorizedCooperativeAdmin;
use Tests\TestCase;

final class CatalogViewsTest extends TestCase
{
    use CreatesAuthorizedCooperativeAdmin;
    use RefreshDatabase;

    private Cooperative $cooperative;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cooperative = Cooperative::factory()
            ->active()
            ->create();

        $user = $this->createCooperativeAdminFor($this->cooperative);

        $this->actingAs($user);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_catalog_index_view_renders(): void
    {
        Catalog::factory()->create([
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Catalogue de test',
        ]);

        $this->get(route('backoffice.catalogs.index', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.catalogs.index')
            ->assertSee('Catalogue de test')
            ->assertSee('Créer un catalogue');
    }

    public function test_catalog_create_view_renders_form(): void
    {
        $this->get(route('backoffice.catalogs.create', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.catalogs.create')
            ->assertSee('name')
            ->assertSee('description')
            ->assertSee('Créer le catalogue');
    }

    public function test_catalog_edit_view_renders_existing_values(): void
    {
        $catalog = Catalog::factory()->create([
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Catalogue à modifier',
        ]);

        $this->get(route('backoffice.catalogs.edit', [
            'cooperative' => $this->cooperative->getKey(),
            'catalog' => $catalog->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.catalogs.edit')
            ->assertSee('Catalogue à modifier')
            ->assertSee('Enregistrer');
    }

    public function test_catalog_show_view_renders_associated_products_section(): void
    {
        $catalog = Catalog::factory()->create([
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Catalogue détaillé',
        ]);

        $this->get(route('backoffice.catalogs.show', [
            'cooperative' => $this->cooperative->getKey(),
            'catalog' => $catalog->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.catalogs.show')
            ->assertSee('Catalogue détaillé')
            ->assertSee('Produits associés')
            ->assertSee('product_id');
    }

    public function test_catalog_detail_hides_product_links_without_product_view_permission(): void
    {
        $catalog = Catalog::factory()->create([
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Catalogue sans accès produit',
        ]);
        $product = Product::factory()->forCooperative($this->cooperative)->create([
            'name' => 'Produit non consultable',
        ]);
        $catalog->products()->attach($product->getKey());

        $productView = Permission::query()->where('slug', 'products.view')->firstOrFail();
        auth()->user()->roles()->firstOrFail()->permissions()->detach($productView->getKey());

        $this->get(route('backoffice.catalogs.show', [
            'cooperative' => $this->cooperative->getKey(),
            'catalog' => $catalog->getKey(),
        ]))
            ->assertOk()
            ->assertDontSee(route('backoffice.products.show', [
                'cooperative' => $this->cooperative->getKey(),
                'product' => $product->getKey(),
            ]));
    }
}
