<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Users;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Permission;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Models\Address;
use App\Domains\Localization\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PersonalAddressControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        Country::query()->firstOrCreate(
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

    public function test_internal_user_can_load_and_update_their_personal_address(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->get(route('backoffice.profile.address.edit'))
            ->assertOk()
            ->assertSee('Mon adresse personnelle')
            ->assertSee('Tanger-Tétouan-Al Hoceïma')
            ->assertSee('Dakhla-Oued Ed-Dahab');

        $this->actingAs($user)
            ->put(route('backoffice.profile.address.update'), $this->addressAttributes())
            ->assertRedirect(route('backoffice.profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->getKey(),
            'number' => '10',
            'street' => 'Avenue Hassan II',
            'city' => 'Casablanca',
            'region' => 'Casablanca-Settat',
            'country_id' => Country::query()->where('code', 'MA')->value('id'),
        ]);
    }

    public function test_saving_primary_address_promotes_an_existing_non_primary_address(): void
    {
        $user = $this->userWithRole('user');
        $address = Address::factory()
            ->forUser($user)
            ->state(['is_primary' => false])
            ->create();

        $this->actingAs($user)
            ->put(route('backoffice.profile.address.update'), $this->addressAttributes())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('addresses', [
            'id' => $address->getKey(),
            'is_primary' => true,
            'street' => 'Avenue Hassan II',
        ]);
    }

    public function test_internal_user_address_screen_uses_the_user_workspace_layout(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->get(route('backoffice.profile.address.edit'))
            ->assertOk()
            ->assertViewHas('layout', 'layouts.user');
    }

    public function test_root_can_update_a_users_personal_address_from_the_user_fiche(): void
    {
        $root = $this->userWithRole('super_admin_root', ['users.update']);
        $target = $this->userWithRole('user');

        $this->actingAs($root)
            ->put(route('root.backoffice.users.address.update', $target), $this->addressAttributes())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('addresses', [
            'user_id' => $target->getKey(),
            'street' => 'Avenue Hassan II',
            'region' => 'Casablanca-Settat',
        ]);
    }

    public function test_personal_address_form_rejects_a_region_outside_the_moroccan_list(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->put(route('backoffice.profile.address.update'), [
                ...$this->addressAttributes(),
                'region' => 'Région non reconnue',
            ])
            ->assertSessionHasErrors(['region']);

        $this->assertDatabaseMissing('addresses', [
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_personal_address_region_names_follow_the_users_locale(): void
    {
        $user = $this->userWithRole('user');
        $user->forceFill(['locale' => 'en'])->save();

        $this->actingAs($user)
            ->get(route('backoffice.profile.address.edit'))
            ->assertOk()
            ->assertSee('Tangier-Tétouan-Al Hoceima')
            ->assertSee('value="Tanger-Tétouan-Al Hoceïma"', false)
            ->assertDontSeeText('Tanger-Tétouan-Al Hoceïma');

        $user->forceFill(['locale' => 'ar'])->save();

        $this->actingAs($user)
            ->get(route('backoffice.profile.address.edit'))
            ->assertOk()
            ->assertSee('طنجة تطوان الحسيمة')
            ->assertSee('value="Tanger-Tétouan-Al Hoceïma"', false)
            ->assertDontSeeText('Tanger-Tétouan-Al Hoceima');
    }

    /** @return array<string, string> */
    private function addressAttributes(): array
    {
        return [
            'number' => '10',
            'street' => 'Avenue Hassan II',
            'floor' => '2e étage',
            'city' => 'Casablanca',
            'region' => 'Casablanca-Settat',
            'postal_code' => '20000',
        ];
    }

    /** @param list<string> $permissions */
    private function userWithRole(string $slug, array $permissions = []): User
    {
        $attributes = [
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ];

        if (in_array($slug, ['cooperative_admin', 'user'], true)) {
            $cooperative = Cooperative::factory()->active()->create();
            $attributes['cooperative_id'] = $cooperative->getKey();
        }

        $user = User::factory()->create($attributes);

        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => str($slug)->replace('_', ' ')->title()->toString(), 'is_active' => true],
        );

        foreach ($permissions as $permissionSlug) {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => $permissionSlug],
                ['name' => str($permissionSlug)->replace('.', ' ')->title()->toString(), 'is_active' => true],
            );
            $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        }

        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        return $user;
    }
}
