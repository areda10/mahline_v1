<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Membership;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Membership\Models\CooperativeMember;
use App\Domains\Membership\Models\CooperativeMemberStatusHistory;
use App\Domains\Membership\Services\MembershipRegistryService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

final class MembershipRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_cooperative_admin_can_register_member_without_identity_account(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'ADH-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
            'telephone' => '0600000000',
        ]);

        $this->assertSame('pending', $member->status);
        $this->assertSame((string) $cooperative->getKey(), $member->cooperative_id);
        $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        $this->assertDatabaseHas('cooperative_member_status_histories', [
            'cooperative_member_id' => $member->getKey(),
            'from_status' => null,
            'to_status' => 'pending',
        ]);
    }

    public function test_business_validation_messages_follow_the_active_locale(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);
        $originalLocale = app()->getLocale();

        try {
            foreach (['fr', 'en', 'ar'] as $locale) {
                app()->setLocale($locale);

                try {
                    $service->changeStatus($actor, '01J00000000000000000000000', 'not-a-status');
                    $this->fail('Un statut invalide doit être rejeté.');
                } catch (ValidationException $exception) {
                    $this->assertSame(
                        __('membership.validation.invalid_status'),
                        $exception->errors()['status'][0],
                    );
                }
            }
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_membership_detail_screen_displays_reason_guidance_in_all_locales_and_rtl_direction(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'LOCALE-UI-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $originalLocale = app()->getLocale();

        try {
            foreach (['fr', 'en', 'ar'] as $locale) {
                app()->setLocale($locale);

                $response = $this->actingAs($actor)
                    ->get(route('backoffice.membership.show', $member->getKey()));

                $direction = $locale === 'ar' ? 'rtl' : 'ltr';

                $response->assertOk()
                    ->assertSee('lang="'.$locale.'"', false)
                    ->assertSee('dir="'.$direction.'"', false)
                    ->assertSee(__('membership.reason_required_for_status'))
                    ->assertSee(__('membership.statuses.pending'));
            }
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_optional_contact_fields_are_trimmed_and_blank_values_become_null(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);

        $member = $service->register($actor, [
            'member_number' => 'CONTACT-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
            'telephone' => '  0600000000  ',
            'email' => '  amina@example.test  ',
            'address' => '  Rue 1, Casablanca  ',
        ]);

        $this->assertSame('0600000000', $member->telephone);
        $this->assertSame('amina@example.test', $member->email);
        $this->assertSame('Rue 1, Casablanca', $member->address);

        $blankContact = $service->register($actor, [
            'member_number' => 'CONTACT-002',
            'first_name' => 'Youssef',
            'last_name' => 'Bennani',
            'telephone' => '   ',
            'email' => '',
            'address' => '  ',
        ]);

        $this->assertNull($blankContact->telephone);
        $this->assertNull($blankContact->email);
        $this->assertNull($blankContact->address);
    }

    public function test_member_identifiers_and_names_are_trimmed_before_validation(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);

        $member = $service->register($actor, [
            'member_number' => '  NORMALIZED-001  ',
            'first_name' => '  Amina  ',
            'last_name' => '  El Idrissi  ',
        ]);

        $this->assertSame('NORMALIZED-001', $member->member_number);
        $this->assertSame('Amina', $member->first_name);
        $this->assertSame('El Idrissi', $member->last_name);

        try {
            $service->register($actor, [
                'member_number' => 'NORMALIZED-001 ',
                'first_name' => 'Other',
                'last_name' => 'Person',
            ]);
            $this->fail('Un numéro déjà utilisé ne doit pas être accepté après normalisation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('member_number', $exception->errors());
        }

        try {
            $service->register($actor, [
                'member_number' => 'NORMALIZED-002',
                'first_name' => '   ',
                'last_name' => 'Person',
            ]);
            $this->fail('Un prénom composé uniquement d’espaces doit être refusé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('first_name', $exception->errors());
        }
    }

    public function test_member_number_is_unique_inside_a_cooperative_but_can_repeat_in_another(): void
    {
        $firstCoop = Cooperative::factory()->active()->create();
        $secondCoop = Cooperative::factory()->active()->create();
        $firstAdmin = $this->userWithRole('cooperative_admin', (string) $firstCoop->getKey());
        $secondAdmin = $this->userWithRole('cooperative_admin', (string) $secondCoop->getKey());
        $service = app(MembershipRegistryService::class);

        $service->register($firstAdmin, [
            'member_number' => 'M-001', 'first_name' => 'Sara', 'last_name' => 'Alaoui',
        ]);
        $service->register($secondAdmin, [
            'member_number' => 'M-001', 'first_name' => 'Youssef', 'last_name' => 'Bennani',
        ]);

        $this->assertDatabaseCount('cooperative_members', 2);
        $this->expectException(ValidationException::class);
        $service->register($firstAdmin, [
            'member_number' => 'M-001', 'first_name' => 'Other', 'last_name' => 'Person',
        ]);
    }

    public function test_soft_deleted_member_number_remains_reserved_in_its_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);

        $member = $service->register($actor, [
            'member_number' => 'RETAINED-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $member->delete();

        try {
            $service->register($actor, [
                'member_number' => 'RETAINED-001',
                'first_name' => 'Amina',
                'last_name' => 'El Idrissi',
            ]);
            $this->fail('Un numéro d’adhérent archivé doit rester réservé pour préserver son historique.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('member_number', $exception->errors());
        }

        $this->assertSoftDeleted('cooperative_members', ['id' => $member->getKey()]);
    }

    public function test_status_change_requires_reason_and_records_immutable_history(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);
        $member = $service->register($actor, [
            'member_number' => 'M-002', 'first_name' => 'Fatima', 'last_name' => 'Zahra',
        ]);
        $active = $service->changeStatus($actor, (string) $member->getKey(), 'active');

        $this->assertSame('active', $active->status);
        $this->assertNotNull($active->admitted_on);
        $suspended = $service->changeStatus($actor, (string) $member->getKey(), 'suspended', 'Décision du conseil');
        $this->assertSame('suspended', $suspended->status);
        $this->assertDatabaseCount('cooperative_member_status_histories', 3);

        $history = CooperativeMemberStatusHistory::query()->firstOrFail();
        $originalReason = $history->reason;

        try {
            $history->reason = 'Modification interdite';
            $history->save();
            $this->fail('Une entrée d’historique ne doit pas pouvoir être modifiée via Eloquent.');
        } catch (LogicException) {
            $this->assertSame($originalReason, $history->fresh()->reason);
        }

        try {
            $history->delete();
            $this->fail('Une entrée d’historique ne doit pas pouvoir être supprimée via Eloquent.');
        } catch (LogicException) {
            $this->assertDatabaseHas('cooperative_member_status_histories', [
                'id' => $history->getKey(),
                'reason' => $originalReason,
            ]);
        }
    }

    public function test_status_reason_is_trimmed_and_limited_by_the_service(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);
        $member = $service->register($actor, [
            'member_number' => 'REASON-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);
        // A pending member must first be admitted before suspension can be tested.
        $service->changeStatus($actor, (string) $member->getKey(), 'active');

        try {
            $service->changeStatus($actor, (string) $member->getKey(), 'suspended', str_repeat('x', 501));
            $this->fail('Un motif dépassant 500 caractères doit être refusé par le service.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }

        try {
            $service->changeStatus($actor, (string) $member->getKey(), 'suspended', '   ');
            $this->fail('Un motif vide après normalisation doit être refusé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }

        $updated = $service->changeStatus($actor, (string) $member->getKey(), 'suspended', '  Décision du conseil  ');
        $this->assertSame('Décision du conseil', $updated->status_reason);
    }

    public function test_membership_lifecycle_preserves_admission_date_and_records_terminal_date_once(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);
        $member = $service->register($actor, [
            'member_number' => 'LIFECYCLE-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $this->assertNull($member->admitted_on);
        $this->assertNull($member->ended_on);
        $this->assertDatabaseCount('cooperative_member_status_histories', 1);

        $active = $service->changeStatus($actor, (string) $member->getKey(), 'active');
        $admittedOn = $active->admitted_on?->toDateString();

        $this->assertSame(now()->toDateString(), $admittedOn);
        $this->assertNull($active->ended_on);
        $this->assertDatabaseCount('cooperative_member_status_histories', 2);

        // Repeating the current status is an idempotent no-op.
        $service->changeStatus($actor, (string) $member->getKey(), 'active');
        $this->assertDatabaseCount('cooperative_member_status_histories', 2);

        $suspended = $service->changeStatus(
            $actor,
            (string) $member->getKey(),
            'suspended',
            'Suspension temporaire',
        );
        $this->assertSame($admittedOn, $suspended->admitted_on?->toDateString());
        $this->assertNull($suspended->ended_on);

        $reactivated = $service->changeStatus($actor, (string) $member->getKey(), 'active');
        $this->assertSame($admittedOn, $reactivated->admitted_on?->toDateString());
        $this->assertNull($reactivated->ended_on);

        $resigned = $service->changeStatus(
            $actor,
            (string) $member->getKey(),
            'resigned',
            'Départ volontaire',
        );
        $this->assertSame($admittedOn, $resigned->admitted_on?->toDateString());
        $this->assertSame(now()->toDateString(), $resigned->ended_on?->toDateString());
        $this->assertSame('resigned', $resigned->status);
        $this->assertDatabaseCount('cooperative_member_status_histories', 5);
    }

    public function test_terminal_status_cannot_be_reopened_and_reason_is_required(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);
        $member = $service->register($actor, [
            'member_number' => 'M-003', 'first_name' => 'Hassan', 'last_name' => 'Rami',
        ]);

        try {
            $service->changeStatus($actor, (string) $member->getKey(), 'excluded');
            $this->fail('Le motif doit être obligatoire.');
        } catch (ValidationException) {
            $this->assertSame('pending', $member->fresh()->status);
        }

        $service->changeStatus($actor, (string) $member->getKey(), 'resigned', 'Départ volontaire');
        $this->expectException(ValidationException::class);
        $service->changeStatus($actor, (string) $member->getKey(), 'active');
    }

    public function test_cooperative_admin_cannot_access_member_from_another_cooperative(): void
    {
        $first = Cooperative::factory()->active()->create();
        $second = Cooperative::factory()->active()->create();
        $firstAdmin = $this->userWithRole('cooperative_admin', (string) $first->getKey());
        $secondAdmin = $this->userWithRole('cooperative_admin', (string) $second->getKey());
        $member = app(MembershipRegistryService::class)->register($firstAdmin, [
            'member_number' => 'M-004', 'first_name' => 'Nadia', 'last_name' => 'Amrani',
        ]);

        $this->expectException(ModelNotFoundException::class);
        app(MembershipRegistryService::class)->changeStatus($secondAdmin, (string) $member->getKey(), 'active');
    }

    public function test_non_cooperative_admin_cannot_register_members(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('user', (string) $cooperative->getKey());

        $this->expectException(AuthorizationException::class);
        app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'M-005', 'first_name' => 'Omar', 'last_name' => 'Khalid',
        ]);
    }

    public function test_cooperative_admin_can_browse_and_search_only_own_cooperative_members(): void
    {
        $first = Cooperative::factory()->active()->create();
        $second = Cooperative::factory()->active()->create();
        $firstAdmin = $this->userWithRole('cooperative_admin', (string) $first->getKey());
        $secondAdmin = $this->userWithRole('cooperative_admin', (string) $second->getKey());
        $service = app(MembershipRegistryService::class);
        $service->register($firstAdmin, [
            'member_number' => 'WEB-001', 'first_name' => 'Amina', 'last_name' => 'Local',
        ]);
        $service->register($secondAdmin, [
            'member_number' => 'WEB-002', 'first_name' => 'Youssef', 'last_name' => 'Other',
        ]);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $response = $this->actingAs($firstAdmin)->get(route('backoffice.membership.index', ['search' => 'WEB-001']));

        $response->assertOk()
            ->assertSee('WEB-001')
            ->assertDontSee('WEB-002');
    }

    public function test_cooperative_admin_can_search_members_by_email_and_address(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'SEARCH-EMAIL-001',
            'first_name' => 'Salma',
            'last_name' => 'Amrani',
            'email' => 'salma.search@example.test',
            'address' => 'Quartier Al Amal, Casablanca',
        ]);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->actingAs($actor)
            ->get(route('backoffice.membership.index', ['search' => 'salma.search@example.test']))
            ->assertOk()
            ->assertSee('SEARCH-EMAIL-001');

        $this->actingAs($actor)
            ->get(route('backoffice.membership.index', ['search' => 'Quartier Al Amal']))
            ->assertOk()
            ->assertSee('SEARCH-EMAIL-001');
    }

    public function test_cooperative_admin_can_register_member_through_the_register_screen(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $response = $this->actingAs($actor)->post(route('backoffice.membership.store'), [
            'member_number' => 'WEB-003',
            'first_name' => 'Salma',
            'last_name' => 'Amrani',
            'email' => 'salma@example.test',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('cooperative_members', [
            'cooperative_id' => $cooperative->getKey(),
            'member_number' => 'WEB-003',
            'status' => 'pending',
        ]);
    }

    public function test_membership_registry_rejects_invalid_status_and_oversized_search_filters(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->actingAs($actor)
            ->get(route('backoffice.membership.index', ['status' => 'unknown']))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->actingAs($actor)
            ->get(route('backoffice.membership.index', ['search' => str_repeat('x', 121)]))
            ->assertRedirect()
            ->assertSessionHasErrors('search');
    }

    public function test_regular_user_is_denied_membership_register_routes(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('user', (string) $cooperative->getKey());

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $this->actingAs($actor)
            ->get(route('backoffice.membership.index'))
            ->assertForbidden();
    }

    public function test_cooperative_admin_cannot_view_member_from_another_cooperative_over_http(): void
    {
        $first = Cooperative::factory()->active()->create();
        $second = Cooperative::factory()->active()->create();
        $firstAdmin = $this->userWithRole('cooperative_admin', (string) $first->getKey());
        $secondAdmin = $this->userWithRole('cooperative_admin', (string) $second->getKey());
        $member = app(MembershipRegistryService::class)->register($firstAdmin, [
            'member_number' => 'HTTP-ISOLATION-001',
            'first_name' => 'Nadia',
            'last_name' => 'Amrani',
        ]);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $this->actingAs($secondAdmin)
            ->get(route('backoffice.membership.show', $member->getKey()))
            ->assertNotFound();
    }

    public function test_cooperative_admin_cannot_change_status_of_another_cooperative_member_over_http(): void
    {
        $first = Cooperative::factory()->active()->create();
        $second = Cooperative::factory()->active()->create();
        $firstAdmin = $this->userWithRole('cooperative_admin', (string) $first->getKey());
        $secondAdmin = $this->userWithRole('cooperative_admin', (string) $second->getKey());
        $member = app(MembershipRegistryService::class)->register($firstAdmin, [
            'member_number' => 'HTTP-ISOLATION-002',
            'first_name' => 'Omar',
            'last_name' => 'Khalid',
        ]);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $this->actingAs($secondAdmin)
            ->patch(route('backoffice.membership.status', $member->getKey()), [
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('cooperative_members', [
            'id' => $member->getKey(),
            'cooperative_id' => $first->getKey(),
            'status' => 'pending',
        ]);
    }

    public function test_super_admin_can_only_read_members_of_assigned_cooperatives(): void
    {
        $assigned = Cooperative::factory()->active()->create();
        $unassigned = Cooperative::factory()->active()->create();
        $coopAdmin = $this->userWithRole('cooperative_admin', (string) $assigned->getKey());
        $assignedMember = app(MembershipRegistryService::class)->register($coopAdmin, [
            'member_number' => 'SUPERVISOR-ASSIGNED',
            'first_name' => 'Salma',
            'last_name' => 'Alaoui',
        ]);
        $otherAdmin = $this->userWithRole('cooperative_admin', (string) $unassigned->getKey());
        $unassignedMember = app(MembershipRegistryService::class)->register($otherAdmin, [
            'member_number' => 'SUPERVISOR-OTHER',
            'first_name' => 'Youssef',
            'last_name' => 'Bennani',
        ]);

        $superAdmin = $this->userWithRole('super_admin');
        $superAdmin->cooperatives()->attach($assigned->getKey());
        $superAdminRole = Role::query()->where('slug', 'super_admin')->firstOrFail();
        $managementPermissions = Permission::query()
            ->whereIn('slug', ['membership.manage', 'membership.decide'])
            ->pluck('id');
        $superAdminRole->permissions()->syncWithoutDetaching($managementPermissions);

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $this->actingAs($superAdmin)
            ->get(route('backoffice.membership.index'))
            ->assertOk()
            ->assertSee('SUPERVISOR-ASSIGNED')
            ->assertDontSee('SUPERVISOR-OTHER')
            ->assertDontSee(__('membership.add_member'));

        $this->actingAs($superAdmin)
            ->get(route('backoffice.membership.show', $assignedMember->getKey()))
            ->assertOk()
            ->assertDontSee(__('membership.change_status'));

        $this->actingAs($superAdmin)
            ->get(route('backoffice.membership.show', $unassignedMember->getKey()))
            ->assertNotFound();

        $this->actingAs($superAdmin)
            ->get(route('backoffice.membership.create'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->patch(route('backoffice.membership.status', $assignedMember->getKey()), [
                'status' => 'active',
            ])
            ->assertForbidden();
    }

    public function test_super_admin_root_can_read_globally_but_cannot_manage_members(): void
    {
        $first = Cooperative::factory()->active()->create();
        $second = Cooperative::factory()->active()->create();
        $firstAdmin = $this->userWithRole('cooperative_admin', (string) $first->getKey());
        $secondAdmin = $this->userWithRole('cooperative_admin', (string) $second->getKey());
        $firstMember = app(MembershipRegistryService::class)->register($firstAdmin, [
            'member_number' => 'ROOT-READ-001',
            'first_name' => 'Hajar',
            'last_name' => 'Amrani',
        ]);
        $secondMember = app(MembershipRegistryService::class)->register($secondAdmin, [
            'member_number' => 'ROOT-READ-002',
            'first_name' => 'Karim',
            'last_name' => 'Fassi',
        ]);
        $root = $this->userWithRole('super_admin_root');

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $this->actingAs($root)
            ->get(route('backoffice.membership.index'))
            ->assertOk()
            ->assertSee('ROOT-READ-001')
            ->assertSee('ROOT-READ-002');

        $this->actingAs($root)
            ->get(route('backoffice.membership.show', $firstMember->getKey()))
            ->assertOk();

        $this->actingAs($root)
            ->get(route('backoffice.membership.create'))
            ->assertForbidden();

        $this->actingAs($root)
            ->patch(route('backoffice.membership.status', $secondMember->getKey()), [
                'status' => 'active',
            ])
            ->assertForbidden();
    }

    public function test_super_admin_root_without_membership_view_permission_is_denied(): void
    {
        $root = $this->userWithRole('super_admin_root');
        $role = Role::query()->where('slug', 'super_admin_root')->firstOrFail();
        $permission = Permission::query()->where('slug', 'membership.view')->firstOrFail();
        $role->permissions()->detach($permission->getKey());

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $this->actingAs($root)
            ->get(route('backoffice.membership.index'))
            ->assertForbidden();
    }

    public function test_membership_index_and_create_screens_are_localized_in_all_supported_locales(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        $originalLocale = app()->getLocale();

        try {
            foreach (['fr', 'en', 'ar'] as $locale) {
                app()->setLocale($locale);
                $direction = $locale === 'ar' ? 'rtl' : 'ltr';

                $this->actingAs($actor)
                    ->get(route('backoffice.membership.index'))
                    ->assertOk()
                    ->assertSee('lang="'.$locale.'"', false)
                    ->assertSee('dir="'.$direction.'"', false)
                    ->assertSee(__('membership.title'))
                    ->assertSee(__('membership.add_member'));

                $this->actingAs($actor)
                    ->get(route('backoffice.membership.create'))
                    ->assertOk()
                    ->assertSee('lang="'.$locale.'"', false)
                    ->assertSee('dir="'.$direction.'"', false)
                    ->assertSee(__('membership.first_name'))
                    ->assertSee(__('membership.new_member_pending_notice'));
            }
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_database_prevents_physical_deletion_of_member_with_status_history(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'FK-HISTORY-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $this->expectException(QueryException::class);
        $member->forceDelete();
    }

    public function test_deleting_actor_preserves_member_and_history_with_nullable_user_references(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'NULL-ACTOR-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        DB::table('users')
            ->where('id', $actor->getKey())
            ->delete();

        $this->assertDatabaseHas('cooperative_members', [
            'id' => $member->getKey(),
            'cooperative_id' => $cooperative->getKey(),
            'created_by' => null,
        ]);
        $this->assertDatabaseHas('cooperative_member_status_histories', [
            'cooperative_member_id' => $member->getKey(),
            'changed_by' => null,
            'to_status' => 'pending',
        ]);
    }

    public function test_soft_deleted_member_is_hidden_from_cooperative_membership_screens(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'ARCHIVED-HTTP-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $memberId = (string) $member->getKey();
        $member->delete();

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->actingAs($actor)
            ->get(route('backoffice.membership.index', ['search' => 'ARCHIVED-HTTP-001']))
            ->assertOk()
            ->assertSeeText(__('membership.empty'))
            ->assertDontSeeText('ARCHIVED-HTTP-001');

        $this->actingAs($actor)
            ->get(route('backoffice.membership.show', $memberId))
            ->assertNotFound();
    }

    public function test_member_registration_rolls_back_when_initial_status_history_cannot_be_written(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());

        CooperativeMemberStatusHistory::creating(static function (): never {
            throw new \RuntimeException('Simulated status-history persistence failure.');
        });

        try {
            app(MembershipRegistryService::class)->register($actor, [
                'member_number' => 'ATOMIC-REGISTER-001',
                'first_name' => 'Amina',
                'last_name' => 'El Idrissi',
            ]);
            $this->fail('La création doit échouer si l’historique initial ne peut pas être écrit.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated status-history persistence failure.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('cooperative_members', [
            'cooperative_id' => $cooperative->getKey(),
            'member_number' => 'ATOMIC-REGISTER-001',
        ]);
        $this->assertDatabaseMissing('cooperative_member_status_histories', [
            'to_status' => 'pending',
        ]);
    }

    public function test_status_change_rolls_back_when_status_history_cannot_be_written(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'ATOMIC-STATUS-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        CooperativeMemberStatusHistory::creating(static function (): never {
            throw new \RuntimeException('Simulated status-history persistence failure.');
        });

        try {
            app(MembershipRegistryService::class)->changeStatus(
                $actor,
                (string) $member->getKey(),
                'active',
            );
            $this->fail('Le changement de statut doit échouer si son historique ne peut pas être écrit.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated status-history persistence failure.', $exception->getMessage());
        }

        $this->assertDatabaseHas('cooperative_members', [
            'id' => $member->getKey(),
            'status' => 'pending',
            'updated_by' => null,
        ]);
        $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        $this->assertDatabaseHas('cooperative_member_status_histories', [
            'cooperative_member_id' => $member->getKey(),
            'from_status' => null,
            'to_status' => 'pending',
        ]);
    }

    public function test_soft_deleting_member_preserves_its_status_history(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'SOFT-HISTORY-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $memberId = (string) $member->getKey();
        $member->delete();

        $this->assertSoftDeleted('cooperative_members', ['id' => $memberId]);
        $this->assertDatabaseHas('cooperative_member_status_histories', [
            'cooperative_member_id' => $memberId,
            'to_status' => 'pending',
        ]);
        $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        $this->assertNull($member->newQuery()->find($memberId));
        $this->assertNotNull(CooperativeMember::withTrashed()->find($memberId));
    }

    public function test_database_rejects_unknown_membership_statuses_in_records_and_history(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'DB-CHECK-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        try {
            DB::table('cooperative_members')
                ->where('id', $member->getKey())
                ->update(['status' => 'archived']);

            $this->fail('La base doit refuser un statut adhérent inconnu.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_members', [
                'id' => $member->getKey(),
                'status' => 'pending',
            ]);
        }

        try {
            DB::table('cooperative_member_status_histories')->insert([
                'id' => (string) Str::ulid(),
                'cooperative_member_id' => $member->getKey(),
                'from_status' => 'pending',
                'to_status' => 'archived',
                'reason' => null,
                'changed_by' => $actor->getKey(),
                'changed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->fail('La base doit refuser un statut historique inconnu.');
        } catch (QueryException) {
            $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        }
    }

    public function test_database_enforces_membership_terminal_date_and_required_status_reason(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'DB-LIFECYCLE-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        try {
            DB::table('cooperative_members')
                ->where('id', $member->getKey())
                ->update(['ended_on' => now()->toDateString()]);

            $this->fail('Un adhérent pending ne peut pas avoir de date de fin.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_members', [
                'id' => $member->getKey(),
                'status' => 'pending',
                'ended_on' => null,
            ]);
        }

        try {
            DB::table('cooperative_members')
                ->where('id', $member->getKey())
                ->update([
                    'status' => 'suspended',
                    'status_reason' => '   ',
                ]);

            $this->fail('Un statut suspendu doit avoir un motif non vide.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_members', [
                'id' => $member->getKey(),
                'status' => 'pending',
                'status_reason' => null,
            ]);
        }
    }

    public function test_database_prevents_direct_updates_and_deletes_of_member_status_history(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'DB-IMMUTABLE-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $historyId = DB::table('cooperative_member_status_histories')
            ->where('cooperative_member_id', $member->getKey())
            ->value('id');

        try {
            DB::table('cooperative_member_status_histories')
                ->where('id', $historyId)
                ->update(['reason' => 'Modification SQL interdite']);

            $this->fail('MySQL doit refuser la modification directe de l’historique.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_member_status_histories', [
                'id' => $historyId,
                'reason' => null,
                'to_status' => 'pending',
            ]);
        }

        try {
            DB::table('cooperative_member_status_histories')
                ->where('id', $historyId)
                ->delete();

            $this->fail('MySQL doit refuser la suppression directe de l’historique.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_member_status_histories', [
                'id' => $historyId,
                'to_status' => 'pending',
            ]);
        }
    }

    public function test_database_enforces_admission_date_and_chronological_membership_dates(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);

        $member = $service->register($actor, [
            'member_number' => 'DB-ADMISSION-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        try {
            DB::table('cooperative_members')
                ->where('id', $member->getKey())
                ->update(['status' => 'active']);

            $this->fail('Un adhérent actif doit obligatoirement avoir une date d’admission.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_members', [
                'id' => $member->getKey(),
                'status' => 'pending',
                'admitted_on' => null,
            ]);
        }

        $admittedOn = now()->toDateString();
        DB::table('cooperative_members')
            ->where('id', $member->getKey())
            ->update([
                'status' => 'active',
                'admitted_on' => $admittedOn,
            ]);

        try {
            DB::table('cooperative_members')
                ->where('id', $member->getKey())
                ->update([
                    'status' => 'suspended',
                    'admitted_on' => null,
                    'status_reason' => 'Décision du conseil',
                ]);

            $this->fail('Un adhérent suspendu doit conserver sa date d’admission.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_members', [
                'id' => $member->getKey(),
                'status' => 'active',
                'admitted_on' => $admittedOn,
            ]);
        }

        try {
            DB::table('cooperative_members')
                ->where('id', $member->getKey())
                ->update([
                    'status' => 'resigned',
                    'ended_on' => now()->subDay()->toDateString(),
                    'status_reason' => 'Départ volontaire',
                ]);

            $this->fail('La date de sortie ne peut pas précéder la date d’admission.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cooperative_members', [
                'id' => $member->getKey(),
                'status' => 'active',
                'admitted_on' => $admittedOn,
                'ended_on' => null,
            ]);
        }

        $pendingMember = $service->register($actor, [
            'member_number' => 'DB-ADMISSION-002',
            'first_name' => 'Youssef',
            'last_name' => 'Bennani',
        ]);

        DB::table('cooperative_members')
            ->where('id', $pendingMember->getKey())
            ->update([
                'status' => 'resigned',
                'ended_on' => now()->toDateString(),
                'status_reason' => 'Retrait avant admission',
            ]);

        $this->assertDatabaseHas('cooperative_members', [
            'id' => $pendingMember->getKey(),
            'status' => 'resigned',
            'admitted_on' => null,
            'ended_on' => now()->toDateString(),
        ]);
    }

    public function test_database_enforces_valid_membership_history_transitions_and_reasons(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'DB-HISTORY-TRANSITION-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        // Keep direct SQL history entries strictly ordered, just like the domain service.
        $lastChangedAt = now();

        $insertHistory = function (?string $from, string $to, ?string $reason, bool $syncMemberStatus = false) use ($member, $actor, &$lastChangedAt): void {
            if ($syncMemberStatus) {
                DB::table('cooperative_members')
                    ->where('id', $member->getKey())
                    ->update([
                        'status' => $to,
                        'admitted_on' => in_array($to, ['active', 'suspended'], true) ? now()->toDateString() : null,
                        'ended_on' => in_array($to, ['resigned', 'excluded'], true) ? now()->toDateString() : null,
                        'status_reason' => in_array($to, ['suspended', 'resigned', 'excluded'], true) ? $reason : null,
                    ]);
            }

            DB::table('cooperative_member_status_histories')->insert([
                'id' => (string) Str::ulid(),
                'cooperative_member_id' => $member->getKey(),
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'changed_by' => $actor->getKey(),
                'changed_at' => ($lastChangedAt = $lastChangedAt->addMicrosecond())->format('Y-m-d H:i:s.u'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        };

        try {
            $insertHistory('pending', 'suspended', 'Suspension invalide');
            $this->fail('La transition pending vers suspended doit être refusée.');
        } catch (QueryException) {
            $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        }

        try {
            $insertHistory(null, 'active', null);
            $this->fail('La première entrée historique doit être pending.');
        } catch (QueryException) {
            $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        }

        try {
            $insertHistory('pending', 'excluded', null);
            $this->fail('Une exclusion doit avoir un motif dans son historique.');
        } catch (QueryException) {
            $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        }

        $insertHistory('pending', 'active', null, true);
        $this->assertDatabaseCount('cooperative_member_status_histories', 2);

        $insertHistory('active', 'suspended', 'Décision du conseil', true);
        $this->assertDatabaseCount('cooperative_member_status_histories', 3);

        $insertHistory('suspended', 'active', null, true);
        $this->assertDatabaseCount('cooperative_member_status_histories', 4);

        $insertHistory('active', 'resigned', 'Départ volontaire', true);
        $this->assertDatabaseCount('cooperative_member_status_histories', 5);
    }

    public function test_database_rejects_history_that_does_not_match_member_or_latest_status(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $member = app(MembershipRegistryService::class)->register($actor, [
            'member_number' => 'DB-HISTORY-CONSISTENCY-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        try {
            DB::table('cooperative_member_status_histories')->insert([
                'id' => (string) Str::ulid(),
                'cooperative_member_id' => $member->getKey(),
                'from_status' => 'pending',
                'to_status' => 'active',
                'reason' => null,
                'changed_by' => $actor->getKey(),
                'changed_at' => now()->addMicrosecond(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Le statut cible de l’historique doit correspondre au statut courant du membre.');
        } catch (QueryException) {
            $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        }

        try {
            DB::table('cooperative_member_status_histories')->insert([
                'id' => (string) Str::ulid(),
                'cooperative_member_id' => $member->getKey(),
                'from_status' => null,
                'to_status' => 'pending',
                'reason' => null,
                'changed_by' => $actor->getKey(),
                'changed_at' => now()->addMicrosecond(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Une nouvelle entrée doit prolonger le dernier statut enregistré.');
        } catch (QueryException) {
            $this->assertDatabaseCount('cooperative_member_status_histories', 1);
        }
    }

    public function test_membership_status_history_remains_strictly_chronological_for_rapid_transitions(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $service = app(MembershipRegistryService::class);

        $member = $service->register($actor, [
            'member_number' => 'CHRONOLOGY-001',
            'first_name' => 'Amina',
            'last_name' => 'El Idrissi',
        ]);

        $service->changeStatus($actor, (string) $member->getKey(), 'active');
        $service->changeStatus($actor, (string) $member->getKey(), 'suspended', 'Suspension temporaire');
        $service->changeStatus($actor, (string) $member->getKey(), 'active');

        $history = $member->fresh()->statusHistory;

        $this->assertCount(4, $history);

        for ($index = 1; $index < $history->count(); $index++) {
            $this->assertTrue(
                $history[$index]->changed_at->greaterThan($history[$index - 1]->changed_at),
                'Chaque entrée doit avoir un horodatage strictement postérieur à la précédente.',
            );
        }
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
