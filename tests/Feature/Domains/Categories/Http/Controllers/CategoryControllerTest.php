<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Categories\Http\Controllers;

use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Concerns\CreatesAuthorizedCooperativeAdmin;
use Tests\TestCase;

final class CategoryControllerTest extends TestCase
{
    use CreatesAuthorizedCooperativeAdmin;
    use RefreshDatabase;

    private Cooperative $cooperative;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulate the same-origin Fetch Metadata header sent by browsers.
        $this->withHeader('Sec-Fetch-Site', 'same-origin');

        $this->cooperative = Cooperative::factory()
            ->active()
            ->create();

        $user = $this->createCooperativeAdminFor($this->cooperative);

        $this->actingAs($user);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_category_index_returns_successful_response(): void
    {
        $response = $this->get(route(
            'backoffice.categories.index',
            ['cooperative' => $this->cooperative->getKey()],
        ));

        $response->assertOk()
            ->assertViewIs('backoffice.categories.index');
    }

    public function test_category_index_uses_localized_category_and_cooperative_content(): void
    {
        $user = auth()->user();
        $user->forceFill(['locale' => 'en'])->save();
        $this->cooperative->forceFill([
            'translations' => ['en' => ['name' => 'Cooperative English']],
        ])->save();

        Category::factory()->forCooperative($this->cooperative)->create([
            'name' => 'Fruits secs',
            'description' => 'Catégorie de fruits secs',
            'translations' => [
                'en' => [
                    'name' => 'Dried fruits',
                    'description' => 'Dried fruit category',
                ],
            ],
        ]);

        $this->get(route('backoffice.categories.index', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Cooperative English')
            ->assertSee('Dried fruits')
            ->assertSee('Dried fruit category')
            ->assertDontSee('Fruits secs');
    }

    public function test_cooperative_category_form_localizes_parent_category_names(): void
    {
        $parent = Category::factory()->forCooperative($this->cooperative)->create([
            'name' => 'Miel locale',
            'translations' => ['en' => ['name' => 'Local Honey']],
        ]);
        auth()->user()->forceFill(['locale' => 'en'])->save();

        $this->get(route('backoffice.categories.create', [
            'cooperative' => $this->cooperative->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Local Honey')
            ->assertDontSeeText('Miel locale');
    }

    public function test_local_category_can_be_created(): void
    {
        $response = $this->post(route(
            'backoffice.categories.store',
            ['cooperative' => $this->cooperative->getKey()],
        ), [
            'name' => 'Fruits secs',
            'description' => 'Catégorie de fruits secs',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response->assertRedirectToRoute(
            'backoffice.categories.index',
            ['cooperative' => $this->cooperative->getKey()],
        );

        $this->assertDatabaseHas('categories', [
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Fruits secs',
            'slug' => 'fruits-secs',
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }

    public function test_category_creation_requires_a_name(): void
    {
        $response = $this->from(route(
            'backoffice.categories.create',
            ['cooperative' => $this->cooperative->getKey()],
        ))->post(route(
            'backoffice.categories.store',
            ['cooperative' => $this->cooperative->getKey()],
        ), [
            'description' => 'Catégorie sans nom',
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseMissing('categories', [
            'cooperative_id' => $this->cooperative->getKey(),
            'description' => 'Catégorie sans nom',
        ]);
    }

    public function test_category_can_be_updated(): void
    {
        $category = Category::factory()
            ->forCooperative($this->cooperative)
            ->create([
                'name' => 'Ancien nom',
                'slug' => 'ancien-nom',
            ]);

        $response = $this->patch(route(
            'backoffice.categories.update',
            [
                'cooperative' => $this->cooperative->getKey(),
                'category' => $category->getKey(),
            ],
        ), [
            'name' => 'Nouvelle catégorie',
        ]);

        $response->assertRedirectToRoute(
            'backoffice.categories.index',
            ['cooperative' => $this->cooperative->getKey()],
        );

        $this->assertDatabaseHas('categories', [
            'id' => $category->getKey(),
            'cooperative_id' => $this->cooperative->getKey(),
            'name' => 'Nouvelle catégorie',
            'slug' => 'nouvelle-categorie',
            'deleted_at' => null,
        ]);
    }

    public function test_category_can_be_deleted_without_physical_deletion(): void
    {
        $category = Category::factory()
            ->forCooperative($this->cooperative)
            ->create();

        $response = $this->delete(route(
            'backoffice.categories.destroy',
            [
                'cooperative' => $this->cooperative->getKey(),
                'category' => $category->getKey(),
            ],
        ));

        $response->assertRedirectToRoute(
            'backoffice.categories.index',
            ['cooperative' => $this->cooperative->getKey()],
        );

        $this->assertSoftDeleted('categories', [
            'id' => $category->getKey(),
        ]);
    }

    public function test_category_from_another_cooperative_is_not_found(): void
    {
        $otherCooperative = Cooperative::factory()
            ->active()
            ->create();

        $foreignCategory = Category::factory()
            ->forCooperative($otherCooperative)
            ->create();

        $response = $this->get(route(
            'backoffice.categories.edit',
            [
                'cooperative' => $this->cooperative->getKey(),
                'category' => $foreignCategory->getKey(),
            ],
        ));

        $response->assertNotFound();
    }

    public function test_category_from_another_cooperative_cannot_be_updated_or_deleted(): void
    {
        $otherCooperative = Cooperative::factory()->active()->create();
        $foreignCategory = Category::factory()
            ->forCooperative($otherCooperative)
            ->create(['name' => 'Catégorie privée']);

        $this->patch(route('backoffice.categories.update', [
            'cooperative' => $this->cooperative->getKey(),
            'category' => $foreignCategory->getKey(),
        ]), ['name' => 'Tentative de modification'])
            ->assertNotFound();

        $this->delete(route('backoffice.categories.destroy', [
            'cooperative' => $this->cooperative->getKey(),
            'category' => $foreignCategory->getKey(),
        ]))->assertNotFound();

        $this->assertDatabaseHas('categories', [
            'id' => $foreignCategory->getKey(),
            'cooperative_id' => $otherCooperative->getKey(),
            'name' => 'Catégorie privée',
            'deleted_at' => null,
        ]);
    }
}
