<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingChartVersion;
use App\Domains\Accounting\Models\PcscFinancingMappingSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class PcscFinancingMappingRegistry
{
    private const MASS_SIDES = [
        'permanent_financing' => 'credit',
        'fixed_assets' => 'debit',
        'current_assets_excluding_treasury' => 'debit',
        'current_liabilities_excluding_treasury' => 'credit',
        'treasury_assets' => 'debit',
        'treasury_liabilities' => 'credit',
    ];

    /**
     * @param  list<array{account_code:string,mass:string,balance_side:string}>  $mappings
     */
    public function createDraft(
        string $chartVersionId,
        string $versionCode,
        string $title,
        array $mappings,
        ?string $createdBy = null,
        ?string $sourceTitle = null,
        ?string $sourceSha256 = null,
    ): PcscFinancingMappingSet {
        $this->assertVersionCode($versionCode);
        $this->assertSourceHash($sourceSha256);
        if (trim($title) === '') {
            throw new InvalidArgumentException('A financing mapping title is required.');
        }
        if ($createdBy !== null && ! Str::isUlid($createdBy)) {
            throw new InvalidArgumentException('The financing mapping creator must be a valid ULID.');
        }

        return DB::transaction(function () use ($chartVersionId, $versionCode, $title, $mappings, $createdBy, $sourceTitle, $sourceSha256): PcscFinancingMappingSet {
            $chart = AccountingChartVersion::query()->whereKey($chartVersionId)->lockForUpdate()->first();
            if ($chart === null || ! $chart->isPublished()) {
                throw new InvalidArgumentException('A published and validated accounting chart is required for a financing mapping.');
            }

            $this->assertMappingsBelongToChart($chart, $mappings);
            $set = PcscFinancingMappingSet::query()->create([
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

    /** @param list<array{account_code:string,mass:string,balance_side:string}> $mappings */
    public function replaceDraftMappings(string $mappingSetId, array $mappings): PcscFinancingMappingSet
    {
        return DB::transaction(function () use ($mappingSetId, $mappings): PcscFinancingMappingSet {
            $set = PcscFinancingMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft financing mapping version can be edited.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this financing mapping is no longer published.');
            }
            $this->assertMappingsBelongToChart($chart, $mappings);
            $set->mappings()->delete();
            $set->mappings()->createMany($mappings);

            return $set->fresh('mappings');
        }, 3);
    }

    public function approve(string $mappingSetId, string $approvedBy, string $evidence): PcscFinancingMappingSet
    {
        if (! Str::isUlid($approvedBy) || trim($evidence) === '') {
            throw new InvalidArgumentException('An approver and approval evidence are required for the financing mapping.');
        }

        return DB::transaction(function () use ($mappingSetId, $approvedBy, $evidence): PcscFinancingMappingSet {
            $set = PcscFinancingMappingSet::query()->whereKey($mappingSetId)->lockForUpdate()->firstOrFail();
            if ($set->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft financing mapping version can be approved.');
            }
            $chart = AccountingChartVersion::query()->whereKey($set->chart_version_id)->lockForUpdate()->firstOrFail();
            if (! $chart->isPublished()) {
                throw new InvalidArgumentException('The accounting chart linked to this financing mapping is not published and validated.');
            }

            $rows = $set->mappings()->get();
            $normalized = $rows->map(static fn ($row): array => [
                'account_code' => (string) $row->account_code,
                'mass' => (string) $row->mass,
                'balance_side' => (string) $row->balance_side,
            ])->all();
            $this->assertMappingsBelongToChart($chart, $normalized);

            $mappedCodes = $rows->pluck('account_code')->map(static fn ($code): string => (string) $code)->all();
            $eligibleCodes = AccountingChartAccount::query()
                ->where('chart_version_id', $chart->getKey())
                ->where('is_postable', true)
                ->where('validation_status', 'validated')
                ->where(function ($query): void {
                    foreach (['1', '2', '3', '4', '5'] as $prefix) {
                        $method = $prefix === '1' ? 'where' : 'orWhere';
                        $query->{$method}('code', 'like', $prefix.'%');
                    }
                })
                ->pluck('code')->map(static fn ($code): string => (string) $code)->all();

            $missing = array_values(array_diff($eligibleCodes, $mappedCodes));
            sort($missing, SORT_STRING);
            if ($missing !== []) {
                throw new InvalidArgumentException('Financing mapping is incomplete for postable class 1-5 accounts: '.implode(', ', $missing).'.');
            }
            if ($mappedCodes === []) {
                throw new InvalidArgumentException('An empty financing mapping cannot be approved.');
            }

            $set->forceFill([
                'status' => 'approved',
                'approved_by' => trim($approvedBy),
                'approved_at' => now(),
                'approval_evidence' => trim($evidence),
            ])->save();

            return $set->fresh('mappings');
        }, 3);
    }

    public function getApproved(string $mappingSetId, string $chartVersionId): PcscFinancingMappingSet
    {
        $set = PcscFinancingMappingSet::query()->with(['mappings', 'chartVersion'])
            ->whereKey($mappingSetId)->where('chart_version_id', $chartVersionId)
            ->where('status', 'approved')->first();

        if ($set === null || ! $set->isApproved() || $set->chartVersion?->isPublished() !== true) {
            throw new InvalidArgumentException('An approved financing mapping for the requested accounting chart version is required.');
        }

        return $set;
    }

    /** @return array{mapping_version:string,chart_version_id:string,accounting_model:string,account_mappings:list<array{account_code:string,mass:string,balance_side:string}>} */
    public function resolveApproved(string $mappingSetId, string $chartVersionId): array
    {
        $set = $this->getApproved($mappingSetId, $chartVersionId);
        $mappings = $set->mappings->map(static fn ($row): array => [
            'account_code' => (string) $row->account_code,
            'mass' => (string) $row->mass,
            'balance_side' => (string) $row->balance_side,
        ])->sortBy('account_code', SORT_STRING)->values()->all();

        return [
            'mapping_version' => (string) $set->version_code,
            'chart_version_id' => (string) $set->chart_version_id,
            'accounting_model' => (string) $set->chartVersion->accounting_model,
            'account_mappings' => $mappings,
        ];
    }

    /** @param list<array{account_code:string,mass:string,balance_side:string}> $mappings */
    private function assertMappingsBelongToChart(AccountingChartVersion $chart, array $mappings): void
    {
        $seen = [];
        foreach ($mappings as $mapping) {
            if (! is_array($mapping)
                || ! isset($mapping['account_code'], $mapping['mass'], $mapping['balance_side'])
                || ! is_string($mapping['account_code'])
                || ! is_string($mapping['mass'])
                || ! is_string($mapping['balance_side'])
                || preg_match('/\\A[1-5]\\d{2,7}\\z/', $mapping['account_code']) !== 1
                || ! isset(self::MASS_SIDES[$mapping['mass']])
                || self::MASS_SIDES[$mapping['mass']] !== $mapping['balance_side']
                || ! $this->massAllowsAccountClass($mapping['mass'], $mapping['account_code'][0])) {
                throw new InvalidArgumentException('Each financing mapping must use a valid class 1-5 account, compatible functional mass and normal balance side.');
            }
            $code = $mapping['account_code'];
            if (isset($seen[$code])) {
                throw new InvalidArgumentException(sprintf('Duplicate financing mapping for account %s.', $code));
            }
            $seen[$code] = true;
        }
        if ($seen === []) {
            throw new InvalidArgumentException('A financing mapping draft must contain at least one account mapping.');
        }

        $validCodes = AccountingChartAccount::query()
            ->where('chart_version_id', $chart->getKey())
            ->whereIn('code', array_keys($seen))
            ->where('is_postable', true)
            ->where('validation_status', 'validated')
            ->pluck('code')->map(static fn ($code): string => (string) $code)->all();
        $invalid = array_values(array_diff(array_keys($seen), $validCodes));
        if ($invalid !== []) {
            sort($invalid, SORT_STRING);
            throw new InvalidArgumentException('Financing mappings may only reference validated, postable accounts in the selected chart: '.implode(', ', $invalid).'.');
        }
    }

    private function massAllowsAccountClass(string $mass, string $class): bool
    {
        return match ($mass) {
            'permanent_financing' => $class === '1',
            'fixed_assets' => $class === '2',
            'current_assets_excluding_treasury' => in_array($class, ['3', '4'], true),
            'current_liabilities_excluding_treasury' => $class === '4',
            'treasury_assets', 'treasury_liabilities' => $class === '5',
            default => false,
        };
    }

    private function assertVersionCode(string $versionCode): void
    {
        if (preg_match('/\\A[A-Za-z0-9][A-Za-z0-9._-]{0,39}\\z/', $versionCode) !== 1) {
            throw new InvalidArgumentException('Financing mapping version code has an invalid format.');
        }
    }

    private function assertSourceHash(?string $hash): void
    {
        if ($hash !== null && preg_match('/\\A[a-fA-F0-9]{64}\\z/', $hash) !== 1) {
            throw new InvalidArgumentException('Financing mapping source SHA-256 must contain exactly 64 hexadecimal characters.');
        }
    }
}
