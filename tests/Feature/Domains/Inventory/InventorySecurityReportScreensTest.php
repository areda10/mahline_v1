<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventorySecurityReportManager;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InventorySecurityReportScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
    }

    public function test_root_can_open_inventory_security_report_list_screen(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->userWithRole('super_admin_root');

        $this->mock(InventorySecurityReportManager::class)
            ->shouldReceive('visibleReports')
            ->once()
            ->with((string) $root->getKey())
            ->andReturn(new Collection);

        $this->actingAs($root)
            ->get(route('inventory.security-reports.index'))
            ->assertOk()
            ->assertViewIs('inventory.security-reports.index')
            ->assertSee(__('operations.security_reports'))
            ->assertSee($cooperative->name);
    }

    public function test_root_can_open_scoped_inventory_security_report_creation_screen(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->userWithRole('super_admin_root');

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/i', (string) $cooperative->getKey());

        $this->actingAs($root)
            ->get(route('inventory.security-reports.create', ['cooperativeId' => $cooperative->getKey()]))
            ->assertOk()
            ->assertViewIs('inventory.security-reports.create')
            ->assertSee($cooperative->name);
    }

    public function test_user_cannot_open_security_report_creation_for_another_cooperative(): void
    {
        $ownCooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $user = $this->userWithRole('user', [
            'cooperative_id' => (string) $ownCooperative->getKey(),
        ]);

        $this->actingAs($user)
            ->get(route('inventory.security-reports.create', ['cooperativeId' => $otherCooperative->getKey()]))
            ->assertForbidden();
    }

    public function test_security_report_creation_flash_message_uses_the_active_locale(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $root = $this->userWithRole('super_admin_root', ['locale' => 'en']);
        $reportId = (string) Str::ulid();

        $this->mock(InventorySecurityReportManager::class)
            ->shouldReceive('reportRisk')
            ->once()
            ->andReturn($reportId);

        $this->actingAs($root)
            ->post(route('inventory.security-reports.store', ['cooperativeId' => $cooperative->getKey()]), [
                'category' => 'Damaged stock',
                'description' => 'A damaged stock batch was identified.',
                'urgency' => 'normal',
            ])
            ->assertRedirect(route('inventory.security-reports.show', ['reportId' => $reportId]))
            ->assertSessionHas('success', __('operations.security_report_saved', [], 'en'));
    }

    private function userWithRole(string $roleSlug, array $attributes = []): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(array_merge([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ], $attributes));
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
