<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Treasury;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Treasury\Models\TreasuryAccount;
use App\Domains\Treasury\Models\TreasuryCategory;
use App\Domains\Treasury\Models\TreasuryTransaction;
use App\Domains\Treasury\Services\TreasuryAccountManagementService;
use App\Domains\Treasury\Services\TreasuryTransactionPostingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class TreasuryFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_treasury_core_tables_support_cooperative_scoped_accounts_and_categories(): void
    {
        $cooperative = Cooperative::factory()->active()->create();

        $account = TreasuryAccount::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'name' => 'Caisse principale',
            'account_type' => 'cash',
            'currency' => 'MAD',
            'opening_balance' => '1250.50',
            'current_balance' => '1250.50',
        ]);

        $category = TreasuryCategory::query()->create([
            'cooperative_id' => (string) $cooperative->getKey(),
            'name' => 'Ventes directes',
            'slug' => 'ventes-directes',
            'category_type' => 'income',
        ]);

        $this->assertSame('1250.50', $account->fresh()->current_balance);
        $this->assertSame('income', $category->fresh()->category_type);
        $this->assertDatabaseHas('treasury_transactions', [
            'account_id' => $account->getKey(),
            'transaction_type' => 'opening_balance',
            'amount' => '1250.50',
            'status' => 'posted',
        ]);
        $this->assertDatabaseHas('treasury_accounts', [
            'id' => $account->getKey(),
            'cooperative_id' => $cooperative->getKey(),
            'currency' => 'MAD',
        ]);
    }

    public function test_cooperative_admin_can_post_income_and_expense_with_exact_balance_updates(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $management = app(TreasuryAccountManagementService::class);
        $account = $management->createAccount($actor, [
            'name' => 'Compte bancaire',
            'account_type' => 'bank',
            'opening_balance' => '1000.00',
        ]);
        $incomeCategory = $management->createCategory($actor, [
            'name' => 'Cotisations',
            'slug' => 'cotisations',
            'category_type' => 'income',
        ]);
        $expenseCategory = $management->createCategory($actor, [
            'name' => 'Fournitures',
            'slug' => 'fournitures',
            'category_type' => 'expense',
        ]);

        $posting = app(TreasuryTransactionPostingService::class);
        $income = $posting->postIncome($actor, [
            'account_id' => (string) $account->getKey(),
            'category_id' => (string) $incomeCategory->getKey(),
            'amount' => '250.35',
            'occurred_on' => now()->toDateString(),
            'idempotency_key' => 'treasury-test-income-001',
        ]);
        $expense = $posting->postExpense($actor, [
            'account_id' => (string) $account->getKey(),
            'category_id' => (string) $expenseCategory->getKey(),
            'amount' => '50.10',
            'occurred_on' => now()->toDateString(),
        ]);

        $this->assertSame('posted', $income->status);
        $this->assertSame('1000.00', $income->balance_before);
        $this->assertSame('1250.35', $income->balance_after);
        $this->assertSame('1200.25', $expense->balance_after);
        $this->assertSame('1200.25', $account->fresh()->current_balance);
    }

    public function test_income_posting_is_idempotent_for_the_same_payload(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $management = app(TreasuryAccountManagementService::class);
        $account = $management->createAccount($actor, [
            'name' => 'Caisse',
            'account_type' => 'cash',
            'opening_balance' => '10.00',
        ]);
        $category = $management->createCategory($actor, [
            'name' => 'Apports',
            'slug' => 'apports',
            'category_type' => 'income',
        ]);
        $payload = [
            'account_id' => (string) $account->getKey(),
            'category_id' => (string) $category->getKey(),
            'amount' => '5.00',
            'occurred_on' => now()->toDateString(),
            'idempotency_key' => 'treasury-idempotency-001',
        ];

        $service = app(TreasuryTransactionPostingService::class);
        $first = $service->postIncome($actor, $payload);
        $retry = $service->postIncome($actor, $payload);

        $this->assertSame($first->getKey(), $retry->getKey());
        $this->assertDatabaseCount('treasury_transactions', 2);
        $this->assertSame('15.00', $account->fresh()->current_balance);
    }

    private function userWithRole(string $roleSlug, string $cooperativeId): User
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

    public function test_non_cooperative_admin_cannot_manage_treasury(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $user = $this->userWithRole('user', (string) $cooperative->getKey());

        $this->expectException(AuthorizationException::class);
        app(TreasuryAccountManagementService::class)->createAccount($user, [
            'name' => 'Compte interdit',
            'account_type' => 'cash',
            'opening_balance' => '0.00',
        ]);
    }

    public function test_posted_treasury_transaction_cannot_be_updated_or_deleted(): void
    {
        $cooperativeId = (string) Cooperative::factory()->active()->create()->getKey();
        $transaction = TreasuryTransaction::query()->create([
            'cooperative_id' => $cooperativeId,
            'account_id' => (string) Str::ulid(),
            'transaction_type' => 'income',
            'status' => 'posted',
            'amount' => '90.00',
            'currency' => 'MAD',
            'occurred_on' => now()->toDateString(),
            'balance_before' => '10.00',
            'balance_after' => '100.00',
            'posted_at' => now(),
        ]);

        try {
            $transaction->description = 'Modification interdite';
            $transaction->save();
            $this->fail('Une opération comptabilisée ne doit pas être modifiable.');
        } catch (LogicException) {
            $this->assertDatabaseHas('treasury_transactions', [
                'id' => $transaction->getKey(),
                'amount' => '90.00',
                'description' => null,
            ]);
        }

        $this->expectException(LogicException::class);
        $transaction->delete();
    }
}
