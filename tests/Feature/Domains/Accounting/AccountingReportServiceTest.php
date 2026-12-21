<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\AccountingReportService;
use App\Domains\Accounting\Services\AccountingTrialBalanceProvider;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Accounting\Services\JournalEntryReversalService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class AccountingReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function configureChart(string $cooperativeId): void
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-REPORT-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('d', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach ([
            ['code' => '5161', 'label' => 'Banques'],
            ['code' => '7111', 'label' => 'Ventes de marchandises'],
        ] as $item) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $item['code'],
                'label_official_fr' => $item['label'],
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('d', 64),
            ]);
        }

        $chart->update(['status' => 'published']);

        app(AccountingPeriodService::class)->open($cooperativeId, 'FY2026', '2026-01-01', '2026-12-31');
        app(CooperativeAccountingConfigurationService::class)->configure(
            $cooperativeId,
            'normal',
            (string) $chart->getKey(),
        );

        app(AccountingJournalConfigurationService::class)->create($cooperativeId, [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
        ]);
    }

    private function payload(string $cooperativeId, string $key, string $date, string $amount = '100.00'): array
    {
        return [
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => $date,
            'idempotency_key' => $key,
            'description' => 'Mouvement de test',
            'lines' => [
                ['account_code' => '5161', 'debit' => $amount, 'credit' => '0.00'],
                ['account_code' => '7111', 'debit' => '0.00', 'credit' => $amount],
            ],
        ];
    }

    public function test_trial_balance_provider_contract_is_bound_to_the_report_service(): void
    {
        $this->assertInstanceOf(
            AccountingReportService::class,
            app(AccountingTrialBalanceProvider::class),
        );
    }

    public function test_general_ledger_includes_opening_balance_and_posted_reversal_lines(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $this->configureChart($cooperativeId);

        $posting = app(JournalEntryPostingService::class);
        $posting->post($this->payload($cooperativeId, 'report-opening', '2026-01-05', '50.00'));
        $posting->post($this->payload($cooperativeId, 'report-current', '2026-12-17', '100.00'));
        app(JournalEntryReversalService::class)->reverse(
            (string) JournalEntry::query()
                ->where('idempotency_key', 'report-current')
                ->value('id'),
            '2026-12-18',
            'report-reversal',
        );

        $ledger = app(AccountingReportService::class)->generalLedger(
            $cooperativeId,
            '5161',
            '2026-12-01',
            '2026-12-31',
        );

        $this->assertSame('50.00', $ledger['opening_balance']);
        $this->assertSame('100.00', $ledger['total_debit']);
        $this->assertSame('100.00', $ledger['total_credit']);
        $this->assertSame('50.00', $ledger['closing_balance']);
        $this->assertSame('debit', $ledger['closing_side']);
        $this->assertCount(2, $ledger['lines']);
        $this->assertNotNull($ledger['lines'][1]['reversal_of_entry_id']);
    }

    public function test_general_ledger_pagination_preserves_running_and_closing_balances(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $this->configureChart($cooperativeId);

        $posting = app(JournalEntryPostingService::class);
        $posting->post($this->payload($cooperativeId, 'ledger-page-one', '2026-12-10', '100.00'));
        $posting->post($this->payload($cooperativeId, 'ledger-page-two', '2026-12-11', '100.00'));

        $reports = app(AccountingReportService::class);
        $firstPage = $reports->generalLedger(
            $cooperativeId, '5161', '2026-12-01', '2026-12-31', null, null, 'MAD', 1, 1,
        );
        $secondPage = $reports->generalLedger(
            $cooperativeId, '5161', '2026-12-01', '2026-12-31', null, null, 'MAD', 2, 1,
        );

        $this->assertCount(1, $firstPage['lines']);
        $this->assertCount(1, $secondPage['lines']);
        $this->assertSame('100.00', $firstPage['lines'][0]['running_balance']);
        $this->assertSame('0.00', $firstPage['page_opening_balance']);
        $this->assertSame('zero', $firstPage['page_opening_side']);
        $this->assertSame('200.00', $secondPage['lines'][0]['running_balance']);
        $this->assertSame('0.00', $secondPage['opening_balance']);
        $this->assertSame('100.00', $secondPage['page_opening_balance']);
        $this->assertSame('debit', $secondPage['page_opening_side']);
        $this->assertSame('200.00', $secondPage['closing_balance']);
        $this->assertSame('200.00', $secondPage['total_debit']);
        $this->assertSame(2, $secondPage['pagination']['total']);
        $this->assertSame(2, $secondPage['pagination']['last_page']);
    }

    public function test_trial_balance_reconciles_opening_movements_and_closing_balances(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $this->configureChart($cooperativeId);

        $posting = app(JournalEntryPostingService::class);
        $posting->post($this->payload($cooperativeId, 'tb-opening', '2026-01-05', '50.00'));
        $offset = $this->payload($cooperativeId, 'tb-opening-offset', '2026-01-06', '20.00');
        $offset['lines'] = [
            ['account_code' => '5161', 'debit' => '0.00', 'credit' => '20.00'],
            ['account_code' => '7111', 'debit' => '20.00', 'credit' => '0.00'],
        ];
        $posting->post($offset);
        $posting->post($this->payload($cooperativeId, 'tb-current', '2026-12-17', '100.00'));

        $trialBalance = app(AccountingReportService::class)->trialBalance(
            $cooperativeId,
            '2026-12-01',
            '2026-12-31',
        );

        $this->assertCount(2, $trialBalance['accounts']);
        $this->assertSame('30.00', $trialBalance['totals']['opening_debit']);
        $this->assertSame('30.00', $trialBalance['totals']['opening_credit']);
        $this->assertSame('100.00', $trialBalance['totals']['period_debit']);
        $this->assertSame('100.00', $trialBalance['totals']['period_credit']);
        $this->assertSame('130.00', $trialBalance['totals']['closing_debit']);
        $this->assertSame('130.00', $trialBalance['totals']['closing_credit']);
        $this->assertTrue($trialBalance['is_opening_balanced']);
        $this->assertTrue($trialBalance['is_period_balanced']);
        $this->assertTrue($trialBalance['is_closing_balanced']);
    }

    public function test_trial_balance_keeps_accounts_separated_when_chart_version_changes(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $this->configureChart($cooperativeId);

        $posting = app(JournalEntryPostingService::class);
        $posting->post($this->payload($cooperativeId, 'chart-v1-movement', '2026-12-10', '100.00'));

        $secondChart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-REPORT-V2-'.uniqid(),
            'title' => 'PCSC modèle normal — version 2',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source v2',
            'source_sha256' => str_repeat('e', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach ([
            ['code' => '5161', 'label' => 'Banques — version 2'],
            ['code' => '7111', 'label' => 'Ventes — version 2'],
        ] as $item) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $secondChart->getKey(),
                'code' => $item['code'],
                'label_official_fr' => $item['label'],
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('e', 64),
            ]);
        }

        $secondChart->update(['status' => 'published']);
        app(CooperativeAccountingConfigurationService::class)->configure(
            $cooperativeId,
            'normal',
            (string) $secondChart->getKey(),
        );
        $posting->post($this->payload($cooperativeId, 'chart-v2-movement', '2026-12-20', '50.00'));

        // A report ending before the second chart version's first posting must
        // retain the account label from the chart version effective at that date.
        $historicalLedger = app(AccountingReportService::class)->generalLedger(
            $cooperativeId,
            '5161',
            '2026-12-01',
            '2026-12-15',
        );
        $this->assertSame('Banques', $historicalLedger['account_label_fr']);
        $this->assertSame('100.00', $historicalLedger['total_debit']);

        $trialBalance = app(AccountingReportService::class)->trialBalance(
            $cooperativeId,
            '2026-12-01',
            '2026-12-31',
        );

        $this->assertCount(4, $trialBalance['accounts']);
        $this->assertCount(2, collect($trialBalance['accounts'])->pluck('chart_version_id')->unique());
        $this->assertSame(
            ['Banques', 'Banques — version 2'],
            collect($trialBalance['accounts'])
                ->where('account_code', '5161')
                ->pluck('account_label_fr')
                ->sort()
                ->values()
                ->all(),
        );
        $this->assertSame('150.00', $trialBalance['totals']['period_debit']);
        $this->assertSame('150.00', $trialBalance['totals']['period_credit']);
    }

    public function test_general_ledger_reconciles_with_trial_balance_for_the_same_account_and_period(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $this->configureChart($cooperativeId);

        $posting = app(JournalEntryPostingService::class);
        $posting->post($this->payload($cooperativeId, 'reconcile-opening', '2026-01-05', '50.00'));
        $posting->post($this->payload($cooperativeId, 'reconcile-period', '2026-12-17', '100.00'));

        $reports = app(AccountingReportService::class);
        $ledger = $reports->generalLedger(
            $cooperativeId,
            '5161',
            '2026-12-01',
            '2026-12-31',
        );
        // Use the complete trial balance for global debit/credit totals.
        // Filtering to account 5161 alone correctly excludes its 7111 counterpart.
        $trialBalance = $reports->trialBalance(
            $cooperativeId,
            '2026-12-01',
            '2026-12-31',
        );

        $this->assertCount(2, $trialBalance['accounts']);
        $account = collect($trialBalance['accounts'])->firstWhere('account_code', '5161');
        $this->assertNotNull($account);

        $this->assertSame($ledger['opening_balance'], $account['opening_debit']);
        $this->assertSame('0.00', $account['opening_credit']);
        $this->assertSame($ledger['total_debit'], $account['period_debit']);
        $this->assertSame($ledger['total_credit'], $account['period_credit']);
        $this->assertSame($ledger['closing_balance'], $account['closing_debit']);
        $this->assertSame('0.00', $account['closing_credit']);
        $this->assertSame('100.00', $trialBalance['totals']['period_debit']);
        $this->assertSame('100.00', $trialBalance['totals']['period_credit']);
    }

    public function test_reports_are_isolated_by_cooperative(): void
    {
        $owner = Cooperative::factory()->active()->create();
        $other = Cooperative::factory()->active()->create();
        $this->configureChart((string) $owner->getKey());
        app(JournalEntryPostingService::class)->post(
            $this->payload((string) $owner->getKey(), 'owner-only-report', '2026-12-17'),
        );

        $report = app(AccountingReportService::class)->trialBalance(
            (string) $other->getKey(),
            '2026-12-01',
            '2026-12-31',
        );

        $this->assertSame([], $report['accounts']);
        $this->assertSame('0.00', $report['totals']['period_debit']);
        $this->assertSame('0.00', $report['totals']['period_credit']);
    }

    public function test_accounting_posting_and_reports_reject_non_mad_currencies(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $cooperativeId = (string) $cooperative->getKey();
        $this->configureChart($cooperativeId);

        $posting = app(JournalEntryPostingService::class);
        $posting->post($this->payload($cooperativeId, 'currency-mad-only', '2026-12-17', '100.00'));

        $euroPayload = $this->payload($cooperativeId, 'currency-eur-forbidden', '2026-12-18', '200.00');
        $euroPayload['currency'] = 'EUR';

        try {
            $posting->post($euroPayload);
            $this->fail('Non-MAD journal entries must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('MAD as their only currency', $exception->getMessage());
        }

        $reports = app(AccountingReportService::class);
        $mad = $reports->trialBalance($cooperativeId, '2026-12-01', '2026-12-31');
        $this->assertSame('MAD', $mad['currency']);
        $this->assertSame('100.00', $mad['totals']['period_debit']);

        $this->expectException(InvalidArgumentException::class);
        $reports->trialBalance($cooperativeId, '2026-12-01', '2026-12-31', null, null, 'EUR');
    }

    public function test_rejects_invalid_date_range_and_partial_auxiliary_filter(): void
    {
        $service = app(AccountingReportService::class);

        try {
            $service->trialBalance('cooperative', '2026-12-31', '2026-01-01');
            $this->fail('An inverted date range must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('must not be after', $exception->getMessage());
        }

        try {
            $service->generalLedger('cooperative', '5161', '2026-01-01', '2026-12-31', 'customer');
            $this->fail('An incomplete auxiliary filter must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('provided together', $exception->getMessage());
        }
    }
}
