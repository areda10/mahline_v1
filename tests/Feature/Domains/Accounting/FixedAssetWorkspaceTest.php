<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class FixedAssetWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_cooperative_admin_can_open_only_its_own_fixed_asset_workspace(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Registre des immobilisations');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $otherCooperative->getKey()))
            ->assertForbidden();
    }

    public function test_super_admin_can_open_only_an_assigned_cooperative_fixed_asset_workspace(): void
    {
        $assigned = Cooperative::factory()->active()->create();
        $unassigned = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('super_admin');

        $actor->cooperatives()->attach($assigned->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $assigned->getKey()))
            ->assertOk();

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $unassigned->getKey()))
            ->assertForbidden();
    }

    public function test_workspace_rejects_invalid_historical_cutoff_date(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', [
                'cooperativeId' => $cooperative->getKey(),
                'as_of_date' => '2026-02-31',
            ]))
            ->assertSessionHasErrors('as_of_date');
    }

    public function test_cooperative_admin_can_open_fixed_asset_reconciliation_for_its_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.reconciliation', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Contrôle des immobilisations')
            ->assertSee('Rapprochement registres / grand livre');
    }

    public function test_acquisition_creation_is_available_to_cooperative_admin_but_approval_is_segregated(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($cooperative->getKey());

        self::assertTrue($cooperativeAdmin->hasPermission('accounting.fixed_assets.create'));
        self::assertFalse($cooperativeAdmin->hasPermission('accounting.fixed_assets.approve'));
        self::assertTrue($superAdmin->hasPermission('accounting.fixed_assets.create'));
        self::assertTrue($superAdmin->hasPermission('accounting.fixed_assets.approve'));

        $this->actingAs($cooperativeAdmin)
            ->get(route('backoffice.accounting.fixed-assets.acquisitions.create', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Nouvelle acquisition');

        $this->actingAs($cooperativeAdmin)
            ->post(route('backoffice.accounting.fixed-assets.acquisitions.approve', [
                'cooperativeId' => $cooperative->getKey(),
                'acquisitionId' => (string) \\Illuminate\\Support\\Str::ulid(),
            ]), ['approval_evidence' => 'PV de validation'])
            ->assertForbidden();
    }

    public function test_root_can_open_global_fixed_asset_workspace_for_a_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('super_admin_root');

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()))
            ->assertOk();
    }

    private function userWithRole(string $roleSlug, ?string $cooperativeId = null): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $cooperativeId,
        ]);
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
