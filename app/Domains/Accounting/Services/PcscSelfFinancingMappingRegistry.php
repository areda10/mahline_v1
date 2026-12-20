<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\PcscSelfFinancingMappingSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class PcscSelfFinancingMappingRegistry
{
    private const COMPONENTS = [
        'DISPOSAL_PROCEEDS',
        'ELIGIBLE_DOTATIONS',
        'ELIGIBLE_REVERSALS',
        'INVESTMENT_SUBSIDY_REVERSALS',
        'DISTRIBUTIONS_AND_WITHDRAWALS',
    ];

    private const ELIGIBLE_ACCOUNT_CLASSES = ['1', '2', '6', '7'];

    public function createDraft(
        string $chartVersionId,
        string $versionCode,
        string $title,
        array $mappings,
        ?string $createdBy = null,
        ?string $sourceTitle = null,
        ?string $sourceSha256 = null,
    ): PcscSelfFinancingMappingSet {
        $this->assertVersionCode($versionCode);
        $this->assertSourceHash($sourceSha256);
        if (trim($title) === '') {
            throw new InvalidArgumentException('A PCSC self-financing mapping title is required.');
        }
        if ($createdBy !== null && ! Str::isUlid($createdBy)) {
            throw new InvalidArgumentException('The PCSC self-financing mapping creator must be a valid ULID.');
        }

        return DB::transaction(function () use ($chartVersionId, $versionCode, $title, $mappings, $createdBy, $sourceTitle, $sourceSha256): PcscSelfFinancingMappingSet {
            $chart = AccountingChartVersion::query()->whereKey($chartVersionId)->lockForUpdate()->first();
            if ($chart === null || ! $chart->isPublished()) {
                throw new InvalidArgumentException('A published and validated accounting chart is required for PCSC self-financing mappings.');
            }
            $this->assertMappings($chart, $mappings);

            $set = PcscSelfFinancingMappingSet::query()->create([
                'chart_version_id' => $chart->getKey(),
                'version_code' => $versionCode,
                'status' => 'draft',
                'title' => trim($title),
                'source_title' => $sourceTitle,
                'source_sha256' => $sourceSha256,
                'created_by' => $createdBy,
            ]);
            $set->mappings()->createMany($mappings);

            return $set->load('mappings');
        }, 3);
    }

    public function replaceDraftMappings(string $mappingSetId, array $mappings): PcscSelfFinancingMappingSet
    {
        return DB::transaction(function () use ($mappingSetId, $mappings): PcscSelfFinancingMappingSet {
            $set = PcscSelfFinancingMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft PCSC self-financing mapping version can be edited.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this PCSC self-financing mapping is no longer published.');
            }
            $this->assertMappings($chart, $mappings);
            $set->mappings()->delete();
            $set->mappings()->createMany($mappings);

            return $set->fresh('mappings');
        }, 3);
    }

    public function approve(string $mappingSetId, string $approvedBy, string $evidence): PcscSelfFinancingMappingSet
    {
        if (! Str::isUlid($approvedBy) || trim($evidence) === '') {
            throw new InvalidArgumentException('An approver and approval evidence are required for PCSC self-financing mappings.');
        }

        return DB::transaction(function () use ($mappingSetId, $approvedBy, $evidence): PcscSelfFinancingMappingSet {
            $set = PcscSelfFinancingMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft PCSC self-financing mapping version can be approved.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this PCSC self-financing mapping is not published and validated.');
            }

            $rows = $set->mappings()->get();
            $normalized = $rows->map(static fn ($row): array => [
                'account_code' => (string) $row->account_code,
                'operation_category_code' => (string) $row->operation_category_code,
                'component_code' => (string) $row->component_code,
                'amount_side' => (string) $row->amount_side,
                'label' => (string) $row->label,
            ])->all();
            $this->assertMappings($chart, $normalized);

            $set->forceFill([
                'status' => 'approved',
                'approved_by' => trim($approvedBy),
                'approved_at' => now(),
                'approval_evidence' => trim($evidence),
            ])->save();

            return $set->fresh('mappings');
        }, 3);
    }

    public function getApproved(string $mappingSetId, string $chartVersionId): PcscSelfFinancingMappingSet
    {
        $set = PcscSelfFinancingMappingSet::query()->with(['mappings', 'chartVersion'])
            ->whereKey($mappingSetId)
            ->where('chart_version_id', $chartVersionId)
            ->where('status', 'approved')
            ->first();

        if ($set === null || ! $set->isApproved() || $set->chartVersion?->isPublished() !== true) {
            throw new InvalidArgumentException('An approved PCSC self-financing mapping for the requested chart version is required.');
        }

        return $set;
    }

    public function resolveApproved(string $mappingSetId, string $chartVersionId): array
    {
        $set = $this->getApproved($mappingSetId, $chartVersionId);
        $mappings = $set->mappings->map(static fn ($row): array => [
            'account_code' => (string) $row->account_code,
            'operation_category_code' => (string) $row->operation_category_code,
            'component_code' => (string) $row->component_code,
            'amount_side' => (string) $row->amount_side,
            'label' => (string) $row->label,
        ])->sortBy(fn (array $row): string => $row['account_code'].'|'.$row['operation_category_code'], SORT_STRING)->values()->all();

        return [
            'mapping_version' => (string) $set->version_code,
            'chart_version_id' => (string) $set->chart_version_id,
            'accounting_model' => (string) $set->chartVersion->accounting_model,
            'mappings' => $mappings,
        ];
    }

    private function assertMappings(AccountingChartVersion $chart, array $mappings): void
    {
        if (! array_is_list($mappings)) {
            throw new InvalidArgumentException('PCSC self-financing mappings must be provided as a list.');
        }

        $seen = [];
        $definitions = [];
        foreach ($mappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['operation_category_code'], $mapping['component_code'], $mapping['amount_side'], $mapping['label'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['operation_category_code'])
                || ! is_string($mapping['component_code'])
                || ! is_string($mapping['amount_side'])
                || ! is_string($mapping['label'])
                || preg_match('/\A\d{3,12}\z/', $mapping['account_code']) !== 1
                || ! in_array($mapping['account_code'][0], self::ELIGIBLE_ACCOUNT_CLASSES, true)
                || preg_match('/\A[A-Z0-9]\z/', $mapping['operation_category_code']) !== 1
                || ! in_array($mapping['component_code'], self::COMPONENTS, true)
                || ! in_array($mapping['amount_side'], ['debit', 'credit'], true)
                || trim($mapping['label']) === ''
                || mb_strlen($mapping['label']) > 160) {
                throw new InvalidArgumentException('Each PCSC self-financing mapping must identify a valid account, operation category, CAF component, amount side and label.');
            }

            $key = $mapping['account_code'].'|'.$mapping['operation_category_code'];
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Duplicate PCSC self-financing mapping for account and operation category '.$key.'.');
            }
            $seen[$key] = true;

            $component = $mapping['component_code'];
            $definition = trim($mapping['label']);
            if (isset($definitions[$component]) && $definitions[$component] !== $definition) {
                throw new InvalidArgumentException('A PCSC CAF component must have one consistent label in an approved mapping.');
            }
            $definitions[$component] = $definition;
        }

        if ($seen === []) {
            throw new InvalidArgumentException('A PCSC self-financing mapping draft must contain at least one mapping.');
        }

        $codes = array_values(array_unique(array_column($mappings, 'account_code')));
        $valid = AccountingChartAccount::query()
            ->where('chart_version_id', $chart->getKey())
            ->whereIn('code', $codes)
            ->where('is_postable', true)
            ->where('validation_status', 'validated')
            ->pluck('code')
            ->map(static fn ($code): string => (string) $code)
            ->all();
        $invalid = array_values(array_diff($codes, $valid));
        if ($invalid !== []) {
            sort($invalid, SORT_STRING);
            throw new InvalidArgumentException('PCSC self-financing mappings may only reference validated, postable accounts in the selected chart: '.implode(', ', $invalid).'.');
        }
    }

    private function assertVersionCode(string $versionCode): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,39}\z/', $versionCode) !== 1) {
            throw new InvalidArgumentException('PCSC self-financing mapping version code has an invalid format.');
        }
    }

    private function assertSourceHash(?string $hash): void
    {
        if ($hash !== null && preg_match('/\A[a-fA-F0-9]{64}\z/', $hash) !== 1) {
            throw new InvalidArgumentException('PCSC self-financing mapping source SHA-256 must contain exactly 64 hexadecimal characters.');
        }
    }
}
