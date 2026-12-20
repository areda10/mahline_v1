<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\PcscCpcMappingRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class PcscCpcMappingRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function chart(): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-MAP-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach ([
            ['code' => '6111', 'label' => 'Achats'],
            ['code' => '7111', 'label' => 'Ventes'],
        ] as $item) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $item['code'],
                'label_official_fr' => $item['label'],
                'hierarchy_level' => 4,
                'account_kind' => 'compte_principal',
                'is_postable' => true,
                'validation_status' => 'validated',
                'source_hash' => str_repeat('a', 64),
            ]);
        }

        $chart->update(['status' => 'published']);

        return $chart->fresh();
    }

    private function mappings(): array
    {
        return [
            ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
            ['account_code' => '7111', 'rubric' => 'operating_products_71'],
        ];
    }

    public function test_creates_and_approves_a_complete_mapping_bound_to_one_chart_version(): void
    {
        $chart = $this->chart();
        $registry = app(PcscCpcMappingRegistry::class);

        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'PCSC-CPC-1',
            'Mapping CPC validé',
            $this->mappings(),
            null,
            'Annexe PCSC revue',
            str_repeat('b', 64),
        );

        self::assertSame('draft', $draft->status);
        self::assertCount(2, $draft->mappings);

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Validation signée — dossier 2026/01');

        self::assertSame('approved', $approved->status);
        self::assertTrue($approved->isApproved());
        self::assertNotNull($approved->approved_at);

        $resolved = $registry->resolveApproved((string) $draft->getKey(), (string) $chart->getKey());
        self::assertSame('PCSC-CPC-1', $resolved['mapping_version']);
        self::assertSame((string) $chart->getKey(), $resolved['chart_version_id']);
        self::assertSame($this->mappings(), $resolved['account_mappings']);
    }

    public function test_refuses_approval_when_a_postable_class_six_or_seven_account_is_unmapped(): void
    {
        $chart = $this->chart();
        $draft = app(PcscCpcMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'PCSC-CPC-INCOMPLETE',
            'Mapping incomplet',
            [['account_code' => '6111', 'rubric' => 'operating_expenses_61']],
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CPC mapping is incomplete for postable class 6/7 accounts: 7111.');

        app(PcscCpcMappingRegistry::class)->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');
    }

    public function test_rejects_mapping_for_an_account_outside_the_selected_chart(): void
    {
        $chart = $this->chart();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CPC mappings may only reference validated, postable accounts in the selected chart: 6112.');

        app(PcscCpcMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'PCSC-CPC-INVALID',
            'Mapping invalide',
            [
                ['account_code' => '6112', 'rubric' => 'operating_expenses_61'],
                ['account_code' => '7111', 'rubric' => 'operating_products_71'],
            ],
        );
    }

    public function test_refuses_duplicate_account_mappings(): void
    {
        $chart = $this->chart();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate CPC mapping for account 6111.');

        app(PcscCpcMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'PCSC-CPC-DUPLICATE',
            'Mapping doublon',
            [
                ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
                ['account_code' => '6111', 'rubric' => 'operating_expenses_61'],
            ],
        );
    }

    public function test_approved_mapping_is_immutable(): void
    {
        $chart = $this->chart();
        $registry = app(PcscCpcMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'PCSC-CPC-IMMUTABLE',
            'Mapping immuable',
            $this->mappings(),
        );
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only a draft CPC mapping version can be edited.');

        $registry->replaceDraftMappings((string) $draft->getKey(), $this->mappings());
    }

    public function test_approved_mapping_cannot_be_resolved_for_another_chart_version(): void
    {
        $chart = $this->chart();
        $registry = app(PcscCpcMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'PCSC-CPC-SCOPE',
            'Mapping périmètre',
            $this->mappings(),
        );
        $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('An approved CPC mapping for the requested accounting chart version is required.');

        $registry->getApproved((string) $draft->getKey(), '01J00000000000000000000000');
    }
}
