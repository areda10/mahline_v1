<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\QueryException;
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
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Clôture demandée');
        $service->approveClosure((string) $period->getKey(), (string) Str::ulid());

        $this->expectException(LogicException::class);
        $service->assertOpenFor((string) $cooperative->getKey(), '2026-12-17');
    }

    public function test_closing_period_records_actor_timestamp_and_note(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $requester = (string) Str::ulid();
        $approver = (string) Str::ulid();
        $service->requestClosure((string) $period->getKey(), $requester, 'Clôture annuelle validée');
        $closed = $service->approveClosure((string) $period->getKey(), $approver);

        $this->assertSame('closed', $closed->status);
        $this->assertNotNull($closed->closed_at);
        $this->assertSame('Clôture annuelle validée', $closed->closure_note);
        $this->assertSame($requester, $closed->closure_requested_by);
        $this->assertSame($approver, $closed->closure_approved_by);
        $this->assertNotNull($closed->closure_snapshot);
        $this->assertSame(64, strlen((string) $closed->closure_snapshot_sha256));
        $this->assertTrue($service->verifyClosureSnapshot((string) $period->getKey()));
        $this->assertDatabaseHas('accounting_period_closure_events', ['accounting_period_id' => $period->getKey(), 'event_type' => 'requested']);
        $this->assertDatabaseHas('accounting_period_closure_events', ['accounting_period_id' => $period->getKey(), 'event_type' => 'approved', 'snapshot_sha256' => $closed->closure_snapshot_sha256]);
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
        $this->expectExceptionMessage('1 écriture(s) brouillon restent à traiter.');
        app(AccountingPeriodService::class)->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture');
    }

    public function test_rejects_closing_an_already_closed_period(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture');
        $service->approveClosure((string) $period->getKey(), (string) Str::ulid());

        $this->expectException(LogicException::class);
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Nouvelle demande');
    }

    public function test_requester_cannot_approve_own_closure_and_pending_period_blocks_posting(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $requester = (string) Str::ulid();

        $pending = $service->requestClosure((string) $period->getKey(), $requester, 'Demande de clôture annuelle');
        $this->assertSame('closure_pending', $pending->status);

        try {
            $service->approveClosure((string) $period->getKey(), $requester);
            $this->fail('A requester must not approve their own closure request.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('different user', $exception->getMessage());
        }

        $this->expectException(LogicException::class);
        $service->assertOpenFor((string) $cooperative->getKey(), '2026-06-15');
    }

    public function test_second_actor_can_reject_closure_with_reason_and_period_reopens(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $requester = (string) Str::ulid();
        $reviewer = (string) Str::ulid();

        $service->requestClosure((string) $period->getKey(), $requester, 'Demande de clôture annuelle');
        $rejected = $service->rejectClosure((string) $period->getKey(), $reviewer, 'Pièces justificatives manquantes');

        $this->assertSame('open', $rejected->status);
        $this->assertSame($reviewer, $rejected->closure_rejected_by);
        $this->assertSame('Pièces justificatives manquantes', $rejected->closure_rejection_reason);
        $this->assertSame(2, DB::table('accounting_period_closure_events')->where('accounting_period_id', $period->getKey())->count());
        $this->assertSame('open', $rejected->fresh()->status);
    }

    public function test_closure_event_log_cannot_be_updated_or_deleted_on_mysql(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Append-only database triggers are installed only on MySQL.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture annuelle');
        $eventId = DB::table('accounting_period_closure_events')->where('accounting_period_id', $period->getKey())->value('id');

        try {
            DB::table('accounting_period_closure_events')->where('id', $eventId)->update(['note' => 'altéré']);
            $this->fail('Closure events must reject direct updates.');
        } catch (QueryException) {
            $this->assertDatabaseHas('accounting_period_closure_events', ['id' => $eventId, 'note' => 'Demande de clôture annuelle']);
        }

        $this->expectException(QueryException::class);
        DB::table('accounting_period_closure_events')->where('id', $eventId)->delete();
    }

    public function test_approval_rechecks_preflight_and_keeps_request_pending_when_new_blocker_exists(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture annuelle');

        DB::table('accounting_journal_entries')->insert([
            'id' => (string) Str::ulid(),
            'cooperative_id' => $cooperative->getKey(),
            'journal_code' => 'OD',
            'entry_number' => 'OD-LATE-DRAFT-000001',
            'accounting_date' => '2026-06-15',
            'status' => 'draft',
            'currency' => 'MAD',
            'idempotency_key' => 'period-late-draft-blocker',
            'payload_hash' => str_repeat('e', 64),
            'total_debit' => '10.00',
            'total_credit' => '10.00',
            'posted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $service->approveClosure((string) $period->getKey(), (string) Str::ulid());
    }

    public function test_accounting_period_identity_and_date_range_are_immutable(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );

        $period->period_code = 'FY2027';

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Accounting period identity and date range are immutable after creation.');
        $period->save();
    }

    public function test_pending_closure_request_metadata_is_immutable(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture annuelle');

        $period = $period->fresh();
        $period->closure_note = 'Demande altérée';

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A pending closure request and its original requester metadata are immutable.');
        $period->save();
    }

    public function test_mysql_rejects_direct_changes_to_period_identity_and_pending_request_metadata(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Accounting period database guards are installed only on MySQL.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );

        try {
            DB::table('accounting_periods')->where('id', $period->getKey())->update(['period_code' => 'FY2027']);
            $this->fail('Accounting period identity must be immutable.');
        } catch (QueryException) {
            $this->assertDatabaseHas('accounting_periods', ['id' => $period->getKey(), 'period_code' => 'FY2026']);
        }

        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture annuelle');

        $this->expectException(QueryException::class);
        DB::table('accounting_periods')
            ->where('id', $period->getKey())
            ->update(['closure_note' => 'Demande altérée']);
    }

    public function test_open_period_cannot_be_closed_without_an_approved_closure_snapshot(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );

        $period->status = 'closed';

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Invalid accounting period status transition.');
        $period->save();
    }

    public function test_mysql_rejects_direct_closure_without_approval_metadata(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Database transition triggers are installed only on MySQL.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $period = app(AccountingPeriodService::class)->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );

        $this->expectException(QueryException::class);
        DB::table('accounting_periods')
            ->where('id', $period->getKey())
            ->update(['status' => 'closed']);
    }

    public function test_pending_period_cannot_be_reopened_without_a_distinct_rejection(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );
        $requester = (string) Str::ulid();
        $service->requestClosure((string) $period->getKey(), $requester, 'Demande de clôture annuelle');

        $period = $period->fresh();
        $period->status = 'open';

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Reopening a pending accounting period requires a distinct reviewer and rejection reason.');
        $period->save();
    }

    public function test_closed_period_is_immutable_through_the_model(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture annuelle');
        $closed = $service->approveClosure((string) $period->getKey(), (string) Str::ulid());

        try {
            $closed->closure_note = 'Modification interdite';
            $closed->save();
            $this->fail('A closed accounting period must reject model updates.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        $this->expectException(LogicException::class);
        $closed->delete();
    }

    public function test_snapshot_verification_detects_stored_snapshot_tampering(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->markTestSkipped('MySQL JSON storage and closed-period triggers prevent direct tampering.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $service = app(AccountingPeriodService::class);
        $period = $service->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');
        $service->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Demande de clôture annuelle');
        $closed = $service->approveClosure((string) $period->getKey(), (string) Str::ulid());
        $snapshot = $closed->closure_snapshot;
        $snapshot['period']['code'] = 'TAMPERED';
        DB::table('accounting_periods')->where('id', $period->getKey())->update([
            'closure_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
        ]);

        $this->assertFalse($service->verifyClosureSnapshot((string) $period->getKey()));
    }

    public function test_preclose_reports_drafts_without_mutating_the_open_period(): void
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
            'idempotency_key' => 'period-preflight-draft',
            'payload_hash' => str_repeat('d', 64),
            'total_debit' => '10.00',
            'total_credit' => '10.00',
            'posted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $preflight = app(AccountingPeriodService::class)->preClose((string) $period->getKey());

        $this->assertFalse($preflight['ready']);
        $this->assertSame(1, $preflight['draft_entries_count']);
        $this->assertContains('1 écriture(s) brouillon restent à traiter.', $preflight['blockers']);
        $this->assertSame('open', $period->fresh()->status);
        $this->assertNull($period->fresh()->closed_at);
    }

    public function test_preclose_checks_posted_totals_in_mad(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $periodService = app(AccountingPeriodService::class);
        $period = $periodService->open(
            (string) $cooperative->getKey(),
            'FY2026',
            '2026-01-01',
            '2026-12-31',
        );

        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-CLOSE-'.strtoupper(bin2hex(random_bytes(4))),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach ([
            ['code' => '5161', 'label' => 'Banques'],
            ['code' => '7111', 'label' => 'Ventes de marchandises'],
        ] as $account) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $account['code'],
                'label_official_fr' => $account['label'],
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'is_collective' => false,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('a', 64),
            ]);
        }

        $chart->update(['status' => 'published']);
        app(CooperativeAccountingConfigurationService::class)->configure(
            (string) $cooperative->getKey(),
            'normal',
            (string) $chart->getKey(),
        );
        app(AccountingJournalConfigurationService::class)->create((string) $cooperative->getKey(), [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
            'numbering_prefix' => 'OD',
        ]);

        app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'currency' => 'MAD',
            'idempotency_key' => 'period-preflight-mad-posted',
            'description' => 'Écriture MAD de contrôle de clôture',
            'lines' => [
                ['account_code' => '5161', 'debit' => '100.00', 'credit' => '0.00'],
                ['account_code' => '7111', 'debit' => '0.00', 'credit' => '100.00'],
            ],
        ]);

        $preflight = $periodService->preClose((string) $period->getKey());

        $this->assertTrue($preflight['ready']);
        $this->assertSame(0, $preflight['draft_entries_count']);
        $this->assertSame(1, $preflight['posted_entries_count']);
        $this->assertSame(0, $preflight['invalid_posted_entries_count']);
        $this->assertCount(1, $preflight['currency_totals']);
        $this->assertSame('MAD', $preflight['currency_totals'][0]['currency']);
        $this->assertSame('100.00', $preflight['currency_totals'][0]['debit']);
        $this->assertSame('100.00', $preflight['currency_totals'][0]['credit']);
        $this->assertTrue($preflight['currency_totals'][0]['balanced']);
        $this->assertSame([], $preflight['blockers']);

        $periodService->requestClosure((string) $period->getKey(), (string) Str::ulid(), 'Clôture annuelle après contrôle');
        $closed = $periodService->approveClosure((string) $period->getKey(), (string) Str::ulid());
        $this->assertCount(1, $closed->closure_snapshot['entries']);
        $this->assertCount(2, $closed->closure_snapshot['entries'][0]['lines']);
        $this->assertTrue($periodService->verifyClosureSnapshot((string) $period->getKey()));
    }

    public function test_preclose_detects_missing_lines_on_a_legacy_posted_entry(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->markTestSkipped('MySQL posted-entry triggers prevent direct line corruption.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $periodService = app(AccountingPeriodService::class);
        $period = $periodService->open((string) $cooperative->getKey(), 'FY2026', '2026-01-01', '2026-12-31');

        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-LINE-CHECK-'.strtoupper(bin2hex(random_bytes(4))),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('b', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach ([['code' => '5161', 'label' => 'Banques'], ['code' => '7111', 'label' => 'Ventes']] as $account) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $account['code'],
                'label_official_fr' => $account['label'],
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'is_collective' => false,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('b', 64),
            ]);
        }

        $chart->update(['status' => 'published']);
        app(CooperativeAccountingConfigurationService::class)->configure((string) $cooperative->getKey(), 'normal', (string) $chart->getKey());
        app(AccountingJournalConfigurationService::class)->create((string) $cooperative->getKey(), [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
            'numbering_prefix' => 'OD',
        ]);

        $entry = app(JournalEntryPostingService::class)->post([
            'cooperative_id' => (string) $cooperative->getKey(),
            'journal_code' => 'OD',
            'accounting_date' => '2026-06-15',
            'currency' => 'MAD',
            'idempotency_key' => 'period-missing-line',
            'description' => 'Écriture de contrôle des lignes',
            'lines' => [
                ['account_code' => '5161', 'debit' => '100.00', 'credit' => '0.00'],
                ['account_code' => '7111', 'debit' => '0.00', 'credit' => '100.00'],
            ],
        ]);

        DB::table('accounting_journal_lines')
            ->where('journal_entry_id', $entry->getKey())
            ->where('line_number', 2)
            ->delete();

        $preflight = $periodService->preClose((string) $period->getKey());
        $this->assertFalse($preflight['ready']);
        $this->assertSame(1, $preflight['invalid_posted_entries_count']);
        $this->assertStringContainsString('lignes absentes', implode(' ', $preflight['blockers']));
    }

    public function test_preclose_blocks_periods_containing_non_mad_legacy_entries(): void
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
            'entry_number' => 'OD-LEGACY-000001',
            'accounting_date' => '2026-06-15',
            'status' => 'draft',
            'currency' => 'EUR',
            'idempotency_key' => 'period-preflight-legacy-eur',
            'payload_hash' => str_repeat('f', 64),
            'total_debit' => '10.00',
            'total_credit' => '10.00',
            'posted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $preflight = app(AccountingPeriodService::class)->preClose((string) $period->getKey());

        $this->assertFalse($preflight['ready']);
        $this->assertSame(['MAD'], array_column($preflight['currency_totals'], 'currency'));
        $this->assertStringContainsString('MAD uniquement', implode(' ', $preflight['blockers']));
        $this->assertSame('open', $period->fresh()->status);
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
