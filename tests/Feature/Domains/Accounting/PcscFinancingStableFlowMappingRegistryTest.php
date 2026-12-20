<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\PcscFinancingStableFlowMappingRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class PcscFinancingStableFlowMappingRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function chart(): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-FLOW-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC source de test',
            'source_sha256' => str_repeat('a', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['1010', '2310', '6111', '7111', '3111'] as $code) {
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
                'account_code' => '1010',
                'operation_category_code' => 'A',
                'flow_code' => 'D',
                'flow_type' => 'resource',
                'amount_side' => 'credit',
                'label' => 'Augmentation des dettes de financement',
            ],
            [
                'account_code' => '2310',
                'operation_category_code' => 'B',
                'flow_code' => 'E',
                'flow_type' => 'use',
                'amount_side' => 'debit',
                'label' => 'Acquisitions et augmentations des immobilisations',
            ],
            [
                'account_code' => '6111',
                'operation_category_code' => 'C',
                'flow_code' => 'B',
                'flow_type' => 'resource',
                'amount_side' => 'credit',
                'label' => 'Cessions et réductions d’immobilisations',
            ],
            [
                'account_code' => '7111',
                'operation_category_code' => 'D',
                'flow_code' => 'C',
                'flow_type' => 'resource',
                'amount_side' => 'credit',
                'label' => 'Augmentation des capitaux propres et assimilés',
            ],
        ];
    }

    public function test_creates_and_approves_versioned_stable_flow_mapping_for_published_chart(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingStableFlowMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'STABLE-FLOW-1',
            'Mapping des flux stables',
            $this->mappings(),
            null,
            'Référentiel de financement revu',
            str_repeat('b', 64),
        );

        self::assertSame('draft', $draft->status);
        self::assertCount(4, $draft->mappings);

        $approved = $registry->approve(
            (string) $draft->getKey(),
            (string) Str::ulid(),
            'Validation comptable signée',
        );

        self::assertTrue($approved->isApproved());
        self::assertSame([
            'mapping_version' => 'STABLE-FLOW-1',
            'chart_version_id' => (string) $chart->getKey(),
            'accounting_model' => 'normal',
            'mappings' => $this->mappings(),
        ], $registry->resolveApproved((string) $draft->getKey(), (string) $chart->getKey()));
    }

    public function test_rejects_duplicate_account_and_operation_category_pair(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[] = $mappings[0];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate stable-flow mapping for account and operation category');

        app(PcscFinancingStableFlowMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'STABLE-DUP',
            'Mapping doublonné',
            $mappings,
        );
    }

    public function test_rejects_balance_sheet_working_capital_account_class(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[0]['account_code'] = '3111';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('valid class 1, 2, 6 or 7 account');

        app(PcscFinancingStableFlowMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'STABLE-WRONG-CLASS',
            'Mauvaise classe',
            $mappings,
        );
    }

    public function test_rejects_accounts_outside_the_selected_chart(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[0]['account_code'] = '1999';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('validated, postable accounts in the selected chart');

        app(PcscFinancingStableFlowMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'STABLE-OUTSIDE',
            'Compte hors plan',
            $mappings,
        );
    }

    public function test_approved_stable_flow_mapping_is_immutable(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingStableFlowMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'STABLE-LOCK',
            'Mapping immuable',
            $this->mappings(),
        );
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');

        try {
            $approved->title = 'Modification interdite';
            $approved->save();
            self::fail('An approved stable-flow mapping set must reject updates.');
        } catch (LogicException $exception) {
            self::assertSame('An approved stable-flow mapping version is immutable.', $exception->getMessage());
        }

        try {
            $row = $approved->mappings->first();
            self::assertNotNull($row);
            $row->label = 'Modification interdite';
            $row->save();
            self::fail('An approved stable-flow mapping row must reject updates.');
        } catch (LogicException $exception) {
            self::assertSame('Mappings belonging to an approved stable-flow version are immutable.', $exception->getMessage());
        }
    }

    public function test_only_draft_stable_flow_mappings_can_be_replaced(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingStableFlowMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'STABLE-REPLACE',
            'Mapping remplaçable',
            $this->mappings(),
        );

        $replacement = $this->mappings();
        $replacement[0]['flow_code'] = 'C';
        $replacement[0]['label'] = 'Augmentation des capitaux propres et assimilés';
        $updated = $registry->replaceDraftMappings((string) $draft->getKey(), $replacement);

        self::assertSame('C', $updated->mappings->firstWhere('account_code', '1010')->flow_code);
    }

    public function test_rejects_one_flow_code_with_conflicting_labels_or_types(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[0]['flow_code'] = 'D';
        $mappings[1]['flow_code'] = 'D';
        $mappings[1]['flow_type'] = 'resource';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('one consistent label and flow type');

        app(PcscFinancingStableFlowMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'STABLE-CONFLICT',
            'Mapping incohérent',
            $mappings,
        );
    }

    public function test_rejects_flow_code_outside_official_pcsc_rows(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[0]['flow_code'] = 'NEW_LOAN';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Each stable-flow mapping must identify a valid class 1, 2, 6 or 7 account');

        app(PcscFinancingStableFlowMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'STABLE-NON-PCSC-CODE',
            'Code non réglementaire',
            $mappings,
        );
    }

    public function test_rejects_resource_use_direction_inconsistent_with_official_pcsc_row(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[0]['flow_code'] = 'E';
        $mappings[0]['flow_type'] = 'resource';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('PCSC stable-flow rows B-D must be resources and rows E-H must be uses.');

        app(PcscFinancingStableFlowMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'STABLE-WRONG-DIRECTION',
            'Sens non conforme',
            $mappings,
        );
    }

    public function test_rejects_reserved_self_financing_code_in_journal_flow_mapping(): void
    {
        $chart = $this->chart();
        $mappings = $this->mappings();
        $mappings[0]['flow_code'] = 'SELF_FINANCING';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SELF_FINANCING is reserved for the PCSC additive CAF/AF calculation');

        app(PcscFinancingStableFlowMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'STABLE-RESERVED-AF',
            'Mapping autofinancement interdit',
            $mappings,
        );
    }
}
