<?php

declare(strict_types=1);

namespace Tests\\Feature\\Domains\\Accounting;

use App\\Domains\\Accounting\\Services\\AccountingPeriodService;
use App\\Domains\\Cooperatives\\Models\\Cooperative;
use App\\Domains\\Identity\\Authentication\\Http\\Middleware\\EnsureActiveAuthenticationSession;
use App\\Domains\\Identity\\Authorization\\Models\\Role;
use App\\Domains\\Identity\\Enums\\UserStatus;
use App\\Domains\\Identity\\Users\\Models\\User;
use Database\\Seeders\\PermissionSeeder;
use Database\\Seeders\\RolePermissionSeeder;
use Database\\Seeders\\RoleSeeder;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

final class AccountingPeriodClosureWorkspaceTest extends TestCase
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

    public function test_only_assigned_super_admin_can_request_and_another_super_admin_must_approve(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );
        $requester = $this->userWithRole('super_admin', (string) $cooperative->getKey());
        $approver = $this->userWithRole('super_admin', (string) $cooperative->getKey());

        $this->actingAs($requester)
            ->post(route('backoffice.accounting.periods.request-closure', [$cooperative->getKey(), $period->getKey()]), [
                'closure_note' => 'Clôture annuelle demandée',
            ])
            ->assertRedirect(route('backoffice.accounting.index', $cooperative->getKey()));

        $this->assertSame('closure_pending', $period->fresh()->status);

        $this->actingAs($requester)
            ->post(route('backoffice.accounting.periods.approve-closure', [$cooperative->getKey(), $period->getKey()]))
            ->assertSessionHasErrors('closure_approval');

        $this->assertSame('closure_pending', $period->fresh()->status);

        $this->actingAs($approver)
            ->post(route('backoffice.accounting.periods.approve-closure', [$cooperative->getKey(), $period->getKey()]))
            ->assertRedirect(route('backoffice.accounting.index', $cooperative->getKey()));

        $this->assertSame('closed', $period->fresh()->status);
        $this->assertSame((string) $approver->getKey(), $period->fresh()->closure_approved_by);
    }

    public function test_cooperative_admin_cannot_request_closure_and_super_admin_cannot_act_outside_assignment(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );
        $cooperativeAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $unassignedSuperAdmin = $this->userWithRole('super_admin', (string) $otherCooperative->getKey());

        $this->actingAs($cooperativeAdmin)
            ->post(route('backoffice.accounting.periods.request-closure', [$cooperative->getKey(), $period->getKey()]), [
                'closure_note' => 'Clôture annuelle demandée',
            ])
            ->assertForbidden();

        $this->actingAs($unassignedSuperAdmin)
            ->post(route('backoffice.accounting.periods.request-closure', [$cooperative->getKey(), $period->getKey()]), [
                'closure_note' => 'Clôture annuelle demandée',
            ])
            ->assertForbidden();

        $this->assertSame('open', $period->fresh()->status);
    }

    public function test_rejection_endpoint_requires_a_reason_and_records_decision(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );
        $requester = $this->userWithRole('super_admin', (string) $cooperative->getKey());
        $reviewer = $this->userWithRole('super_admin', (string) $cooperative->getKey());

        $this->actingAs($requester)
            ->post(route('backoffice.accounting.periods.request-closure', [$cooperative->getKey(), $period->getKey()]), [
                'closure_note' => 'Clôture annuelle demandée',
            ])
            ->assertRedirect();

        $this->actingAs($reviewer)
            ->post(route('backoffice.accounting.periods.reject-closure', [$cooperative->getKey(), $period->getKey()]), [
                'rejection_reason' => ' ',
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($reviewer)
            ->post(route('backoffice.accounting.periods.reject-closure', [$cooperative->getKey(), $period->getKey()]), [
                'rejection_reason' => 'Rapprochement bancaire manquant',
            ])
            ->assertRedirect();

        $this->assertSame('open', $period->fresh()->status);
        $this->assertSame('Rapprochement bancaire manquant', $period->fresh()->closure_rejection_reason);
    }

    private function userWithRole(string $roleSlug, string $cooperativeId): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $roleSlug === 'cooperative_admin' ? $cooperativeId : null,
        ]);
        $user->roles()->attach($role->getKey());

        if ($roleSlug === 'super_admin') {
            $user->cooperatives()->attach($cooperativeId);
        }

        return $user;
    }
}
