<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class AccountingPeriodServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_opens_non_overlapping_period_for_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');

        $this->assertSame('open', $period->status);
        $this->assertDatabaseHas('accounting_periods', ['id' => $period->getKey(), 'period_code' => 'FY2026']);
    }

    public function test_rejects_overlapping_periods_for_same_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');

        $this->expectException(LogicException::class);
        $service->open((string) $cooperative->getKey(), 'H2-2026', '2026-07-01', '2026-12-31');
    }

    public function test_rejects_impossible_calendar_date(): void
    {
        $cooperative = Cooperative::factory()->active()->create();

        $this->expectException(InvalidArgumentException::class);
        app(AccountingPeriodService::class)->open((string) $cooperative->getKey(), 'FY2026', '2026-02-30', '2026-12-31');
    }

    public function test_rejects_invalid_date_range(): void
    {
        $cooperative = Cooperative::factory()->active()->create();

        $this->expectException(InvalidArgumentException::class);
        app(AccountingPeriodService::class)->open((string) $cooperative->getKey(), 'INVALID', '2026-12-31', '2026-01-01');
    }

    public function test_closed_period_blocks_posting_date(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $service->close((string) $period->getKey());

        $this->expectException(LogicException::class);
        $service->assertOpenFor((string) $cooperative->getKey(), '2026-12-17');
    }

    public function test_closing_period_records_actor_timestamp_and_note(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $closed = $service->close((string) $period->getKey(), null, 'Clôture annuelle validée');

        $this->assertSame('closed', $closed->status);
        $this->assertNotNull($closed->closed_at);
        $this->assertSame('Clôture annuelle validée', $closed->closure_note);
    }

    public function test_period_cannot_be_closed_while_draft_entries_remain(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );

        DB::table('accounting_journal_entries')->insert([
            'id' => (string) Str::ulid(),
            'cooperative_id' => $cooperative->getKey(),
            'journal_code' => 'OD',
            'entry_number' => 'OD-000001',
            'accounting_date' => '2026-06-15',
            'status' => 'draft',
            'currency' => 'MAD',
            'idempotency_key' => 'period-draft-blocker',
            'payload_hash' => str_repeat('c', 64),
            'total_debit' => '10.00',
            'total_credit' => '10.00',
            'posted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('draft journal entries remain');
        app(AccountingPeriodService::class)->close((string) $period->getKey());
    }

    public function test_rejects_closing_an_already_closed_period(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $service->close((string) $period->getKey());

        $this->expectException(LogicException::class);
        $service->close((string) $period->getKey());
    }

    public function test_period_is_cooperative_scoped(): void
    {
        $coopA = Cooperative::factory()->active()->create();
        $coopB = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $service->open((string) $coopA->getKey(), 'FY2026', '2026-01-01', '2026-12-31');

        $this->expectException(LogicException::class);
        $service->assertOpenFor((string) $coopB->getKey(), '2026-12-17');
    }
}
