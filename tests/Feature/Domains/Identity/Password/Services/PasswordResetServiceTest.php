<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Identity\Password\Services;

use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Password\Exceptions\PasswordResetDeliveryException;
use App\Domains\Identity\Password\Services\PasswordResetService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

final class PasswordResetServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_invalidates_the_new_token_when_email_delivery_fails(): void
    {
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $role = Role::query()->updateOrCreate(
            ['slug' => 'user'],
            ['name' => 'User', 'is_active' => true],
        );
        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        Notification::extend('mail', function () {
            return new class
            {
                public function send(object $notifiable, object $notification): void
                {
                    throw new RuntimeException('Mail transport unavailable');
                }
            };
        });

        try {
            app(PasswordResetService::class)
                ->createToken($user);
            $this->fail('Expected the mail delivery exception to be rethrown.');
        } catch (PasswordResetDeliveryException $exception) {
            $this->assertSame('The password reset email could not be delivered.', $exception->getMessage());
            $this->assertInstanceOf(RuntimeException::class, $exception->getPrevious());
            $this->assertSame('Mail transport unavailable', $exception->getPrevious()->getMessage());
        }

        $this->assertDatabaseHas('password_reset_tokens', [
            'user_id' => $user->getKey(),
        ]);

        $this->assertSame(
            0,
            DB::table('password_reset_tokens')
                ->where('user_id', $user->getKey())
                ->whereNull('used_at')
                ->count(),
            'A reset token must not remain usable when its email could not be delivered.',
        );
    }

    public function test_customer_request_keeps_a_generic_response_when_mail_delivery_fails(): void
    {
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ]);

        $role = Role::query()->updateOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'is_active' => true],
        );
        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        Notification::extend('mail', function () {
            return new class
            {
                public function send(object $notifiable, object $notification): void
                {
                    throw new RuntimeException('Mail transport unavailable');
                }
            };
        });

        $response = $this->postJson('/fr/customer/password/forgot', [
            'email' => $user->email,
        ]);

        $response->assertOk()
            ->assertJson([
                'message' => __('customer.reset_sent'),
            ]);

        $this->assertSame(
            0,
            DB::table('password_reset_tokens')
                ->where('user_id', $user->getKey())
                ->whereNull('used_at')
                ->count(),
        );
    }
}
