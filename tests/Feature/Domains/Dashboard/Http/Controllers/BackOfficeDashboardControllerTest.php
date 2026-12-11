<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Dashboard\Http\Controllers;

use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BackOfficeDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_root_cannot_view_the_regular_backoffice_dashboard(): void
    {
        $root = $this->userWithRole('super_admin_root');

        $this->actingAs($root)
            ->get(route('backoffice.dashboard'))
            ->assertForbidden();
    }

    public function test_super_admin_can_view_its_dedicated_backoffice_dashboard(): void
    {
        $user = $this->userWithRole('super_admin');
        $this->grantPermissions($user, [
            'cooperatives.view',
            'users.view',
            'inventory.stock.view',
            'inventory.security_reports.view',
        ]);

        $this->actingAs($user)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertViewIs('super-admin.dashboard')
            ->assertSee('super-admin-theme', false)
            ->assertSee('super-admin-sidebar', false)
            ->assertSee('executive-metrics', false)
            ->assertSee('executive-actions', false)
            ->assertSee(route('backoffice.cooperatives.index'))
            ->assertSee(__('dashboard.manage_storefront'))
            ->assertSee(__('dashboard.choose_cooperative_to_edit_storefront'))
            ->assertSee(route('backoffice.users.index'))
            ->assertSee(route('backoffice.orders.cooperative.index'))
            ->assertSee(route('backoffice.inventory.index'))
            ->assertSee(route('inventory.security-reports.index'))
            ->assertSee(route('notifications.index'))
            ->assertSee(route('backoffice.profile.edit'))
            ->assertSee('super-admin-account', false)
            ->assertSee('Mon profil')
            ->assertSee(route('authentication.logout'))
            ->assertSee(route('backoffice.profile.address.edit'))
            ->assertSee(route('security.password.edit'))
            ->assertDontSee('root.backoffice.dashboard');
    }

    public function test_super_admin_dashboard_hides_domains_without_view_permissions(): void
    {
        $user = $this->userWithRole('super_admin');

        $this->actingAs($user)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertSee('executive-actions', false)
            ->assertDontSee(route('backoffice.cooperatives.index'))
            ->assertDontSee(route('backoffice.users.index'))
            ->assertDontSee(route('backoffice.inventory.index'))
            ->assertDontSee(route('inventory.security-reports.index'));
    }

    public function test_shared_admin_navigation_uses_the_account_locale(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->forceFill(['locale' => 'en'])->save();

        $this->actingAs($superAdmin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertSee('Super administrator')
            ->assertSee('My profile')
            ->assertSee('Password')
            ->assertSee('Search the menu')
            ->assertDontSee('Mon profil');
    }

    public function test_super_admin_dashboard_content_uses_the_account_locale(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->forceFill(['locale' => 'en'])->save();

        $this->actingAs($superAdmin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertSee('EXECUTIVE DASHBOARD')
            ->assertSee('Cooperative overview')
            ->assertSee('Key indicators')
            ->assertSee('Quick operational access')
            ->assertSee('My assigned cooperatives')
            ->assertDontSee('TABLEAU DE BORD EXÉCUTIF');
    }

    public function test_super_admin_can_select_only_an_assigned_cooperative_as_session_context(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $assigned = Cooperative::factory()->active()->create(['name' => 'Coopérative choisie']);
        $unassigned = Cooperative::factory()->active()->create(['name' => 'Coopérative interdite']);
        $superAdmin->cooperatives()->attach($assigned->getKey());
        $this->grantPermissions($superAdmin, [
            'catalogs.view',
            'categories.view',
            'products.view',
        ]);

        $this->actingAs($superAdmin)
            ->from(route('backoffice.dashboard'))
            ->post(route('backoffice.cooperative-context.select'), ['cooperative_id' => $assigned->getKey()])
            ->assertRedirect(route('backoffice.dashboard'))
            ->assertSessionHas('backoffice.selected_cooperative_id', (string) $assigned->getKey());

        $this->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertSee('Coopérative choisie')
            ->assertSee(__('dashboard.active_cooperative_context'))
            ->assertSee('cooperative-context-id', false)
            ->assertSee('header-cooperative-context-id', false)
            ->assertSee(route('backoffice.catalogs.index', ['cooperative' => $assigned->getKey()]))
            ->assertSee(route('backoffice.categories.index', ['cooperative' => $assigned->getKey()]))
            ->assertSee(route('backoffice.products.index', ['cooperative' => $assigned->getKey()]))
            ->assertSee('cooperative-context-domain-card', false)
            ->assertDontSee('Coopérative interdite');

        $this->post(route('backoffice.cooperative-context.select'), ['cooperative_id' => $unassigned->getKey()])
            ->assertNotFound();
    }

    public function test_non_super_admin_cannot_select_a_cooperative_context(): void
    {
        $admin = $this->userWithRole('cooperative_admin');
        $cooperative = Cooperative::query()->findOrFail($admin->cooperative_id);

        $this->actingAs($admin)
            ->post(route('backoffice.cooperative-context.select'), ['cooperative_id' => $cooperative->getKey()])
            ->assertForbidden();
    }

    public function test_super_admin_dashboard_counts_its_two_assigned_cooperatives(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $first = Cooperative::factory()->active()->create(['name' => 'Coopérative affectée 1']);
        $second = Cooperative::factory()->active()->create(['name' => 'Coopérative affectée 2']);
        $unassigned = Cooperative::factory()->active()->create(['name' => 'Coopérative non affectée']);

        $superAdmin->cooperatives()->attach([
            $first->getKey(),
            $second->getKey(),
        ]);

        User::factory()->create(['cooperative_id' => $first->getKey()]);
        User::factory()->create(['cooperative_id' => $second->getKey()]);
        User::factory()->create(['cooperative_id' => $unassigned->getKey()]);

        $this->actingAs($superAdmin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertViewHas('cooperativeTotal', 2)
            ->assertViewHas('userTotal', 2)
            ->assertSee('Coopérative affectée 1')
            ->assertSee('Coopérative affectée 2')
            ->assertDontSee('Coopérative non affectée');
    }

    public function test_super_admin_can_view_and_edit_its_own_profile(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('backoffice.profile.edit'))
            ->assertOk()
            ->assertViewIs('identity.profile.edit')
            ->assertSee($superAdmin->email);
    }

    public function test_root_can_view_its_dedicated_dashboard(): void
    {
        $root = $this->userWithRole('super_admin_root');

        $this->actingAs($root)
            ->get(route('root.backoffice.dashboard'))
            ->assertOk()
            ->assertViewIs('super-admin-root.dashboard')
            ->assertSee('Vue globale de la plateforme MAHLINE')
            ->assertSee('Choisir un super administrateur à affecter')
            ->assertSee(route('root.backoffice.users.index', ['role' => 'super_admin']))
            ->assertSee(route('root.backoffice.cooperatives.index'))
            ->assertSee(__('root.manage_storefront'));
    }

    public function test_regular_user_can_view_its_personal_dashboard(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertViewIs('user.dashboard')
            ->assertSee('Votre espace personnel MAHLINE')
            ->assertSee($user->email);
    }

    public function test_super_admin_dashboard_uses_localized_cooperative_name_and_status(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->forceFill(['locale' => 'en'])->save();
        $cooperative = Cooperative::factory()->active()->create([
            'name' => 'Coopérative source',
            'translations' => ['en' => ['name' => 'Cooperative English']],
        ]);
        $superAdmin->cooperatives()->attach($cooperative->getKey());

        $this->actingAs($superAdmin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertSee('Cooperative English')
            ->assertSee('Active')
            ->assertDontSee('Coopérative source');
    }

    public function test_cooperative_admin_dashboard_uses_the_account_locale(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperative->forceFill(['translations' => ['en' => ['name' => 'Cooperative English']]])->save();
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();
        $admin = $this->userWithRole('cooperative_admin', [
            'cooperative_id' => $cooperative->getKey(),
            'locale' => 'en',
        ]);
        $this->grantPermissions($admin, [
            'cooperatives.view', 'cooperatives.update', 'catalogs.view',
            'products.view', 'categories.view', 'inventory.stock.view',
            'inventory.security_reports.view',
        ]);

        // Guard the fixture itself: locale and cooperative overrides must not be discarded.
        $this->assertSame('en', $admin->locale);
        $this->assertSame($cooperative->getKey(), $admin->cooperative_id);

        $this->actingAs($admin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertSee('Indicators for your scope')
            ->assertSee('View catalogs')
            ->assertSee('View products')
            ->assertSee('Cooperative English')
            ->assertSee('Cooperative user count, informational indicator')
            ->assertSee('You can view users in your cooperative.')
            ->assertSee('Active')
            ->assertDontSee('Vous pouvez consulter les utilisateurs de votre coopérative.')
            ->assertDontSee('Indicateurs de votre périmètre');
    }

    public function test_member_workspace_layout_uses_the_account_locale(): void
    {
        $user = $this->userWithRole('user');
        $user->forceFill(['locale' => 'en'])->save();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('My workspace')
            ->assertSee('Workspace')
            ->assertSee('Operations')
            ->assertSee('Cooperative member')
            ->assertSee('Operational workspace')
            ->assertSee('Account information')
            ->assertSee('Quick access')
            ->assertSee('user-quick-grid', false)
            ->assertSee('user-quick-link', false)
            ->assertSee('Orders and inventory for your cooperative')
            ->assertSee('Active')
            ->assertDontSee('Espace de travail')
            ->assertDontSee('Espace opérationnel');
    }

    public function test_cooperative_admin_dashboard_does_not_link_to_forbidden_user_directory(): void
    {
        $cooperativeAdmin = $this->userWithRole('cooperative_admin');
        Cooperative::query()->whereKey($cooperativeAdmin->cooperative_id)->update(['marketplace_published_at' => now()]);
        $this->grantPermissions($cooperativeAdmin, [
            'cooperatives.view', 'cooperatives.update', 'catalogs.view',
            'products.view', 'categories.view', 'inventory.stock.view',
            'inventory.security_reports.view',
        ]);

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertViewIs('cooperative-admin.dashboard')
            ->assertSee('cooperative-admin-theme', false)
            ->assertSee('cooperative-sidebar', false)
            ->assertSee('coop-welcome', false)
            ->assertSee('coop-stats', false)
            ->assertSee('coop-shortcut', false)
            ->assertSee('super-admin-account', false)
            ->assertSee('Ouvrir le menu du compte')
            ->assertSee($cooperativeAdmin->first_name ?? $cooperativeAdmin->display_name)
            ->assertSee('Administrateur coopératif')
            ->assertSee(route('backoffice.profile.edit'))
            ->assertSee(route('authentication.logout'))
            ->assertSee(route('backoffice.cooperatives.index'))
            ->assertSee(route('backoffice.cooperatives.show', $cooperativeAdmin->cooperative_id))
            ->assertSee(route('backoffice.cooperatives.edit', $cooperativeAdmin->cooperative_id))
            ->assertSee('Gérer la vitrine de la coopérative')
            ->assertSee(route('storefront.cooperatives.show', ['locale' => 'fr', 'cooperative' => $cooperativeAdmin->cooperative_id]))
            ->assertSee('Voir la vitrine')
            ->assertSee(route('backoffice.catalogs.index', ['cooperative' => $cooperativeAdmin->cooperative_id]))
            ->assertSee(route('backoffice.products.index', ['cooperative' => $cooperativeAdmin->cooperative_id]))
            ->assertSee(route('backoffice.categories.index', ['cooperative' => $cooperativeAdmin->cooperative_id]))
            ->assertSee('coop-stat-link', false)
            ->assertSee('coop-stat-card-static', false)
            ->assertSee(route('backoffice.inventory.index'))
            ->assertSee(route('inventory.security-reports.index'))
            ->assertSee(route('backoffice.orders.cooperative.index'))
            ->assertDontSee(route('backoffice.users.index'))
            ->assertDontSee('Consulter les utilisateurs');
    }

    public function test_cooperative_admin_dashboard_hides_shortcuts_without_the_matching_permissions(): void
    {
        $cooperativeAdmin = $this->userWithRole('cooperative_admin');
        $cooperative = Cooperative::query()->findOrFail($cooperativeAdmin->cooperative_id);
        $cooperative->forceFill(['marketplace_published_at' => now()])->save();

        // Remove the role's permissions to verify that the dashboard and sidebar
        // do not advertise destinations that the current account cannot open.
        $cooperativeAdmin->roles()->firstOrFail()->permissions()->detach();

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertDontSee(route('backoffice.cooperatives.index'))
            ->assertDontSee(route('backoffice.cooperatives.show', $cooperative))
            ->assertDontSee(route('backoffice.cooperatives.edit', $cooperative))
            ->assertDontSee(route('backoffice.catalogs.index', ['cooperative' => $cooperative->getKey()]))
            ->assertDontSee(route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]))
            ->assertDontSee(route('backoffice.categories.index', ['cooperative' => $cooperative->getKey()]))
            ->assertDontSee(route('backoffice.inventory.index'))
            ->assertDontSee(route('inventory.security-reports.index'))
            ->assertDontSee(route('backoffice.users.index'))
            ->assertSee('coop-stat-card-static', false)
            ->assertSee(route('backoffice.orders.cooperative.index'));
    }

    public function test_cooperative_admin_role_matrix_allows_viewing_users_without_user_creation_or_invitations(): void
    {
        $permissions = config('authorization.role_permissions.cooperative_admin');

        $this->assertContains('users.view', $permissions);
        $this->assertContains('users.update', $permissions);
        $this->assertNotContains('users.create', $permissions);
        $this->assertNotContains('users.invite', $permissions);
    }

    public function test_cooperative_admin_with_users_view_permission_gets_scoped_team_navigation(): void
    {
        $cooperativeAdmin = $this->userWithRole('cooperative_admin');
        $role = $cooperativeAdmin->roles()->firstOrFail();
        $permission = Permission::query()->create([
            'name' => 'View users',
            'slug' => 'users.view',
            'is_active' => true,
        ]);
        $role->permissions()->attach($permission->getKey());

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.dashboard'))
            ->assertOk()
            ->assertSee(route('backoffice.users.index'))
            ->assertSee(__('navigation.users'))
            ->assertSee('coop-stat-link', false)
            ->assertDontSee(route('backoffice.users.create'));
    }

    public function test_non_user_role_cannot_view_regular_user_dashboard(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('user.dashboard'))
            ->assertForbidden();
    }

    public function test_non_root_user_cannot_view_dedicated_root_dashboard(): void
    {
        $user = $this->userWithRole('super_admin');

        $this->actingAs($user)
            ->get(route('root.backoffice.dashboard'))
            ->assertForbidden();
    }

    public function test_cooperative_admin_cannot_access_root_or_user_workspaces(): void
    {
        $cooperativeAdmin = $this->userWithRole('cooperative_admin');

        $this->actingAs($cooperativeAdmin)
            ->get(route('root.backoffice.dashboard'))
            ->assertForbidden();

        $this->actingAs($cooperativeAdmin)
            ->get(route('user.dashboard'))
            ->assertForbidden();
    }

    public function test_regular_user_cannot_access_backoffice_workspace(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->get(route('backoffice.dashboard'))
            ->assertForbidden();
    }

    public function test_super_admin_cannot_access_root_workspace_even_with_root_permissions(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('root.backoffice.dashboard'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function test_member_dashboard_exposes_product_and_own_security_report_shortcuts_only_with_permissions(): void
    {
        $user = $this->userWithRole('user');
        $this->grantPermissions($user, [
            'products.view',
            'inventory.security_reports.view_own',
        ]);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee(route('backoffice.products.index', ['cooperative' => $user->cooperative_id]))
            ->assertSee('user-quick-link', false)
            ->assertSee(route('inventory.security-reports.index'));

        $userWithoutPermissions = $this->userWithRole('user');
        // Permissions are attached to shared RBAC roles, not individual users.
        // Remove the role grants after the positive assertion so this second
        // account genuinely exercises the no-permission navigation state.
        $userWithoutPermissions->roles()->firstOrFail()->permissions()->detach();

        $this->actingAs($userWithoutPermissions)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertDontSee(route('backoffice.products.index', ['cooperative' => $userWithoutPermissions->cooperative_id]))
            ->assertDontSee(route('inventory.security-reports.index'));
    }

    /** @param list<string> $slugs */
    private function grantPermissions(User $user, array $slugs): void
    {
        $role = $user->roles()->firstOrFail();

        foreach ($slugs as $slug) {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => str($slug)->replace('.', ' ')->title()->toString(), 'is_active' => true],
            );
            $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        }
    }

    private function userWithRole(string $slug, array $overrides = []): User
    {
        $attributes = $overrides;

        if (
            in_array($slug, ['cooperative_admin', 'user'], true)
            && ! array_key_exists('cooperative_id', $attributes)
        ) {
            $cooperative = Cooperative::factory()->active()->create();
            $attributes['cooperative_id'] = $cooperative->getKey();
        }

        $user = User::factory()->create($attributes);

        // A role is shared by many users. Reuse the canonical role instead
        // of inserting the same unique slug for every test user.
        $role = Role::withTrashed()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => str($slug)->replace('_', ' ')->title()->toString(),
                'is_active' => true,
            ],
        );

        if ($role->trashed()) {
            $role->restore();
        }

        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        return $user;
    }

    public function test_localized_staff_login_page_is_available(): void
    {
        $this->get('/fr/authentication/login')
            ->assertOk()
            ->assertViewIs('auth.login');
    }

    public function test_guest_cannot_view_dedicated_root_dashboard(): void
    {
        $this->get(route('root.backoffice.dashboard'))
            ->assertRedirect(route('authentication.login'));
    }

    public function test_root_navigation_uses_the_root_account_locale(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $root->forceFill(['locale' => 'en'])->save();
        $cooperative = Cooperative::factory()->active()->create();
        $this->userWithRole('cooperative_admin', ['cooperative_id' => $cooperative->getKey()]);

        $this->actingAs($root)
            ->get(route('root.backoffice.dashboard'))
            ->assertOk()
            ->assertSee('Control center')
            ->assertSee('Platform management')
            ->assertSee('Cooperative directory')
            ->assertSee('User accounts')
            ->assertSee('Access security')
            ->assertSee('Notifications center')
            ->assertSee('GLOBAL OVERVIEW')
            ->assertSee('Active cooperatives')
            ->assertSee('Quick access')
            ->assertSee('root-shortcuts-grid', false)
            ->assertSee('Recent activity')
            ->assertSee('Cooperative administrator')
            ->assertSee('Active')
            ->assertDontSee('Administrateur coopératif')
            ->assertDontSee('Gestion de la plateforme')
            ->assertDontSee('PILOTAGE GLOBAL');
    }

    public function test_root_dashboard_returns_global_statistics(): void
    {
        $root = $this->userWithRole('super_admin_root');

        Cooperative::factory()->active()->create();

        User::factory()->create([
            'status' => UserStatus::Pending,
        ]);

        $this->actingAs($root)
            ->get(route('root.backoffice.dashboard'))
            ->assertOk()
            ->assertViewHas('cooperativeTotal', 1)
            ->assertViewHas(
                'cooperativeStatuses',
                fn ($statuses): bool => $statuses[CooperativeStatus::ACTIVE->value] === 1,
            )
            ->assertViewHas('userTotal', 2)
            ->assertViewHas(
                'userStatuses',
                fn ($statuses): bool => $statuses[UserStatus::Pending->value] === 1,
            )
            ->assertViewHas(
                'usersByRole',
                fn ($roles): bool => $roles['super_admin_root'] === 1,
            );
    }

    public function test_root_dashboard_displays_only_root_navigation(): void
    {
        $root = $this->userWithRole('super_admin_root');

        $this->actingAs($root)
            ->get(route('root.backoffice.dashboard'))
            ->assertOk()
            ->assertSee('Navigation Root', false)
            ->assertDontSee('Navigation principale', false)
            ->assertSee('Tableau de bord')
            ->assertSee('Catégories globales')
            ->assertSee('Coopératives')
            ->assertSee('Utilisateurs')
            ->assertSee('Inventaire')
            ->assertSee('Notifications')
            ->assertSee('Sécurité des accès')
            ->assertSee('Affectations des super administrateurs')
            ->assertSee('Gérer les super administrateurs et leurs affectations')
            ->assertSee(route('root.backoffice.users.index', ['role' => 'super_admin']))
            ->assertSee(route('root.backoffice.dashboard.orders').'#order-lifecycle')
            ->assertDontSee('#pending-cooperative-orders')
            ->assertDontSee('Coopérative :');
    }
}
