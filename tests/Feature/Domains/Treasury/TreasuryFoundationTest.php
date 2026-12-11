<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Treasury;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Treasury\Models\TreasuryAccount;
use App\Domains\Treasury\Models\TreasuryCategory;
use App\Domains\Treasury\Models\TreasuryTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class TreasuryFoundationTest extends TestCase
{
    use RefreshDatabase;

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
        $this->assertDatabaseHas('treasury_accounts', [
            'id' => $account->getKey(),
            'cooperative_id' => $cooperative->getKey(),
            'currency' => 'MAD',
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
