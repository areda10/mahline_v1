<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\CooperativeAccountingConfigurationService;
use App\Domains\Accounting\Services\JournalEntryPostingService;
use App\Domains\Accounting\Services\PcscSelfFinancingJournalExtractor;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class PcscSelfFinancingJournalExtractorTest extends TestCase
{
    use RefreshDatabase;

    private function configureAccounting(): array
    {
        $cooperative = Cooperative::factory()->active()->create();
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-CAF-EXTRACT-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('d', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['1111', '7512', '5161', '6511', '7511'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $code,
                'label_official_fr' => 'Compte '.$code,
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('d', 64),
            ]);
        }
        $chart->update(['status' => 'published']);

        $cooperativeId = (string) $cooperative->getKey();
        app(AccountingPeriodService::class)->open($cooperativeId, 'FY2026', '2026-01-01', '2026-12-31');
        app(CooperativeAccountingConfigurationService::class)->configure($cooperativeId, 'normal', (string) $chart->getKey());
        app(AccountingJournalConfigurationService::class)->create($cooperativeId, [
            'code' => 'OD',
            'label' => 'Opérations diverses',
            'type' => 'miscellaneous',
            'numbering_prefix' => 'OD',
        ]);

        return [$cooperativeId, $chart];
    }

    private function postJournalEntry(string $cooperativeId, string $key, string $account, string $debit, string $credit, string $counterpartDebit, string $counterpartCredit, string $category): void
    {
        app(JournalEntryPostingService::class)->post([
            'cooperative_id' => $cooperativeId,
            'journal_code' => 'OD',
            'accounting_date' => '2026-12-17',
            'idempotency_key' => $key,
            'description' => 'Composante CAF de test',
            'lines' => [
                ['account_code' => $account, 'debit' => $debit, 'credit' => $credit, 'operation_category_code' => $category],
                ['account_code' => '5161', 'debit' => $counterpartDebit, 'credit' => $counterpartCredit],
            ],
        ]);
    }

    private function mappings(): array
    {
        return [
            ['account_code' => '7512', 'operation_category_code' => 'D', 'component_code' => 'DISPOSAL_PROCEEDS', 'amount_side' => 'credit', 'label' => 'Produits de cession'],
            ['account_code' => '6511', 'operation_category_code' => 'A', 'component_code' => 'ELIGIBLE_DOTATIONS', 'amount_side' => 'debit', 'label' => 'Dotations éligibles'],
            ['account_code' => '7511', 'operation_category_code' => 'B', 'component_code' => 'ELIGIBLE_REVERSALS', 'amount_side' => 'credit', 'label' => 'Reprises éligibles'],
            ['account_code' => '1111', 'operation_category_code' => 'C', 'component_code' => 'DISTRIBUTIONS_AND_WITHDRAWALS', 'amount_side' => 'debit', 'label' => 'Distributions et retraits'],
        ];
    }

    public function test_extracts_only_posted_mapped_caf_components_with_audit_details(): void
    {
        [$cooperativeId, $chart] = $this->configureAccounting();
        $this->postJournalEntry($cooperativeId, 'caf-disposal-001', '7512', '0.00', '50.00', '50.00', '0.00', 'D');
        $this->postJournalEntry($cooperativeId, 'caf-dotation-001', '6511', '120.00', '0.00', '0.00', '120.00', 'A');
        $this->postJournalEntry($cooperativeId, 'caf-reversal-001', '7511', '0.00', '30.00', '30.00', '0.00', 'B');
        $this->postJournalEntry($cooperativeId, 'caf-distribution-001', '1111', '10.00', '0.00', '0.00', '10.00', 'C');

        $result = app(PcscSelfFinancingJournalExtractor::class)->extract(
            $cooperativeId,
            '2026-01-01',
            '2026-12-31',
            'MAD',
            (string) $chart->getKey(),
            'CAF-MAP-1',
            $this->mappings(),
        );

        self::assertSame('50.00', $result['totals']['DISPOSAL_PROCEEDS']);
        self::assertSame('120.00', $result['totals']['ELIGIBLE_DOTATIONS']);
        self::assertSame('30.00', $result['totals']['ELIGIBLE_REVERSALS']);
        self::assertSame('10.00', $result['totals']['DISTRIBUTIONS_AND_WITHDRAWALS']);
        self::assertSame('0.00', $result['totals']['INVESTMENT_SUBSIDY_REVERSALS']);
        self::assertCount(4, $result['details']);
        self::assertSame('CAF-MAP-1', $result['mapping_version']);
        self::assertSame((string) $chart->getKey(), $result['chart_version_id']);
    }

    public function test_rejects_a_mapped_movement_posted_on_the_opposite_side(): void
    {
        [$cooperativeId, $chart] = $this->configureAccounting();
        $this->postJournalEntry($cooperativeId, 'caf-wrong-side-001', '6511', '0.00', '5.00', '5.00', '0.00', 'A');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('opposite side');

        app(PcscSelfFinancingJournalExtractor::class)->extract(
            $cooperativeId,
            '2026-01-01',
            '2026-12-31',
            'MAD',
            (string) $chart->getKey(),
            'CAF-MAP-1',
            $this->mappings(),
        );
    }

    public function test_rejects_mappings_with_duplicate_account_and_operation_pair(): void
    {
        $mappings = $this->mappings();
        $mappings[] = $mappings[0];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('duplicate account and operation');

        app(PcscSelfFinancingJournalExtractor::class)->extract(
            'coop',
            '2026-01-01',
            '2026-12-31',
            'MAD',
            'chart',
            'CAF-MAP-1',
            $mappings,
        );
    }

    public function test_rejects_empty_mapping_sets(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('non-empty list');

        app(PcscSelfFinancingJournalExtractor::class)->extract(
            'coop',
            '2026-01-01',
            '2026-12-31',
            'MAD',
            'chart',
            'CAF-MAP-1',
            [],
        );
    }

    public function test_rejects_mapping_accounts_outside_pcsc_eligible_classes(): void
    {
        $mappings = $this->mappings();
        $mappings[0]['account_code'] = '5161';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('invalid approved mapping');

        app(PcscSelfFinancingJournalExtractor::class)->extract(
            'coop',
            '2026-01-01',
            '2026-12-31',
            'MAD',
            'chart',
            'CAF-MAP-1',
            $mappings,
        );
    }
}
