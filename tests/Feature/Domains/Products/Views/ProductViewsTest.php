<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Products\Views;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Products\Models\Product;
use Database\Seeders\ProductUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Concerns\CreatesAuthorizedCooperativeAdmin;
use Tests\TestCase;

final class ProductViewsTest extends TestCase
{
    use CreatesAuthorizedCooperativeAdmin;
    use RefreshDatabase;

    private Cooperative $cooperative;

    private Category $category;

    private Catalog $catalog;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductUnitSeeder::class);

        $this->cooperative = Cooperative::factory()
            ->active()
            ->create();

        $user = $this->createCooperativeAdminFor($this->cooperative);

        $this->actingAs($user);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->category = Category::factory()
            ->forCooperative($this->cooperative)
            ->create(['name' => 'Catégorie de test']);

        $this->catalog = Catalog::factory()->create([
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Catalogue de test',
        ]);
    }

    public function test_product_index_view_renders(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create(['name' => 'Produit de test']);

        $product->categories()->attach($this->category->getKey());
        $product->catalogs()->attach($this->catalog->getKey());

        $this->get(route('backoffice.products.index', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.products.index')
            ->assertSee('Produit de test')
            ->assertSee('Catégorie de test')
            ->assertSee('Catalogue de test')
            ->assertSee('Image')
            ->assertSee('Quantité')
            ->assertSee('Actions')
            ->assertSee('0 pièce(s)')
            ->assertDontSee('Supprimer');
    }

    public function test_product_create_view_renders_category_and_catalog_selectors(): void
    {
        $this->get(route('backoffice.products.create', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.products.create')
            ->assertSee('Catégorie de test')
            ->assertSee('Catalogue de test')
            ->assertSee('category_ids[]')
            ->assertSee('catalog_ids[]')
            ->assertSee('Unité de contenu / conditionnement *')
            ->assertSee('Kilogramme (kg)')
            ->assertSee('Unité / pièce (u)')
            ->assertSee('name="unit_id" required', false)
            ->assertSee('name="reference_value"', false);
    }

    public function test_product_edit_view_renders_existing_values(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create(['name' => 'Produit à modifier']);

        $product->categories()->attach($this->category->getKey());
        $product->catalogs()->attach($this->catalog->getKey());

        $this->get(route('backoffice.products.edit', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.products.edit')
            ->assertSee('Produit à modifier')
            ->assertSee('Catégorie de test')
            ->assertSee('Catalogue de test')
            ->assertSee('Enregistrer')
            ->assertSee('Supprimer le produit')
            ->assertSee('name="unit_id"', false)
            ->assertSee('name="reference_value"', false);
    }

    public function test_product_show_view_renders_details_and_relations(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create(['name' => 'Produit détaillé']);

        $product->categories()->attach($this->category->getKey());
        $product->catalogs()->attach($this->catalog->getKey());

        $this->get(route('backoffice.products.show', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.products.show')
            ->assertSee('Produit détaillé')
            ->assertSee('Catégorie de test')
            ->assertSee('Catalogue de test')
            ->assertSee('Images du produit')
            ->assertSee('Ajouter des images')
            ->assertSee('product_image', false)
            ->assertSee('Contenance / poids par pièce');
    }

    public function test_product_detail_hides_catalog_links_without_catalog_view_permission(): void
    {
        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create(['name' => 'Produit sans accès catalogue']);
        $product->catalogs()->attach($this->catalog->getKey());

        $catalogView = Permission::query()->where('slug', 'catalogs.view')->firstOrFail();
        $this->actingAs(auth()->user());
        auth()->user()->roles()->firstOrFail()->permissions()->detach($catalogView->getKey());

        $this->get(route('backoffice.products.show', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))
            ->assertOk()
            ->assertDontSee(route('backoffice.catalogs.show', [
                'cooperative' => $this->cooperative->getKey(),
                'catalog' => $this->catalog->getKey(),
            ]));
    }

    public function test_user_can_consult_own_cooperative_product_details_without_mutation_actions(): void
    {
        $role = Role::query()->where('slug', 'user')->firstOrFail();
        $staff = User::factory()->create([
            'cooperative_id' => $this->cooperative->getKey(),
        ]);
        $staff->roles()->sync([$role->getKey()]);
        $this->actingAs($staff);

        $product = Product::factory()
            ->forCooperative($this->cooperative)
            ->create(['name' => 'Huile d’argan 500']);

        $this->get(route('backoffice.products.index', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.products.index')
            ->assertSee('user-shell', false)
            ->assertSee('Huile d’argan 500');

        $this->get(route('backoffice.products.show', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))
            ->assertOk()
            ->assertViewIs('backoffice.products.show')
            ->assertSee('Huile d’argan 500')
            ->assertSee('user-shell', false)
            ->assertSee('Unité de stock')
            ->assertDontSee('Modifier le produit')
            ->assertDontSee('Ajouter une variante')
            ->assertDontSee('Supprimer le produit');

        $this->get(route('backoffice.products.create', [
            'cooperative' => $this->cooperative->getKey(),
        ]))->assertForbidden();

        $this->get(route('backoffice.products.edit', [
            'cooperative' => $this->cooperative->getKey(),
            'product' => $product->getKey(),
        ]))->assertForbidden();
    }

    public function test_user_cannot_consult_products_from_another_cooperative(): void
    {
        $role = Role::query()->where('slug', 'user')->firstOrFail();
        $otherCooperative = Cooperative::factory()->active()->create();
        $staff = User::factory()->create([
            'cooperative_id' => $this->cooperative->getKey(),
        ]);
        $staff->roles()->sync([$role->getKey()]);
        $this->actingAs($staff);

        $product = Product::factory()
            ->forCooperative($otherCooperative)
            ->create();

        $this->get(route('backoffice.products.show', [
            'cooperative' => $otherCooperative->getKey(),
            'product' => $product->getKey(),
        ]))->assertForbidden();
    }
}
