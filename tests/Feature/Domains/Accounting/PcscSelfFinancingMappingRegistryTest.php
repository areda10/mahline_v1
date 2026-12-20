<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\PcscSelfFinancingMappingRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class PcscSelfFinancingMappingRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function chart(): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-CAF-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC source de test',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['1111', '2811', '6511', '7511'] as $code) {
            AccountingChartAccount::query()->create([
                'chart_version_id' => $chart->getKey(),
                'code' => $code,
                'label_official_fr' => 'Compte '.$code,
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
            [
                'account_code' => '6511',
                'operation_category_code' => 'A',
                'component_code' => 'ELIGIBLE_DOTATIONS',
                'amount_side' => 'debit',
                'label' => 'Dotations éligibles',
            ],
            [
                'account_code' => '7511',
                'operation_category_code' => 'B',
                'component_code' => 'ELIGIBLE_REVERSALS',
                'amount_side' => 'credit',
                'label' => 'Reprises éligibles',
            ],
            [
                'account_code' => '1111',
                'operation_category_code' => 'C',
                'component_code' => 'DISTRIBUTIONS_AND_WITHDRAWALS',
                'amount_side' => 'debit',
                'label' => 'Distributions et retraits',
            ],
        ];
    }

    public function test_creates_and_approves_versioned_caf_mapping_for_published_chart(): void
    {
        $chart = $this->chart();
        $registry = app(PcscSelfFinancingMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'CAF-MAP-1',
            'Mapping CAF PCSC',
            $this->mappings(),
            null,
            'Référentiel CAF contrôlé',
            str_repeat('b', 64),
        );

        self::assertSame('draft', $draft->status);
        self::assertCount(3, $draft->mappings);

        $approved = $registry->approve(
            (string) $draft->getKey(),
            (string) Str::ulid(),
            'Validation comptable signée',
        );

        self::assertTrue($approved->isApproved());
        self::assertSame([
            'mapping_version' => 'CAF-MAP-1',
            'chart_version_id' => (string) $chart->getKey(),
            'accounting_model' => 'normal',
            'mappings' => [
                [
                    'account_code' => '1111',
                    'operation_category_code' => 'C',
                    'component_code' => 'DISTRIBUTIONS_AND_WITHDRAWALS',
                    'amount_side' => 'debit',
                    'label' => 'Distributions et retraits',
                ],
                [
                    'account_code' => '6511',
                    'operation_category_code' => 'A',
                    'component_code' => 'ELIGIBLE_DOTATIONS',
                    'amount_side' => 'debit',
                    'label' => 'Dotations éligibles',
                ],
                [
                    'account_code' => '7511',
                    'operation_category_code' => 'B',
                    'component_code' => 'ELIGIBLE_REVERSALS',
                    'amount_side' => 'credit',
                    'label' => 'Reprises éligibles',
                ],
            ],
        ], $registry->resolveApproved((string) $draft->getKey(), (string) $chart->getKey()));
    }

    public function test_rejects_unknown_caf_component(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[0]['component_code'] = 'UNKNOWN_COMPONENT';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Each PCSC self-financing mapping must identify a valid account');

        app(PcscSelfFinancingMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'CAF-BAD-COMPONENT',
            'Composant inconnu',
            $mappings,
        );
    }

    public function test_rejects_duplicate_account_and_operation_category(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[] = $mappings[0];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate PCSC self-financing mapping');

        app(PcscSelfFinancingMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'CAF-DUP',
            'Mapping doublonné',
            $mappings,
        );
    }

    public function test_approved_caf_mapping_is_immutable(): void
    {
        $chart = $this->chart();
        $registry = app(PcscSelfFinancingMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'CAF-LOCK',
            'Mapping immuable',
            $this->mappings(),
        );
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');

        try {
            $approved->title = 'Modification interdite';
            $approved->save();
            self::fail('An approved PCSC self-financing mapping set must reject updates.');
        } catch (LogicException $exception) {
            self::assertSame('An approved PCSC self-financing mapping version is immutable.', $exception->getMessage());
        }

        try {
            $row = $approved->mappings->first();
            self::assertNotNull($row);
            $row->label = 'Modification interdite';
            $row->save();
            self::fail('An approved PCSC self-financing mapping row must reject updates.');
        } catch (LogicException $exception) {
            self::assertSame('Mappings belonging to an approved PCSC self-financing version are immutable.', $exception->getMessage());
        }
    }
}
