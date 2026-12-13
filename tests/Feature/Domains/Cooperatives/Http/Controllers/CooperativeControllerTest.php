<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Cooperatives\Http\Controllers;

use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class CooperativeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulate the same-origin Fetch Metadata header sent by browsers.
        $this->withHeader('Sec-Fetch-Site', 'same-origin');

        // Les tests du contrôleur coopérative isolent les règles métier et d'autorisation.
        // Le middleware de session MAHLINE est couvert par ses tests d'intégration dédiés.
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        // Simulate the same-origin Fetch Metadata header sent by browsers.
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
    }

    public function test_root_can_open_cooperative_publication_workspace(): void
    {
        $root = $this->actor('super_admin_root', ['cooperatives.view']);
        $cooperative = Cooperative::factory()->active()->create();

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperative-publications.index'))
            ->assertOk()
            ->assertViewIs('super-admin-root.cooperative-publications.index')
            ->assertSee($cooperative->name)
            ->assertSee('Autoriser la publication');
    }

    public function test_only_root_can_publish_an_active_cooperative_and_action_is_audited(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->actor('super_admin_root', ['cooperatives.view']);

        $this->actingAs($root)
            ->patch(route('root.backoffice.cooperative-publications.publish', $cooperative))
            ->assertRedirect(route('root.backoffice.cooperative-publications.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cooperatives', [
            'id' => $cooperative->getKey(),
            'marketplace_published_by' => $root->getKey(),
        ]);
        $this->assertNotNull($cooperative->fresh()->marketplace_published_at);
        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'cooperatives.marketplace_published',
            'subject_id' => $cooperative->getKey(),
            'actor_id' => $root->getKey(),
        ]);
    }

    public function test_super_admin_cannot_publish_a_cooperative_or_open_root_publication_workspace(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $superAdmin = $this->actor('super_admin', ['cooperatives.view']);

        $this->actingAs($superAdmin)
            ->get(route('root.backoffice.cooperative-publications.index'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->patch(route('root.backoffice.cooperative-publications.publish', $cooperative))
            ->assertForbidden();

        $this->assertNull($cooperative->fresh()->marketplace_published_at);
    }

    public function test_root_cannot_publish_a_cooperative_that_is_not_active(): void
    {
        $cooperative = Cooperative::factory()->inactive()->create();
        $root = $this->actor('super_admin_root', ['cooperatives.view']);

        $this->actingAs($root)
            ->from(route('root.backoffice.cooperative-publications.index'))
            ->patch(route('root.backoffice.cooperative-publications.publish', $cooperative))
            ->assertRedirect(route('root.backoffice.cooperative-publications.index'))
            ->assertSessionHas('error');

        $this->assertNull($cooperative->fresh()->marketplace_published_at);
    }

    public function test_unpublishing_is_audited_and_status_deactivation_revokes_approval(): void
    {
        $root = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.update']);
        $cooperative = Cooperative::factory()->active()->create();
        $cooperative->forceFill([
            'marketplace_published_at' => now(),
            'marketplace_published_by' => $root->getKey(),
        ])->save();

        $this->actingAs($root)
            ->patch(route('root.backoffice.cooperative-publications.unpublish', $cooperative))
            ->assertRedirect(route('root.backoffice.cooperative-publications.index'));

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'cooperatives.marketplace_unpublished',
            'subject_id' => $cooperative->getKey(),
            'actor_id' => $root->getKey(),
        ]);
        $this->assertNull($cooperative->fresh()->marketplace_published_at);

        $cooperative->forceFill([
            'marketplace_published_at' => now(),
            'marketplace_published_by' => $root->getKey(),
        ])->save();

        $this->actingAs($root)
            ->patch(route('root.backoffice.cooperatives.deactivate', $cooperative))
            ->assertRedirect(route('root.backoffice.cooperatives.show', $cooperative));

        $this->assertNull($cooperative->fresh()->marketplace_published_at);
        $this->assertNull($cooperative->fresh()->marketplace_published_by);
    }

    public function test_super_admin_index_lists_only_assigned_cooperatives(): void
    {
        $assigned = Cooperative::factory()->active()->create();
        $assigned->forceFill(['marketplace_published_at' => now()])->save();
        $unassigned = Cooperative::factory()->create();
        $actor = $this->actor('super_admin', [
            'cooperatives.view',
            'cooperatives.create',
            'cooperatives.update',
        ]);
        $actor->cooperatives()->attach($assigned->getKey());

        $response = $this->actingAs($actor)->get(route('backoffice.cooperatives.index'));

        $response->assertOk()
            ->assertViewIs('backoffice.cooperatives.index')
            ->assertSee($assigned->name)
            ->assertSee(route('backoffice.cooperatives.edit', $assigned))
            ->assertSee('Modifier la vitrine')
            ->assertSee(route('storefront.cooperatives.show', ['locale' => 'fr', 'cooperative' => $assigned]))
            ->assertSee('Voir la vitrine')
            ->assertDontSee($unassigned->name);
    }

    public function test_super_admin_cooperative_index_uses_localized_names_and_statuses(): void
    {
        $cooperative = Cooperative::factory()->active()->create([
            'name' => 'Coopérative source',
            'translations' => ['en' => ['name' => 'Cooperative English']],
        ]);
        $actor = $this->actor('super_admin', ['cooperatives.view']);
        $actor->forceFill(['locale' => 'en'])->save();
        $actor->cooperatives()->attach($cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.cooperatives.index'))
            ->assertOk()
            ->assertSee('Cooperative English')
            ->assertSee('Active')
            ->assertDontSee('Coopérative source');
    }

    public function test_super_admin_cooperative_detail_localizes_labels_without_changing_status_css_slug(): void
    {
        $cooperative = Cooperative::factory()->active()->create([
            'name' => 'Coopérative source',
            'translations' => ['en' => ['name' => 'Cooperative English']],
        ]);
        $actor = $this->actor('super_admin', ['cooperatives.view']);
        $actor->forceFill(['locale' => 'en'])->save();
        $actor->cooperatives()->attach($cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.cooperatives.show', $cooperative))
            ->assertOk()
            ->assertSee('<h1>Cooperative English</h1>', false)
            ->assertSee('Active')
            ->assertSee('Email address')
            ->assertSee('Commercial register (RC)')
            ->assertSee('Common company identifier (ICE)')
            ->assertSee('cooperative-status-active')
            ->assertDontSee('cooperative-status-Active')
            ->assertDontSee('Coopérative source');
    }

    public function test_super_admin_can_create_and_is_automatically_assigned(): void
    {
        $actor = $this->actor('super_admin', ['cooperatives.view', 'cooperatives.create']);

        $response = $this->actingAs($actor)->post(route('backoffice.cooperatives.store'), [
            ...$this->validCooperativeAttributes('Coopérative HTTP'),
            ...$this->validAddressServiceAttributes(),
        ]);

        $response->assertSessionHasNoErrors();
        $cooperative = Cooperative::query()->where('name', 'Coopérative HTTP')->firstOrFail();

        $response->assertRedirect(route('backoffice.cooperatives.show', $cooperative));
        $this->assertDatabaseHas('super_admin_cooperative', [
            'super_admin_id' => $actor->getKey(),
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $this->assertDatabaseHas('addresses', [
            'cooperative_id' => $cooperative->getKey(),
            'user_id' => null,
            'number' => '10',
            'street' => 'Avenue Hassan II',
            'city' => 'Casablanca',
            'region' => 'Casablanca-Settat',
        ]);
    }

    public function test_root_can_create_without_pivot_assignment(): void
    {
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.create']);

        $response = $this->actingAs($actor)->post(route('root.backoffice.cooperatives.store'), [
            ...$this->validCooperativeAttributes('Coopérative Root'),
            ...$this->validAddressAttributes(),
        ]);

        $response->assertSessionHasNoErrors();
        $cooperative = Cooperative::query()->where('name', 'Coopérative Root')->firstOrFail();

        $response->assertRedirect(route('root.backoffice.cooperatives.show', $cooperative));
        $this->assertDatabaseMissing('super_admin_cooperative', [
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $this->assertDatabaseHas('addresses', [
            'cooperative_id' => $cooperative->getKey(),
            'user_id' => null,
            'number' => '10',
            'street' => 'Avenue Hassan II',
            'city' => 'Casablanca',
            'region' => 'Casablanca-Settat',
        ]);
    }

    public function test_root_can_change_cooperative_status_from_edit_form(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->actor('super_admin_root', [
            'cooperatives.view',
            'cooperatives.update',
        ]);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.edit', $cooperative))
            ->assertOk()
            ->assertSee('Statut de la coopérative')
            ->assertSee('pending')
            ->assertSee('active')
            ->assertSee('inactive')
            ->assertSee('suspended')
            ->assertSee('archived');

        $this->actingAs($root)
            ->put(route('root.backoffice.cooperatives.update', $cooperative), [
                'status' => CooperativeStatus::SUSPENDED->value,
            ])
            ->assertRedirect(route('root.backoffice.cooperatives.show', $cooperative))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cooperatives', [
            'id' => $cooperative->getKey(),
            'status' => CooperativeStatus::SUSPENDED->value,
        ]);
    }

    public function test_super_admin_cannot_open_unassigned_cooperative_even_by_direct_url(): void
    {
        $cooperative = Cooperative::factory()->create();
        $actor = $this->actor('super_admin', ['cooperatives.view']);

        $this->actingAs($actor)
            ->get(route('backoffice.cooperatives.show', $cooperative))
            ->assertForbidden();
    }

    public function test_user_cannot_create_cooperative(): void
    {
        $actor = $this->actor('user', ['cooperatives.view', 'cooperatives.create']);

        $this->actingAs($actor)
            ->post(route('backoffice.cooperatives.store'), ['name' => 'Non autorisée'])
            ->assertForbidden();

        $this->assertDatabaseMissing('cooperatives', ['name' => 'Non autorisée']);
    }

    public function test_cooperative_admin_can_update_contact_fields_but_not_name(): void
    {
        $cooperative = Cooperative::factory()->active()->create(['name' => 'Nom protégé']);
        $actor = $this->actor('cooperative_admin', [
            'cooperatives.view',
            'cooperatives.update',
        ], ['cooperative_id' => $cooperative->getKey()]);

        $this->actingAs($actor)
            ->put(route('backoffice.cooperatives.update', $cooperative), [
                'phone' => '+212611111111',
                'email' => 'updated@example.test',
            ])
            ->assertRedirect(route('backoffice.cooperatives.show', $cooperative));

        $this->assertDatabaseHas('cooperatives', [
            'id' => $cooperative->getKey(),
            'name' => 'Nom protégé',
            'phone' => '+212611111111',
            'email' => 'updated@example.test',
        ]);

        $this->actingAs($actor)
            ->put(route('backoffice.cooperatives.update', $cooperative), [
                'name' => 'Nom interdit',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('cooperatives', [
            'id' => $cooperative->getKey(),
            'name' => 'Nom interdit',
        ]);
    }

    public function test_assigned_super_admin_can_change_status_and_it_is_audited(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->actor('super_admin', [
            'cooperatives.view',
            'cooperatives.update',
        ]);
        $actor->cooperatives()->attach($cooperative->getKey());

        $this->actingAs($actor)
            ->patch(route('backoffice.cooperatives.suspend', $cooperative))
            ->assertRedirect(route('backoffice.cooperatives.show', $cooperative));

        $this->assertDatabaseHas('cooperatives', [
            'id' => $cooperative->getKey(),
            'status' => CooperativeStatus::SUSPENDED->value,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'cooperatives.suspended',
            'subject_id' => $cooperative->getKey(),
            'actor_id' => $actor->getKey(),
        ]);
    }

    public function test_unassigned_super_admin_cannot_delete_cooperative(): void
    {
        $cooperative = Cooperative::factory()->create();
        $actor = $this->actor('super_admin', ['cooperatives.view', 'cooperatives.delete']);

        $this->actingAs($actor)
            ->delete(route('backoffice.cooperatives.destroy', $cooperative))
            ->assertForbidden();

        $this->assertDatabaseHas('cooperatives', [
            'id' => $cooperative->getKey(),
            'deleted_at' => null,
        ]);
    }

    public function test_cooperative_specific_abilities_cannot_use_generic_permissions(): void
    {
        $cooperative = Cooperative::factory()->create();
        $actor = $this->actor('cooperative_admin', [
            'activate',
            'deactivate',
            'suspend',
            'archive',
            'restore',
        ], ['cooperative_id' => $cooperative->getKey()]);

        foreach (['activate', 'deactivate', 'suspend', 'archive', 'restore'] as $ability) {
            $this->assertFalse(
                Gate::forUser($actor)->allows($ability, $cooperative),
                sprintf('The generic "%s" permission must not bypass CooperativePolicy.', $ability),
            );
        }
    }

    public function test_root_cooperative_index_exposes_catalogs_per_cooperative_only_with_catalog_view_permission(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->actor('super_admin_root', ['cooperatives.view', 'catalogs.view']);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.index'))
            ->assertOk()
            ->assertSee(__('catalogue.coop_catalogs'))
            ->assertSee(route('root.backoffice.cooperatives.catalogs.index', $cooperative));

        $rootWithoutCatalogPermission = $this->actor('super_admin_root', ['cooperatives.view']);

        $this->actingAs($rootWithoutCatalogPermission)
            ->get(route('root.backoffice.cooperatives.index'))
            ->assertOk()
            ->assertDontSee(route('root.backoffice.cooperatives.catalogs.index', $cooperative));
    }

    public function test_root_cooperative_show_hides_catalog_category_and_product_links_without_view_permissions(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->actor('super_admin_root', ['cooperatives.view']);

        $this->actingAs($root)
            ->get(route('root.backoffice.cooperatives.show', $cooperative))
            ->assertOk()
            ->assertDontSee(route('root.backoffice.cooperatives.categories.index', $cooperative))
            ->assertDontSee(route('root.backoffice.cooperatives.catalogs.index', $cooperative))
            ->assertDontSee(route('root.backoffice.cooperatives.products.index', $cooperative));
    }

    public function test_root_can_access_its_independent_cooperative_index_and_create_views(): void
    {
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.create', 'cooperatives.update']);
        $cooperative = Cooperative::factory()->active()->create();
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        $this->actingAs($actor)
            ->get(route('root.backoffice.cooperatives.index'))
            ->assertOk()
            ->assertViewIs('super-admin-root.cooperatives.index')
            ->assertSee(route('root.backoffice.cooperatives.edit', $cooperative))
            ->assertSee('Modifier la vitrine')
            ->assertSee(route('storefront.cooperatives.show', ['locale' => 'fr', 'cooperative' => $cooperative]))
            ->assertSee('Voir la vitrine');

        $this->morocco();

        $this->actingAs($actor)
            ->get(route('root.backoffice.cooperatives.create'))
            ->assertOk()
            ->assertViewIs('super-admin-root.cooperatives.create');
    }

    public function test_root_dashboard_and_navigation_use_only_root_cooperative_routes(): void
    {
        $actor = $this->actor('super_admin_root', ['cooperatives.view']);

        $dashboard = $this->actingAs($actor)
            ->get(route('root.backoffice.dashboard'));

        $dashboard->assertOk()
            ->assertViewIs('super-admin-root.dashboard')
            ->assertSee(route('root.backoffice.cooperatives.index'))
            ->assertSee(route('root.backoffice.cooperative-publications.index'))
            ->assertDontSee(route('backoffice.cooperatives.index'));

        $index = $this->actingAs($actor)
            ->get(route('root.backoffice.cooperatives.index'));

        $index->assertOk()
            ->assertSee(route('root.backoffice.cooperatives.index'))
            ->assertDontSee(route('backoffice.cooperatives.index'));
    }

    public function test_super_admin_cannot_access_root_cooperative_management_routes(): void
    {
        $actor = $this->actor('super_admin', ['cooperatives.view']);

        $this->actingAs($actor)
            ->get(route('root.backoffice.cooperatives.index'))
            ->assertForbidden();
    }

    public function test_root_cooperative_management_routes_are_registered_separately(): void
    {
        $this->assertTrue(Route::has('root.backoffice.cooperatives.index'));
        $this->assertTrue(Route::has('root.backoffice.cooperatives.store'));
        $this->assertTrue(Route::has('root.backoffice.cooperatives.destroy'));
        $this->assertTrue(Route::has('root.backoffice.cooperative-publications.index'));
        $this->assertTrue(Route::has('root.backoffice.cooperative-publications.publish'));
        $this->assertTrue(Route::has('root.backoffice.cooperative-publications.unpublish'));
    }

    public function test_index_requires_view_permission(): void
    {
        $actor = $this->actor('super_admin', ['cooperatives.create']);

        $this->actingAs($actor)
            ->get(route('backoffice.cooperatives.index'))
            ->assertForbidden();
    }

    public function test_root_can_update_all_five_cooperative_address_fields(): void
    {
        $cooperative = Cooperative::factory()->create();
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.update']);

        $this->actingAs($actor)
            ->put(route('root.backoffice.cooperatives.update', $cooperative), [
                'number' => '12',
                'street' => 'Avenue Hassan II',
                'city' => 'Rabat',
                'postal_code' => '10000',
                'region' => 'Rabat-Salé-Kénitra',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('root.backoffice.cooperatives.show', $cooperative));

        $this->assertDatabaseHas('addresses', [
            'cooperative_id' => $cooperative->getKey(),
            'number' => '12',
            'street' => 'Avenue Hassan II',
            'city' => 'Rabat',
            'postal_code' => '10000',
            'region' => 'Rabat-Salé-Kénitra',
        ]);
    }

    public function test_super_admin_create_form_uses_new_address_fields_without_address_picker(): void
    {
        $actor = $this->actor('super_admin', ['cooperatives.view', 'cooperatives.create']);

        $this->actingAs($actor)
            ->get(route('backoffice.cooperatives.create'))
            ->assertOk()
            ->assertSee('name="street"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="region"', false)
            ->assertSee('Pays : Maroc')
            ->assertDontSee('name="address_id"', false)
            ->assertDontSee('Sélectionner une adresse');
    }

    public function test_root_create_form_lists_all_moroccan_regions_and_morocco(): void
    {
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.create']);

        $this->morocco();

        $this->actingAs($actor)
            ->get(route('root.backoffice.cooperatives.create'))
            ->assertOk()
            ->assertSee('Maroc')
            ->assertSee('Tanger-Tétouan-Al Hoceïma')
            ->assertSee('L&#039;Oriental', false)
            ->assertSee('Fès-Meknès')
            ->assertSee('Rabat-Salé-Kénitra')
            ->assertSee('Béni Mellal-Khénifra')
            ->assertSee('Casablanca-Settat')
            ->assertSee('Marrakech-Safi')
            ->assertSee('Drâa-Tafilalet')
            ->assertSee('Souss-Massa')
            ->assertSee('Guelmim-Oued Noun')
            ->assertSee('Laâyoune-Sakia El Hamra')
            ->assertSee('Dakhla-Oued Ed-Dahab')
            ->assertSee('name="street"', false)
            ->assertSee('name="city"', false)
            ->assertDontSee('name="address_id"', false)
            ->assertDontSee('name="country_id"', false);
    }

    public function test_root_edit_form_displays_the_cooperative_primary_address(): void
    {
        $cooperative = Cooperative::factory()->create();
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.update']);

        $this->actingAs($actor)
            ->get(route('root.backoffice.cooperatives.edit', $cooperative))
            ->assertOk()
            ->assertViewIs('super-admin-root.cooperatives.edit')
            ->assertSee('name="street"', false)
            ->assertSee('value="'.$cooperative->address->street.'"', false)
            ->assertSee('Casablanca-Settat');
    }

    public function test_root_update_rejects_a_region_outside_the_moroccan_list(): void
    {
        $cooperative = Cooperative::factory()->create();
        $address = $cooperative->address;
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.update']);

        $this->actingAs($actor)
            ->put(route('root.backoffice.cooperatives.update', $cooperative), [
                'street' => '10 Avenue Hassan II',
                'city' => 'Rabat',
                'region' => 'Région inconnue',
            ])
            ->assertSessionHasErrors(['region']);

        $this->assertDatabaseHas('addresses', [
            'id' => $address->getKey(),
            'region' => $address->region,
        ]);
    }

    public function test_root_cannot_select_a_country_other_than_morocco(): void
    {
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.create']);
        $foreignCountry = Country::factory()->create([
            'code' => 'ES',
            'iso3' => 'ESP',
            'name' => 'Espagne',
        ]);

        $this->actingAs($actor)
            ->post(route('root.backoffice.cooperatives.store'), [
                ...$this->validCooperativeAttributes('Pays interdit'),
                ...$this->validAddressAttributes(),
                'country_id' => $foreignCountry->getKey(),
            ])
            ->assertSessionHasErrors(['country_id']);

        $this->assertDatabaseMissing('cooperatives', ['name' => 'Pays interdit']);
    }

    public function test_root_cannot_create_cooperative_without_all_five_address_fields(): void
    {
        $actor = $this->actor('super_admin_root', ['cooperatives.view', 'cooperatives.create']);

        $this->actingAs($actor)
            ->post(route('root.backoffice.cooperatives.store'), [
                ...$this->validCooperativeAttributes('Adresse incomplète'),
                'city' => 'Casablanca',
                'postal_code' => '20000',
                'region' => 'Casablanca-Settat',
            ])
            ->assertSessionHasErrors(['street']);

        $this->assertDatabaseMissing('cooperatives', ['name' => 'Adresse incomplète']);
    }

    private function morocco(): Country
    {
        return Country::query()->firstOrCreate(
            ['code' => 'MA'],
            [
                'iso3' => 'MAR',
                'name' => 'Maroc',
                'native_name' => 'المغرب',
                'phone_code' => '+212',
                'currency' => 'MAD',
                'locale' => 'fr',
                'is_active' => true,
            ],
        );
    }

    /** @return array<string, mixed> */
    private function validCooperativeAttributes(string $name): array
    {
        return [
            'name' => $name,
            'rib' => '123456789012345678901234',
            'tax_id' => 'TAX-HTTP',
            'phone' => '+212600000001',
            'email' => strtolower(str_replace(' ', '-', $name)).'@example.test',
            'rc' => 'RC-HTTP',
            'ice' => '001234567890123',
        ];
    }

    /** @return array<string, mixed> */
    private function validAddressServiceAttributes(): array
    {
        $this->morocco();

        return [
            'number' => '10',
            'street' => 'Avenue Hassan II',
            'city' => 'Casablanca',
            'postal_code' => '20000',
            'region' => 'Casablanca-Settat',
        ];
    }

    /** @return array<string, mixed> */
    private function validAddressAttributes(): array
    {
        $country = Country::query()->firstOrCreate(
            ['code' => 'MA'],
            [
                'iso3' => 'MAR',
                'name' => 'Maroc',
                'native_name' => 'المغرب',
                'phone_code' => '+212',
                'currency' => 'MAD',
                'locale' => 'fr',
                'is_active' => true,
            ],
        );

        return [
            'number' => '10',
            'street' => 'Avenue Hassan II',
            'city' => 'Casablanca',
            'postal_code' => '20000',
            'region' => 'Casablanca-Settat',
        ];
    }

    /** @param list<string> $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function actor(string $roleSlug, array $permissions, array $attributes = []): User
    {
        $actor = User::factory()->create($attributes);
        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => str($roleSlug)->replace('_', ' ')->title()->toString(), 'is_active' => true],
        );

        $permissionIds = [];

        foreach ($permissions as $slug) {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => str($slug)->replace('.', ' ')->title()->toString(), 'is_active' => true],
            );
            $permissionIds[] = $permission->getKey();
        }

        // Les permissions sont portées par le rôle, pas par l'utilisateur.
        // Remplacer l'ensemble évite qu'un acteur créé plus tôt dans le test
        // transmette ses permissions au suivant via le même rôle partagé.
        $role->permissions()->sync($permissionIds);

        $actor->roles()->syncWithoutDetaching([$role->getKey()]);

        return $actor;
    }
}
