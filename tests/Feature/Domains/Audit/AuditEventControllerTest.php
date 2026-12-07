<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Audit;

use App\Domains\Audit\Services\AuditService;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Shared\DTOs\AuditEntryDTO;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AuditEventControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_with_audit_permission_and_token_ability_can_list_audit_events(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $token = $root->createToken('audit-read', ['audit.view']);

        app(AuditService::class)->record(new AuditEntryDTO(
            eventKey: 'AUDIT_CONTROLLER_TEST',
            action: 'READ_TEST',
        ));

        $this->withToken($token->plainTextToken)->getJson('/api/audit/events')
            ->assertOk()
            ->assertJsonPath('data.0.event_key', 'AUDIT_CONTROLLER_TEST');
    }

    public function test_cooperative_admin_is_denied_even_with_audit_token_ability_and_permission(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $admin = $this->userWithRole('cooperative_admin', $cooperative->getKey());
        $token = $admin->createToken('audit-read', ['audit.view']);

        $this->withToken($token->plainTextToken)
            ->getJson('/api/audit/events')
            ->assertForbidden();
    }

    private function userWithRole(string $slug, ?string $cooperativeId = null): User
    {
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $cooperativeId,
            'must_change_password' => false,
        ]);

        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'is_active' => true],
        );
        $role->forceFill(['is_active' => true])->save();

        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'audit.view'],
            ['name' => 'Audit view', 'is_active' => true],
        );
        $permission->forceFill(['is_active' => true])->save();

        $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        return $user;
    }
}
