<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Customer;

use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Contracts\UserAddressLifecycleManager;
use App\Domains\Localization\Models\Country;
use App\Domains\Media\Services\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->firstOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'is_active' => true],
        );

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

    public function test_customer_dashboard_email_label_uses_the_selected_locale(): void
    {
        $customer = $this->customer(locale: 'en');

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Email address')
            ->assertDontSee('E-mail</strong>');

        $this->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('Email address');
    }

    public function test_customer_email_labels_follow_saved_french_and_arabic_locales(): void
    {
        foreach ([
            'fr' => 'Adresse e-mail',
            'ar' => 'البريد الإلكتروني',
        ] as $locale => $expectedLabel) {
            $customer = $this->customer($locale.'-client@example.com', $locale);

            $this->actingAs($customer)
                ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
                ->get(route('customer.dashboard'))
                ->assertOk()
                ->assertSee($expectedLabel);

            $this->get(route('customer.profile.edit'))
                ->assertOk()
                ->assertSee($expectedLabel);
        }
    }

    public function test_customer_can_view_their_own_profile(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('Mon profil')
            ->assertSee('Salma')
            ->assertSee('client@example.com')
            ->assertSee('Photo de profil')
            ->assertSee(route('customer.profile.photo.store'))
            ->assertDontSee('domaine Media');
    }

    public function test_customer_can_update_their_personal_information_without_changing_their_address(): void
    {
        $customer = $this->customer();
        $existingAddress = app(UserAddressLifecycleManager::class)->createForUser(
            (string) $customer->getKey(),
            (string) $customer->getKey(),
            [
                'number' => '10',
                'street' => 'Rue déjà enregistrée',
                'city' => 'Rabat',
                'region' => 'Rabat-Salé-Kénitra',
                'postal_code' => '10000',
            ],
        );

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->put(route('customer.profile.update'), [
                'first_name' => 'Nadia',
                'last_name' => 'Amrani',
                'telephone' => '+212 612345679',
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $customer->refresh();

        $this->assertSame('Nadia', $customer->first_name);
        $this->assertSame('Amrani', $customer->last_name);
        $this->assertSame('Nadia Amrani', $customer->display_name);
        $this->assertSame('+212 612345679', $customer->telephone);
        $this->assertDatabaseHas('addresses', [
            'id' => $existingAddress->getKey(),
            'user_id' => $customer->getKey(),
            'number' => '10',
            'street' => 'Rue déjà enregistrée',
            'city' => 'Rabat',
            'region' => 'Rabat-Salé-Kénitra',
            'postal_code' => '10000',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'identity.customer.profile_updated',
            'subject_id' => $customer->getKey(),
        ]);
    }

    public function test_customer_can_update_personal_information_without_having_an_address(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->put(route('customer.profile.update'), [
                'first_name' => 'Nadia',
                'last_name' => 'Amrani',
                'telephone' => '+212 612345679',
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('addresses', 0);
        $this->assertSame('Nadia', $customer->fresh()->first_name);
    }

    public function test_profile_update_cannot_change_email_status_or_role(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->put(route('customer.profile.update'), [
                'first_name' => 'Nadia',
                'last_name' => 'Amrani',
                'telephone' => '+212 612345679',
                'number' => '10',
                'street' => 'Avenue Hassan II',
                'city' => 'Casablanca',
                'region' => 'Casablanca-Settat',
                'email' => 'attacker@example.com',
                'status' => UserStatus::Inactive->value,
                'cooperative_id' => '01J00000000000000000000000',
                'roles' => ['super_admin_root'],
            ])
            ->assertRedirect(route('customer.profile.edit'));

        $customer->refresh();

        $this->assertSame('client@example.com', $customer->email);
        $this->assertSame(UserStatus::Active, $customer->status);
        $this->assertNull($customer->cooperative_id);
        $this->assertTrue($customer->hasRole('customer'));
        $this->assertFalse($customer->hasRole('super_admin_root'));
    }

    public function test_internal_user_cannot_access_customer_profile(): void
    {
        $internalRole = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'User', 'is_active' => true],
        );

        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);
        $user->roles()->attach($internalRole->getKey());

        $this->actingAs($user)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.profile.edit'))
            ->assertForbidden();
    }

    public function test_customer_profile_is_denied_when_the_account_also_has_an_internal_role(): void
    {
        $customer = $this->customer();
        $internalRole = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'User', 'is_active' => true],
        );
        $customer->roles()->attach($internalRole->getKey());

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.dashboard'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('customer.profile.edit'))
            ->assertForbidden();
    }

    public function test_customer_can_add_select_and_soft_delete_saved_addresses(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer)->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->post(route('customer.profile.addresses.store'), [
            'street' => 'Rue Principale', 'city' => 'Casablanca', 'region' => 'Casablanca-Settat',
        ])->assertRedirect(route('customer.profile.edit'));

        $first = $customer->addresses()->firstOrFail();

        $this->post(route('customer.profile.addresses.store'), [
            'street' => 'Rue Secondaire', 'city' => 'Rabat', 'region' => 'Rabat-Salé-Kénitra',
        ])->assertRedirect(route('customer.profile.edit'));

        $second = $customer->addresses()->where('street', 'Rue Secondaire')->firstOrFail();
        self::assertTrue($first->fresh()->is_primary);
        self::assertFalse($second->is_primary);

        $this->patch(route('customer.profile.addresses.primary', $second))
            ->assertRedirect(route('customer.profile.edit'));
        self::assertTrue($second->fresh()->is_primary);
        self::assertFalse($first->fresh()->is_primary);

        $this->delete(route('customer.profile.addresses.destroy', $second))
            ->assertRedirect(route('customer.profile.edit'));
        $this->assertSoftDeleted('addresses', ['id' => $second->getKey()]);
        self::assertTrue($first->fresh()->is_primary);
    }

    public function test_customer_can_update_a_secondary_address_without_changing_the_primary_address(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer)->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $this->post(route('customer.profile.addresses.store'), [
            'street' => 'Rue Principale',
            'city' => 'Casablanca',
            'region' => 'Casablanca-Settat',
        ])->assertRedirect(route('customer.profile.edit'));

        $this->post(route('customer.profile.addresses.store'), [
            'street' => 'Rue Secondaire',
            'city' => 'Rabat',
            'region' => 'Rabat-Salé-Kénitra',
        ])->assertRedirect(route('customer.profile.edit'));

        $primary = $customer->addresses()->where('is_primary', true)->firstOrFail();
        $secondary = $customer->addresses()->where('street', 'Rue Secondaire')->firstOrFail();

        $this->patch(route('customer.profile.addresses.update', $secondary), [
            'number' => '25',
            'street' => 'Avenue Al Massira',
            'floor' => '3e étage',
            'city' => 'Rabat',
            'region' => 'Rabat-Salé-Kénitra',
            'postal_code' => '10000',
        ])->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('addresses', [
            'id' => $secondary->getKey(),
            'user_id' => $customer->getKey(),
            'number' => '25',
            'street' => 'Avenue Al Massira',
            'floor' => '3e étage',
            'city' => 'Rabat',
            'postal_code' => '10000',
            'is_primary' => false,
        ]);
        self::assertTrue($primary->fresh()->is_primary);

        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'localization.address.updated',
            'subject_id' => $secondary->getKey(),
        ]);
    }

    public function test_invalid_address_update_preserves_only_the_selected_address_input(): void
    {
        $customer = $this->customer();
        $primary = app(UserAddressLifecycleManager::class)->createForUser(
            (string) $customer->getKey(),
            (string) $customer->getKey(),
            ['street' => 'Rue principale', 'city' => 'Casablanca', 'region' => 'Casablanca-Settat'],
        );
        $secondary = app(UserAddressLifecycleManager::class)->createForUser(
            (string) $customer->getKey(),
            (string) $customer->getKey(),
            ['street' => 'Rue secondaire', 'city' => 'Rabat', 'region' => 'Rabat-Salé-Kénitra'],
        );

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->followingRedirects()
            ->from(route('customer.profile.edit'))
            ->patch(route('customer.profile.addresses.update', $secondary), [
                // Mirrors the hidden field submitted by the rendered address form.
                '_address_form_id' => (string) $secondary->getKey(),
                'street' => 'Rue saisie à conserver',
                'city' => 'Rabat',
                'region' => 'Région invalide',
            ])
            ->assertOk()
            ->assertSee('value="Rue saisie à conserver"', false)
            ->assertSee('value="Rue principale"', false)
            ->assertSee('<details open>', false);

        $this->assertDatabaseHas('addresses', [
            'id' => $primary->getKey(),
            'street' => 'Rue principale',
        ]);
        $this->assertDatabaseHas('addresses', [
            'id' => $secondary->getKey(),
            'street' => 'Rue secondaire',
        ]);
    }

    public function test_customer_cannot_update_another_customers_address(): void
    {
        $customer = $this->customer();
        $otherCustomer = $this->customer('other-client@example.com');
        $this->actingAs($customer)->withoutMiddleware(EnsureActiveAuthenticationSession::class);

        $foreignAddress = app(UserAddressLifecycleManager::class)
            ->createForUser((string) $otherCustomer->getKey(), (string) $otherCustomer->getKey(), [
                'street' => 'Rue privée',
                'city' => 'Fès',
                'region' => 'Fès-Meknès',
            ]);

        $this->patch(route('customer.profile.addresses.update', $foreignAddress), [
            'street' => 'Tentative',
            'city' => 'Casablanca',
        ])->assertNotFound();

        $this->assertDatabaseHas('addresses', [
            'id' => $foreignAddress->getKey(),
            'street' => 'Rue privée',
            'city' => 'Fès',
        ]);
    }

    public function test_customer_can_upload_and_replace_their_private_profile_photo(): void
    {
        Storage::fake('local');
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('customer.profile.photo.store'), [
                'file' => UploadedFile::fake()->image('portrait.png', 120, 120),
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $firstPhoto = $customer->profileImage()->firstOrFail();

        self::assertSame('profile_image', $firstPhoto->category);
        self::assertSame('private', $firstPhoto->visibility);
        self::assertTrue($firstPhoto->is_primary);
        self::assertSame('local', $firstPhoto->disk);
        self::assertTrue(Storage::disk('local')->exists($firstPhoto->path));

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('customer.profile.photo.store'), [
                'file' => UploadedFile::fake()->image('new-portrait.jpg', 160, 160),
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $secondPhoto = $customer->profileImage()->firstOrFail();

        self::assertNotSame($firstPhoto->getKey(), $secondPhoto->getKey());
        self::assertTrue($secondPhoto->is_primary);
        $this->assertSoftDeleted('media', ['id' => $firstPhoto->getKey()]);
        self::assertSame(1, $customer->media()->where('category', 'profile_image')->count());

        $this->get(route('media.private', $secondPhoto).'?variant=thumbnail')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee(route('media.private', $secondPhoto));
    }

    public function test_customer_can_remove_their_profile_photo(): void
    {
        Storage::fake('local');
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('customer.profile.photo.store'), [
                'file' => UploadedFile::fake()->image('portrait.png', 120, 120),
            ])
            ->assertRedirect(route('customer.profile.edit'));

        $photo = $customer->profileImage()->firstOrFail();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->delete(route('customer.profile.photo.destroy'))
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('media', ['id' => $photo->getKey()]);
        self::assertNull($customer->fresh()->profileImage);
    }

    public function test_customer_cannot_view_another_customers_private_profile_photo(): void
    {
        Storage::fake('local');
        $owner = $this->customer();
        $otherCustomer = $this->customer('other-client@example.com');

        app(MediaService::class)->upload(
            $owner,
            $owner,
            UploadedFile::fake()->image('private-portrait.png', 120, 120),
            'profile_image',
        );

        $photo = $owner->profileImage()->firstOrFail();

        $this->actingAs($otherCustomer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->get(route('media.private', $photo))
            ->assertForbidden();
    }

    public function test_customer_profile_photo_upload_rejects_unsupported_files(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->withoutMiddleware(EnsureActiveAuthenticationSession::class)
            ->post(route('customer.profile.photo.store'), [
                'file' => UploadedFile::fake()->create('avatar.svg', 20, 'image/svg+xml'),
            ])
            ->assertSessionHasErrors('file');

        self::assertDatabaseMissing('media', [
            'mediable_id' => $customer->getKey(),
            'category' => 'profile_image',
        ]);
    }

    private function customer(string $email = 'client@example.com', string $locale = 'fr'): User
    {
        $customer = User::factory()->create([
            'first_name' => 'Salma',
            'last_name' => 'Client',
            'display_name' => 'Salma Client',
            'email' => $email,
            'locale' => $locale,
            'telephone' => '+212 612345678',
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $customer->roles()->attach(
            Role::query()->where('slug', 'customer')->value('id'),
        );

        return $customer;
    }
}
