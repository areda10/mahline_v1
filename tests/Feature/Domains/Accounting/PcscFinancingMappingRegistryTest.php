<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Services\PcscFinancingMappingRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

final class PcscFinancingMappingRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function chart(): AccountingChartVersion
    {
        $chart = AccountingChartVersion::query()->create([
            'version_code' => 'PCSC-FIN-'.uniqid(),
            'title' => 'PCSC modèle normal',
            'accounting_model' => 'normal',
            'status' => 'draft',
            'source_title' => 'PCSC test source',
            'source_sha256' => str_repeat('d', 64),
            'validated_by' => 'Validation de test',
            'validated_at' => now(),
        ]);

        foreach (['1010', '2310', '3111', '4410', '5111'] as $code) {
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
            ['account_code' => '1010', 'mass' => 'permanent_financing', 'balance_side' => 'credit'],
            ['account_code' => '2310', 'mass' => 'fixed_assets', 'balance_side' => 'debit'],
            ['account_code' => '3111', 'mass' => 'current_assets_excluding_treasury', 'balance_side' => 'debit'],
            ['account_code' => '4410', 'mass' => 'current_liabilities_excluding_treasury', 'balance_side' => 'credit'],
            ['account_code' => '5111', 'mass' => 'treasury_assets', 'balance_side' => 'debit'],
        ];
    }

    public function test_creates_and_approves_complete_mapping_bound_to_published_chart(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingMappingRegistry::class);
        $draft = $registry->createDraft(
            (string) $chart->getKey(),
            'FIN-MAP-1',
            'Mapping masses du tableau de financement',
            $this->mappings(),
            null,
            'Référentiel PCSC revu',
            str_repeat('e', 64),
        );

        self::assertSame('draft', $draft->status);
        self::assertCount(5, $draft->mappings);

        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'Validation comptable signée');

        self::assertTrue($approved->isApproved());
        self::assertSame([
            'mapping_version' => 'FIN-MAP-1',
            'chart_version_id' => (string) $chart->getKey(),
            'accounting_model' => 'normal',
            'account_mappings' => $this->mappings(),
        ], $registry->resolveApproved((string) $draft->getKey(), (string) $chart->getKey()));
    }

    public function test_refuses_incomplete_mapping_at_approval(): void
    {
        $chart = $this->chart();
        $draft = app(PcscFinancingMappingRegistry::class)->createDraft(
            (string) $chart->getKey(),
            'FIN-INCOMPLETE',
            'Mapping incomplet',
            array_slice($this->mappings(), 0, 4),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Financing mapping is incomplete for postable class 1-5 accounts: 5111.');

        app(PcscFinancingMappingRegistry::class)->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');
    }

    public function test_rejects_mass_class_or_balance_side_mismatch(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingMappingRegistry::class);

        $invalid = $this->mappings();
        $invalid[1]['mass'] = 'treasury_assets';
        try {
            $registry->createDraft((string) $chart->getKey(), 'FIN-WRONG-MASS', 'Mauvaise masse', $invalid);
            self::fail('A class 2 account must not be mapped to treasury.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('compatible functional mass', $exception->getMessage());
        }

        $invalid = $this->mappings();
        $invalid[0]['balance_side'] = 'debit';
        $this->expectException(InvalidArgumentException::class);
        $registry->createDraft((string) $chart->getKey(), 'FIN-WRONG-SIDE', 'Mauvais sens', $invalid);
    }

    public function test_rejects_duplicate_accounts_and_accounts_outside_chart(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingMappingRegistry::class);

        $duplicate = $this->mappings();
        $duplicate[] = $duplicate[0];
        try {
            $registry->createDraft((string) $chart->getKey(), 'FIN-DUP', 'Doublon', $duplicate);
            self::fail('Duplicate account mappings must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('Duplicate financing mapping', $exception->getMessage());
        }

        $outside = $this->mappings();
        $outside[1]['account_code'] = '2399';
        $this->expectException(InvalidArgumentException::class);
        $registry->createDraft((string) $chart->getKey(), 'FIN-OUTSIDE', 'Hors plan', $outside);
    }

    public function test_approved_mapping_is_immutable_and_bound_to_its_chart(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingMappingRegistry::class);
        $draft = $registry->createDraft((string) $chart->getKey(), 'FIN-LOCK', 'Mapping', $this->mappings());
        $approved = $registry->approve((string) $draft->getKey(), (string) Str::ulid(), 'preuve');

        try {
            $approved->title = 'Modification interdite';
            $approved->save();
            self::fail('An approved financing mapping set must reject updates.');
        } catch (LogicException $exception) {
            self::assertSame('An approved financing mapping version is immutable.', $exception->getMessage());
        }

        try {
            $row = $approved->mappings->firstWhere('account_code', '2310');
            self::assertNotNull($row);
            $row->mass = 'treasury_assets';
            $row->save();
            self::fail('An approved financing mapping row must reject updates.');
        } catch (LogicException $exception) {
            self::assertSame('Mappings belonging to an approved financing version are immutable.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $registry->getApproved((string) $draft->getKey(), '01J00000000000000000000000');
    }

    public function test_only_draft_mapping_can_be_replaced(): void
    {
        $chart = $this->chart();
        $registry = app(PcscFinancingMappingRegistry::class);
        $draft = $registry->createDraft((string) $chart->getKey(), 'FIN-REPLACE', 'Mapping', $this->mappings());

        $replacement = $this->mappings();
        $replacement[2]['mass'] = 'current_assets_excluding_treasury';
        $updated = $registry->replaceDraftMappings((string) $draft->getKey(), $replacement);

        self::assertCount(5, $updated->mappings);
    }
}
