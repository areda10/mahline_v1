<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\PcscBalanceSheetMappingRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class PcscBalanceSheetMappingRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function chart(): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-BS-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('d', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['2310', '1010', '4410', '6111', '7111'] as $code) {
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

        return $chart->fresh();
    }

    private function mappings(): array
    {
        return [
            ['account_code' => '1010', 'group' => 'equity'],
            ['account_code' => '2310', 'group' => 'assets'],
            ['account_code' => '4410', 'group' => 'liabilities'],
        ];
    }

    private function draft(AccountingChartVersion $chart, string $code = 'BS-MAP-1'): mixed
    {
        return app(PcscBalanceSheetMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            $code,
            'Mapping Bilan PCSC',
            $this->mappings(),
            null,
            'Annexe PCSC revue',
            str_repeat('e', 64),
        );
    }

    public function test_creates_and_approves_complete_mapping_bound_to_chart_version(): void
    {
        $chart = $this->chart();
        $registry = app(PcscBalanceSheetMappingRegistry::class);
        $draft = $this->draft($chart);

        self::assertSame('draft', $draft->status);
        self::assertCount(3, $draft->mappings);

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Validation comptable signée');

        self::assertSame('approved', $approved->status);
        self::assertTrue($approved->isApproved());
        self::assertSame([
            'mapping_version' => 'BS-MAP-1',
            'chart_version_id' => (string) $chart->getKey(),
            'account_mappings' => $this->mappings(),
        ], $registry->resolveApproved((string) $draft->getKey(), (string) $chart->getKey()));
    }

    public function test_refuses_approval_when_any_postable_class_one_to_five_account_is_unmapped(): void
    {
        $chart = $this->chart();
        $draft = app(PcscBalanceSheetMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'BS-INCOMPLETE',
            'Mapping incomplet',
            [
                ['account_code' => '2310', 'group' => 'assets'],
                ['account_code' => '1010', 'group' => 'equity'],
            ],
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Balance-sheet mapping is incomplete for postable class 1-5 accounts: 4410.');

        app(PcscBalanceSheetMappingRegistry::class)->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');
    }

    public function test_rejects_mapping_outside_chart_or_wrong_account_class(): void
    {
        $chart = $this->chart();

        try {
            app(PcscBalanceSheetMappingRegistry::class)->createDraft(
                (string) $chart->getKey(),
                'BS-OUTSIDE',
                'Mapping hors plan',
                [
                    ['account_code' => '2319', 'group' => 'assets'],
                    ['account_code' => '1010', 'group' => 'equity'],
                    ['account_code' => '4410', 'group' => 'liabilities'],
                ],
            );
            self::fail('An account outside the chart must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('2319', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        app(PcscBalanceSheetMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'BS-WRONG-CLASS',
            'Mapping mauvaise classe',
            [
                ['account_code' => '6111', 'group' => 'assets'],
                ['account_code' => '1010', 'group' => 'equity'],
                ['account_code' => '4410', 'group' => 'liabilities'],
            ],
        );
    }

    public function test_rejects_duplicate_account_mappings(): void
    {
        $chart = $this->chart();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate balance-sheet mapping for account 2310.');

        app(PcscBalanceSheetMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'BS-DUPLICATE',
            'Mapping doublon',
            [
                ['account_code' => '2310', 'group' => 'assets'],
                ['account_code' => '2310', 'group' => 'equity'],
            ],
        );
    }

    public function test_approved_mapping_is_immutable_and_cannot_be_resolved_for_another_chart(): void
    {
        $chart = $this->chart();
        $registry = app(PcscBalanceSheetMappingRegistry::class);
        $draft = $this->draft($chart, 'BS-LOCKED');
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');

        try {
            $approved->title = 'Modification interdite';
            $approved->save();
            self::fail('Approved mapping set must reject update.');
        } catch (LogicException $exception) {
            self::assertSame('An approved balance-sheet mapping version is immutable.', $exception->getMessage());
        }

        try {
            $mapping = $approved->mappings->firstWhere('account_code', '2310');
            self::assertNotNull($mapping);
            self::assertSame('assets', $mapping->group);

            $mapping->group = 'equity';
            $mapping->save();
            self::fail('Approved mapping row must reject update.');
        } catch (LogicException $exception) {
            self::assertSame('Mappings belonging to an approved balance-sheet version are immutable.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $registry->getApproved((string) $draft->getKey(), '01J00000000000000000000000');
    }

    public function test_approved_mapping_set_and_rows_cannot_be_deleted_through_eloquent(): void
    {
        $chart = $this->chart();
        $registry = app(PcscBalanceSheetMappingRegistry::class);
        $draft = $this->draft($chart, 'BS-DELETE-LOCK');
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');

        try {
            $approved->delete();
            self::fail('Approved mapping set must reject deletion.');
        } catch (LogicException $exception) {
            self::assertSame('An approved balance-sheet mapping version cannot be deleted.', $exception->getMessage());
        }

        $mapping = $approved->mappings->first();
        $this->expectException(LogicException::class);
        $mapping->delete();
    }

    public function test_only_draft_mapping_can_be_replaced(): void
    {
        $chart = $this->chart();
        $registry = app(PcscBalanceSheetMappingRegistry::class);
        $draft = $this->draft($chart, 'BS-REPLACE');

        $replacement = [
            ['account_code' => '2310', 'group' => 'assets'],
            ['account_code' => '1010', 'group' => 'equity'],
            ['account_code' => '4410', 'group' => 'liabilities'],
        ];
        $updated = $registry->replaceDraftMappings((string) $draft->getKey(), $replacement);
        self::assertCount(3, $updated->mappings);
    }
}
