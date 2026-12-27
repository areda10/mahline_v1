<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Models\AccountingChartAccount;
use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Models\PcscFixedAssetDisposalAccountMappingSet;
use App\Domains\Accounting\Services\PcscFixedAssetAcquisitionRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetDepreciationCalculator;
use App\Domains\Accounting\Services\PcscFixedAssetDepreciationPreviewComparison;
use App\Domains\Accounting\Services\PcscFixedAssetDepreciationRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetDisposalAccountMappingRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetDisposalRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetImpairmentRegistry;
use App\Domains\Accounting\Services\PcscFixedAssetLedgerReconciliationService;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Cooperatives\Models\CooperativeSettings;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class FixedAssetWorkspaceController
{
    public function index(Request $request, string $cooperativeId, PcscFixedAssetLedgerReconciliationService $ledger): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.view');
        $filters = $request->validate(['as_of_date' => ['nullable', 'date_format:Y-m-d']]);
        $asOfDate = $filters['as_of_date'] ?? null;
        $positions = $ledger->approvedAssetPositions($cooperativeId, $asOfDate);
        $settings = CooperativeSettings::query()->where('cooperative_id', $cooperativeId)->first();
        $chart = $settings?->accountingChartVersion;
        $disposalMappings = $chart?->isPublished() === true
            ? PcscFixedAssetDisposalAccountMappingSet::query()->where('chart_version_id', $chart->getKey())
                ->where('status', 'approved')->orderByDesc('approved_at')->get()
            : collect();

        return view('backoffice.accounting.fixed-assets.index', [
            'cooperative' => $cooperative,
            'positions' => $positions,
            'asOfDate' => $asOfDate,
            'pending' => [
                'acquisitions' => AccountingFixedAssetAcquisition::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
                'depreciations' => AccountingFixedAssetDepreciationEvent::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
                'impairments' => AccountingFixedAssetImpairmentEvent::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
                'disposals' => AccountingFixedAssetDisposal::query()->where('cooperative_id', $cooperativeId)->where('status', 'draft')->count(),
            ],
            'acquisitionDrafts' => AccountingFixedAssetAcquisition::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'draft')->orderByDesc('created_at')->limit(100)->get(),
            'depreciationDrafts' => AccountingFixedAssetDepreciationEvent::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'draft')->orderByDesc('created_at')->limit(100)->get(),
            'impairmentDrafts' => AccountingFixedAssetImpairmentEvent::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'draft')->orderByDesc('created_at')->limit(100)->get(),
            'disposalDrafts' => AccountingFixedAssetDisposal::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'draft')->orderByDesc('created_at')->limit(100)->get(),
            'disposalMappings' => $disposalMappings,
            'proceedsEntries' => JournalEntry::query()
                ->where('cooperative_id', $cooperativeId)->where('status', 'posted')
                ->orderByDesc('accounting_date')->orderByDesc('id')->limit(100)->get(['id', 'accounting_date', 'journal_code', 'description', 'total_debit']),
            'canCreateAcquisition' => $request->user()->hasPermission('accounting.fixed_assets.create'),
            'canApproveAcquisition' => $request->user()->hasPermission('accounting.fixed_assets.approve'),
            'canCreateDepreciation' => $request->user()->hasPermission('accounting.fixed_assets.depreciation.create'),
            'canApproveDepreciation' => $request->user()->hasPermission('accounting.fixed_assets.depreciation.approve'),
            'canCreateImpairment' => $request->user()->hasPermission('accounting.fixed_assets.impairment.create'),
            'canApproveImpairment' => $request->user()->hasPermission('accounting.fixed_assets.impairment.approve'),
            'canCreateDisposal' => $request->user()->hasPermission('accounting.fixed_assets.disposal.create'),
            'canApproveDisposal' => $request->user()->hasPermission('accounting.fixed_assets.disposal.approve'),
        ]);
    }

    public function createAcquisition(Request $request, string $cooperativeId): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.create');
        $entries = JournalEntry::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('status', 'posted')
            ->orderByDesc('accounting_date')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('backoffice.accounting.fixed-assets.acquisitions.create', compact('cooperative', 'entries'));
    }

    public function storeAcquisition(Request $request, string $cooperativeId, PcscFixedAssetAcquisitionRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.create');
        if (is_string($request->input('asset_reference'))) {
            $request->merge(['asset_reference' => trim($request->input('asset_reference'))]);
        }
        $data = $request->validate([
            'asset_reference' => [
                'required', 'string', 'max:80',
                Rule::unique('accounting_fixed_asset_acquisitions', 'asset_reference')
                    ->where(static fn ($query) => $query->where('cooperative_id', $cooperativeId)),
            ],
            'asset_label' => ['required', 'string', 'max:160'],
            'acquisition_date' => ['required', 'date_format:Y-m-d'],
            'acquisition_cost' => ['required', 'string', 'regex:/\A\d{1,13}(?:\.\d{1,2})?\z/'],
            'asset_account_code' => ['required', 'string', 'regex:/\A2\d{2,11}\z/'],
            'acquisition_journal_entry_id' => ['required', 'ulid'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $data['evidence'];
        $directory = 'accounting/fixed-assets/'.$cooperativeId;
        $fileName = (string) Str::ulid().'.'.$file->extension();
        $path = $file->storeAs($directory, $fileName, 'local');

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages(['evidence' => 'Le justificatif n’a pas pu être enregistré.']);
        }

        $evidenceHash = hash_file('sha256', Storage::disk('local')->path($path));
        if (! is_string($evidenceHash)) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['evidence' => 'Le justificatif ne peut pas être vérifié.']);
        }

        try {
            $registry->createDraft([
                'cooperative_id' => $cooperativeId,
                'asset_reference' => $data['asset_reference'],
                'asset_label' => $data['asset_label'],
                'acquisition_date' => $data['acquisition_date'],
                'acquisition_cost' => $data['acquisition_cost'],
                'asset_account_code' => $data['asset_account_code'],
                'acquisition_journal_entry_id' => $data['acquisition_journal_entry_id'],
                'evidence_reference' => $path,
                'evidence_sha256' => $evidenceHash,
                'created_by' => (string) $request->user()->getKey(),
            ]);
        } catch (InvalidArgumentException $exception) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['acquisition_journal_entry_id' => $exception->getMessage()]);
        } catch (QueryException $exception) {
            Storage::disk('local')->delete($path);
            if (str_contains($exception->getMessage(), 'accounting_asset_acquisition_asset_unique')) {
                throw ValidationException::withMessages(['asset_reference' => 'Cette référence d’immobilisation existe déjà dans cette coopérative.']);
            }
            throw $exception;
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()
            ->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'Le brouillon d’acquisition a été créé. Il reste à faire approuver.');
    }

    public function approveAcquisition(Request $request, string $cooperativeId, string $acquisitionId, PcscFixedAssetAcquisitionRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.approve');
        $data = $request->validate([
            'approval_evidence' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $asset = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)
            ->whereKey($acquisitionId)
            ->firstOrFail();

        if ((string) $asset->created_by === (string) $request->user()->getKey()) {
            throw ValidationException::withMessages([
                'approval_evidence' => 'Le créateur du brouillon ne peut pas approuver sa propre acquisition.',
            ]);
        }

        try {
            $registry->approve($acquisitionId, (string) $request->user()->getKey(), $data['approval_evidence']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['approval_evidence' => $exception->getMessage()]);
        }

        return redirect()
            ->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'L’acquisition a été approuvée.');
    }

    public function acquisitionEvidence(Request $request, string $cooperativeId, string $acquisitionId): StreamedResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.view');
        $asset = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)
            ->whereKey($acquisitionId)
            ->firstOrFail();
        $path = $asset->evidence_reference;
        abort_unless(
            is_string($path)
            && str_starts_with($path, 'accounting/fixed-assets/'.$cooperativeId.'/')
            && Storage::disk('local')->exists($path),
            404,
        );
        $actualHash = hash_file('sha256', Storage::disk('local')->path($path));
        abort_unless(is_string($actualHash) && hash_equals((string) $asset->evidence_sha256, $actualHash), 404);

        return Storage::disk('local')->download($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function createDepreciation(
        Request $request,
        string $cooperativeId,
        PcscFixedAssetDepreciationCalculator $calculator,
        PcscFixedAssetDepreciationPreviewComparison $comparison,
    ): View {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.depreciation.create');
        $assets = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->whereNotIn('asset_reference', AccountingFixedAssetDisposal::query()
                ->select('asset_reference')->where('cooperative_id', $cooperativeId)->where('status', 'approved'))
            ->orderBy('asset_reference')->get(['asset_reference', 'asset_label', 'acquisition_date', 'acquisition_cost']);
        $entries = JournalEntry::query()->where('cooperative_id', $cooperativeId)->where('status', 'posted')
            ->orderByDesc('accounting_date')->orderByDesc('id')->paginate(50)->withQueryString();

        $depreciationPreview = null;
        $previewComparison = null;
        $previewInput = [];
        if ($request->query('preview') === '1') {
            $previewInput = $request->validate([
                'preview' => ['required', 'in:1'],
                'preview_asset_reference' => ['required', 'string', 'max:80'],
                'residual_value' => ['required', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
                'useful_life_years' => ['required', 'integer', 'min:1', 'max:100'],
                'in_service_date' => ['required', 'date_format:Y-m-d'],
                'as_of_date' => ['required', 'date_format:Y-m-d'],
            ]);
            $asset = $assets->firstWhere('asset_reference', $previewInput['preview_asset_reference']);
            if ($asset === null) {
                throw ValidationException::withMessages([
                    'preview_asset_reference' => 'Sélectionne une immobilisation approuvée et encore en service de cette coopérative.',
                ]);
            }
            if ($previewInput['in_service_date'] < $asset->acquisition_date->format('Y-m-d')) {
                throw ValidationException::withMessages([
                    'in_service_date' => 'La mise en service ne peut pas précéder la date d’acquisition.',
                ]);
            }

            try {
                $depreciationPreview = $calculator->straightLine([
                    'acquisition_cost' => (string) $asset->acquisition_cost,
                    'residual_value' => $previewInput['residual_value'],
                    'useful_life_years' => (int) $previewInput['useful_life_years'],
                    'in_service_date' => $previewInput['in_service_date'],
                    'as_of_date' => $previewInput['as_of_date'],
                ]);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages(['residual_value' => $exception->getMessage()]);
            }

            $previewComparison = $comparison->compare(
                $cooperativeId,
                (string) $asset->asset_reference,
                (string) $asset->acquisition_cost,
                $previewInput['as_of_date'],
                $depreciationPreview['accumulated_depreciation'],
            );
        }

        return view('backoffice.accounting.fixed-assets.depreciations.create', compact(
            'cooperative',
            'assets',
            'entries',
            'depreciationPreview',
            'previewComparison',
            'previewInput',
        ));
    }

    public function storeDepreciation(Request $request, string $cooperativeId, PcscFixedAssetDepreciationRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.depreciation.create');
        $data = $request->validate([
            'asset_reference' => ['required', 'string', 'max:80'],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'depreciation_amount' => ['required', 'string', 'regex:/\A\d{1,13}(?:\.\d{1,2})?\z/'],
            'expense_account_code' => ['required', 'string', 'regex:/\A6\d{2,11}\z/'],
            'accumulated_depreciation_account_code' => ['required', 'string', 'regex:/\A28\d{1,10}\z/'],
            'journal_entry_id' => ['required', 'ulid'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $file = $data['evidence'];
        $directory = 'accounting/fixed-assets/'.$cooperativeId.'/depreciations';
        $path = $file->storeAs($directory, (string) Str::ulid().'.'.$file->extension(), 'local');
        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages(['evidence' => 'Le justificatif n’a pas pu être enregistré.']);
        }
        $hash = hash_file('sha256', Storage::disk('local')->path($path));
        if (! is_string($hash)) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['evidence' => 'Le justificatif ne peut pas être vérifié.']);
        }

        try {
            $registry->createDraft([
                'cooperative_id' => $cooperativeId,
                'asset_reference' => $data['asset_reference'],
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'depreciation_amount' => $data['depreciation_amount'],
                'expense_account_code' => $data['expense_account_code'],
                'accumulated_depreciation_account_code' => $data['accumulated_depreciation_account_code'],
                'journal_entry_id' => $data['journal_entry_id'],
                'evidence_reference' => $path,
                'evidence_sha256' => $hash,
                'created_by' => (string) $request->user()->getKey(),
            ]);
        } catch (InvalidArgumentException $exception) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['journal_entry_id' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'Le brouillon d’amortissement a été créé et attend une approbation indépendante.');
    }

    public function approveDepreciation(Request $request, string $cooperativeId, string $depreciationId, PcscFixedAssetDepreciationRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.depreciation.approve');
        $data = $request->validate(['approval_evidence' => ['required', 'string', 'min:3', 'max:2000']]);
        $event = AccountingFixedAssetDepreciationEvent::query()->where('cooperative_id', $cooperativeId)
            ->whereKey($depreciationId)->firstOrFail();
        try {
            $registry->approve($depreciationId, (string) $request->user()->getKey(), $data['approval_evidence']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['approval_evidence' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'L’amortissement a été approuvé.');
    }

    public function depreciationEvidence(Request $request, string $cooperativeId, string $depreciationId): StreamedResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.view');
        $event = AccountingFixedAssetDepreciationEvent::query()->where('cooperative_id', $cooperativeId)
            ->whereKey($depreciationId)->firstOrFail();
        $path = $event->evidence_reference;
        abort_unless(is_string($path)
            && str_starts_with($path, 'accounting/fixed-assets/'.$cooperativeId.'/depreciations/')
            && Storage::disk('local')->exists($path), 404);
        $actualHash = hash_file('sha256', Storage::disk('local')->path($path));
        abort_unless(is_string($actualHash) && hash_equals((string) $event->evidence_sha256, $actualHash), 404);

        return Storage::disk('local')->download($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function createImpairment(Request $request, string $cooperativeId): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.impairment.create');
        $assets = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->whereNotIn('asset_reference', AccountingFixedAssetDisposal::query()
                ->select('asset_reference')->where('cooperative_id', $cooperativeId)->where('status', 'approved'))
            ->orderBy('asset_reference')->get(['asset_reference', 'asset_label', 'acquisition_date', 'acquisition_cost']);
        $entries = JournalEntry::query()->where('cooperative_id', $cooperativeId)->where('status', 'posted')
            ->orderByDesc('accounting_date')->orderByDesc('id')->paginate(50)->withQueryString();

        return view('backoffice.accounting.fixed-assets.impairments.create', compact('cooperative', 'assets', 'entries'));
    }

    public function storeImpairment(Request $request, string $cooperativeId, PcscFixedAssetImpairmentRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.impairment.create');
        $data = $request->validate([
            'asset_reference' => ['required', 'string', 'max:80'],
            'impairment_date' => ['required', 'date_format:Y-m-d'],
            'impairment_amount' => ['required', 'string', 'regex:/\A\d{1,13}(?:\.\d{1,2})?\z/'],
            'expense_account_code' => ['required', 'string', 'regex:/\A6\d{2,11}\z/'],
            'accumulated_impairment_account_code' => ['required', 'string', 'regex:/\A29\d{1,10}\z/'],
            'journal_entry_id' => ['required', 'ulid'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $file = $data['evidence'];
        $directory = 'accounting/fixed-assets/'.$cooperativeId.'/impairments';
        $path = $file->storeAs($directory, (string) Str::ulid().'.'.$file->extension(), 'local');
        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages(['evidence' => 'Le justificatif n’a pas pu être enregistré.']);
        }
        $hash = hash_file('sha256', Storage::disk('local')->path($path));
        if (! is_string($hash)) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['evidence' => 'Le justificatif ne peut pas être vérifié.']);
        }

        try {
            $registry->createDraft([
                'cooperative_id' => $cooperativeId,
                'asset_reference' => $data['asset_reference'],
                'impairment_date' => $data['impairment_date'],
                'impairment_amount' => $data['impairment_amount'],
                'expense_account_code' => $data['expense_account_code'],
                'accumulated_impairment_account_code' => $data['accumulated_impairment_account_code'],
                'journal_entry_id' => $data['journal_entry_id'],
                'evidence_reference' => $path,
                'evidence_sha256' => $hash,
                'created_by' => (string) $request->user()->getKey(),
            ]);
        } catch (InvalidArgumentException $exception) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['impairment' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'Le brouillon de dépréciation a été créé et attend une approbation indépendante.');
    }

    public function approveImpairment(Request $request, string $cooperativeId, string $impairmentId, PcscFixedAssetImpairmentRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.impairment.approve');
        $data = $request->validate(['approval_evidence' => ['required', 'string', 'min:3', 'max:2000']]);
        $event = AccountingFixedAssetImpairmentEvent::query()->where('cooperative_id', $cooperativeId)
            ->whereKey($impairmentId)->firstOrFail();
        try {
            $registry->approve($impairmentId, (string) $request->user()->getKey(), $data['approval_evidence']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['approval_evidence' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'La dépréciation a été approuvée.');
    }

    public function impairmentEvidence(Request $request, string $cooperativeId, string $impairmentId): StreamedResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.view');
        $event = AccountingFixedAssetImpairmentEvent::query()->where('cooperative_id', $cooperativeId)
            ->whereKey($impairmentId)->firstOrFail();
        $path = $event->evidence_reference;
        abort_unless(is_string($path)
            && str_starts_with($path, 'accounting/fixed-assets/'.$cooperativeId.'/impairments/')
            && Storage::disk('local')->exists($path), 404);
        $actualHash = hash_file('sha256', Storage::disk('local')->path($path));
        abort_unless(is_string($actualHash) && hash_equals((string) $event->evidence_sha256, $actualHash), 404);

        return Storage::disk('local')->download($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function createDisposal(Request $request, string $cooperativeId): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.disposal.create');
        $settings = CooperativeSettings::query()->where('cooperative_id', $cooperativeId)->first();
        $chart = $settings?->accountingChartVersion;
        $chartReady = $chart?->isPublished() === true;
        $chartAccounts = $chartReady
            ? AccountingChartAccount::query()
                ->where('chart_version_id', $chart->getKey())
                ->where('is_postable', true)
                ->where('validation_status', 'validated')
                ->orderBy('code')
                ->get(['code', 'label_official_fr'])
            : collect();
        $revenueAccountFilter = $chart?->accounting_model === 'normal'
            ? static fn ($account): bool => preg_match('/\\A751[234]\\d*\\z/', (string) $account->code) === 1
            : static fn ($account): bool => str_starts_with((string) $account->code, '75');
        $accountChoices = [
            'receivable' => $chartAccounts->filter(static fn ($account): bool => str_starts_with((string) $account->code, '3481'))->values(),
            'revenue' => $chartAccounts->filter($revenueAccountFilter)->values(),
            'vat' => $chartAccounts->filter(static fn ($account): bool => str_starts_with((string) $account->code, '4455'))->values(),
            'expense' => $chartAccounts->filter(static fn ($account): bool => str_starts_with((string) $account->code, '6'))->values(),
            'settlement' => $chartAccounts->filter(static fn ($account): bool => str_starts_with((string) $account->code, '5'))->values(),
        ];
        $disposalMappings = $chartReady
            ? PcscFixedAssetDisposalAccountMappingSet::query()->where('chart_version_id', $chart->getKey())
                ->where('status', 'approved')->orderByDesc('approved_at')->get()
            : collect();
        $disposalMappingDrafts = $chartReady
            ? PcscFixedAssetDisposalAccountMappingSet::query()->where('chart_version_id', $chart->getKey())
                ->where('status', 'draft')->orderByDesc('created_at')->get()
            : collect();
        $assets = AccountingFixedAssetAcquisition::query()
            ->where('cooperative_id', $cooperativeId)->where('status', 'approved')
            ->whereNotIn('asset_reference', AccountingFixedAssetDisposal::query()
                ->select('asset_reference')->where('cooperative_id', $cooperativeId))
            ->orderBy('asset_reference')->get(['asset_reference', 'asset_label', 'acquisition_date', 'acquisition_cost', 'asset_account_code']);
        $entries = JournalEntry::query()->where('cooperative_id', $cooperativeId)->where('status', 'posted')
            ->orderByDesc('accounting_date')->orderByDesc('id')->paginate(50)->withQueryString();

        return view('backoffice.accounting.fixed-assets.disposals.create', compact(
            'cooperative',
            'assets',
            'entries',
            'chartReady',
            'chart',
            'accountChoices',
            'disposalMappings',
            'disposalMappingDrafts',
        ) + [
            'canCreateDisposalMapping' => $request->user()->hasPermission('accounting.fixed_assets.disposal.create'),
            'canApproveDisposalMapping' => $request->user()->hasPermission('accounting.fixed_assets.disposal.approve'),
        ]);
    }

    public function storeDisposalAccountMapping(
        Request $request,
        string $cooperativeId,
        PcscFixedAssetDisposalAccountMappingRegistry $registry,
    ): RedirectResponse {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.disposal.create');
        $settings = CooperativeSettings::query()->where('cooperative_id', $cooperativeId)->firstOrFail();
        $chart = $settings->accountingChartVersion;
        if ($chart?->isPublished() !== true) {
            throw ValidationException::withMessages(['title' => 'La coopérative doit disposer d’un plan comptable publié et validé.']);
        }

        $data = $request->validate([
            'version_code' => ['required', 'string', 'max:40', 'regex:/\\A[A-Za-z0-9][A-Za-z0-9._-]{0,39}\\z/'],
            'title' => ['required', 'string', 'max:160'],
            'receivable_account_code' => ['required', 'string', 'regex:/\\A3481\\d{0,8}\\z/'],
            'disposal_revenue_account_code' => ['required', 'string', 'regex:/\\A75\\d{1,10}\\z/'],
            'vat_payable_account_code' => ['required', 'string', 'regex:/\\A4455\\d{0,8}\\z/'],
            'disposal_cost_expense_account_code' => ['required', 'string', 'regex:/\\A6\\d{2,11}\\z/'],
            'disposal_cost_settlement_account_code' => ['required', 'string', 'regex:/\\A5\\d{2,11}\\z/'],
        ]);

        try {
            $registry->createDraft(
                (string) $chart->getKey(),
                $data['version_code'],
                $data['title'],
                [
                    'receivable_account_code' => $data['receivable_account_code'],
                    'disposal_revenue_account_code' => $data['disposal_revenue_account_code'],
                    'vat_payable_account_code' => $data['vat_payable_account_code'],
                    'disposal_cost_expense_account_code' => $data['disposal_cost_expense_account_code'],
                    'disposal_cost_settlement_account_code' => $data['disposal_cost_settlement_account_code'],
                ],
                (string) $request->user()->getKey(),
                'Mapping de cession configuré depuis le plan comptable publié '.$chart->version_code,
                $chart->source_sha256,
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['receivable_account_code' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.fixed-assets.disposals.create', $cooperativeId)
            ->with('status', 'Le mapping de cession a été créé en brouillon. Un autre utilisateur autorisé doit l’approuver.');
    }

    public function approveDisposalAccountMapping(
        Request $request,
        string $cooperativeId,
        string $mappingSetId,
        PcscFixedAssetDisposalAccountMappingRegistry $registry,
    ): RedirectResponse {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.disposal.approve');
        $settings = CooperativeSettings::query()->where('cooperative_id', $cooperativeId)->firstOrFail();
        $chart = $settings->accountingChartVersion;
        abort_unless($chart?->isPublished() === true, 422);
        $mapping = PcscFixedAssetDisposalAccountMappingSet::query()
            ->where('chart_version_id', $chart->getKey())
            ->whereKey($mappingSetId)
            ->where('status', 'draft')
            ->firstOrFail();
        if (is_string($mapping->created_by) && (string) $mapping->created_by === (string) $request->user()->getKey()) {
            throw ValidationException::withMessages(['approval_evidence' => 'Le créateur du mapping ne peut pas approuver son propre mapping.']);
        }
        $data = $request->validate(['approval_evidence' => ['required', 'string', 'min:3', 'max:2000']]);

        try {
            $registry->approve($mappingSetId, (string) $request->user()->getKey(), $data['approval_evidence']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['approval_evidence' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.fixed-assets.disposals.create', $cooperativeId)
            ->with('status', 'Le mapping des cinq rôles de cession a été approuvé.');
    }

    public function storeDisposal(Request $request, string $cooperativeId, PcscFixedAssetDisposalRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.disposal.create');
        $data = $request->validate([
            'asset_reference' => ['required', 'string', 'max:80'],
            'asset_label' => ['required', 'string', 'max:160'],
            'disposal_date' => ['required', 'date_format:Y-m-d'],
            'acquisition_cost' => ['required', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'accumulated_depreciation' => ['required', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'accumulated_impairment' => ['required', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'disposal_proceeds' => ['nullable', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'disposal_costs' => ['nullable', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'disposal_vat' => ['nullable', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'proceeds_journal_entry_id' => ['nullable', 'required_with:disposal_proceeds', 'ulid'],
            'disposal_costs_journal_entry_id' => ['nullable', Rule::requiredIf(fn (): bool => is_string($request->input('disposal_costs')) && preg_match('/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/', $request->input('disposal_costs')) === 1 && (float) $request->input('disposal_costs') > 0), 'ulid'],
            'disposal_account_mapping_set_id' => ['nullable', 'required_with:disposal_proceeds', 'ulid'],
            'asset_account_code' => ['required', 'string', 'regex:/\\A2\\d{2,11}\\z/'],
            'accumulated_depreciation_account_code' => ['required', 'string', 'regex:/\\A28\\d{1,10}\\z/'],
            'impairment_account_code' => ['required', 'string', 'regex:/\\A29\\d{1,10}\\z/'],
            'disposal_journal_entry_id' => ['required', 'ulid'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $file = $data['evidence'];
        $directory = 'accounting/fixed-assets/'.$cooperativeId.'/disposals';
        $path = $file->storeAs($directory, (string) Str::ulid().'.'.$file->extension(), 'local');
        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages(['evidence' => 'Le justificatif n’a pas pu être enregistré.']);
        }
        $hash = hash_file('sha256', Storage::disk('local')->path($path));
        if (! is_string($hash)) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['evidence' => 'Le justificatif ne peut pas être vérifié.']);
        }

        try {
            $registry->createDraft([
                'cooperative_id' => $cooperativeId,
                'asset_reference' => $data['asset_reference'],
                'asset_label' => $data['asset_label'],
                'disposal_date' => $data['disposal_date'],
                'acquisition_cost' => $data['acquisition_cost'],
                'accumulated_depreciation' => $data['accumulated_depreciation'],
                'accumulated_impairment' => $data['accumulated_impairment'],
                'disposal_proceeds' => $data['disposal_proceeds'] ?? null,
                'disposal_costs' => $data['disposal_costs'] ?? null,
                'disposal_vat' => $data['disposal_vat'] ?? null,
                'proceeds_journal_entry_id' => $data['proceeds_journal_entry_id'] ?? null,
                'disposal_costs_journal_entry_id' => $data['disposal_costs_journal_entry_id'] ?? null,
                'disposal_account_mapping_set_id' => $data['disposal_account_mapping_set_id'] ?? null,
                'asset_account_code' => $data['asset_account_code'],
                'accumulated_depreciation_account_code' => $data['accumulated_depreciation_account_code'],
                'impairment_account_code' => $data['impairment_account_code'],
                'disposal_journal_entry_id' => $data['disposal_journal_entry_id'],
                'evidence_reference' => $path,
                'evidence_sha256' => $hash,
                'created_by' => (string) $request->user()->getKey(),
            ]);
        } catch (InvalidArgumentException $exception) {
            Storage::disk('local')->delete($path);
            $field = str_contains(strtolower($exception->getMessage()), 'mapping')
                ? 'disposal_account_mapping_set_id'
                : 'disposal_journal_entry_id';
            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'Le brouillon de sortie a été créé et attend une approbation indépendante.');
    }

    public function updateDisposalFinancialTerms(
        Request $request,
        string $cooperativeId,
        string $disposalId,
        PcscFixedAssetDisposalRegistry $registry,
    ): RedirectResponse {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.disposal.create');
        $data = $request->validate([
            'disposal_proceeds' => ['nullable', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'disposal_costs' => ['nullable', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'disposal_vat' => ['nullable', 'string', 'regex:/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/'],
            'proceeds_journal_entry_id' => ['nullable', 'required_with:disposal_proceeds', 'ulid'],
            'disposal_costs_journal_entry_id' => ['nullable', Rule::requiredIf(fn (): bool => is_string($request->input('disposal_costs')) && preg_match('/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/', $request->input('disposal_costs')) === 1 && (float) $request->input('disposal_costs') > 0), 'ulid'],
            'disposal_account_mapping_set_id' => ['nullable', 'required_with:disposal_proceeds', 'ulid'],
        ]);

        try {
            $registry->updateDraftFinancialTerms($cooperativeId, $disposalId, [
                'disposal_proceeds' => $data['disposal_proceeds'] ?? null,
                'disposal_costs' => $data['disposal_costs'] ?? null,
                'disposal_vat' => $data['disposal_vat'] ?? null,
                'proceeds_journal_entry_id' => $data['proceeds_journal_entry_id'] ?? null,
                'disposal_costs_journal_entry_id' => $data['disposal_costs_journal_entry_id'] ?? null,
                'disposal_account_mapping_set_id' => $data['disposal_account_mapping_set_id'] ?? null,
            ]);
        } catch (InvalidArgumentException $exception) {
            $field = str_contains(strtolower($exception->getMessage()), 'mapping')
                ? 'disposal_account_mapping_set_id'
                : 'disposal_proceeds';
            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'Les paramètres financiers du brouillon de cession ont été mis à jour.');
    }

    public function approveDisposal(Request $request, string $cooperativeId, string $disposalId, PcscFixedAssetDisposalRegistry $registry): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.disposal.approve');
        $data = $request->validate(['approval_evidence' => ['required', 'string', 'min:3', 'max:2000']]);
        $disposal = AccountingFixedAssetDisposal::query()->where('cooperative_id', $cooperativeId)->whereKey($disposalId)->firstOrFail();
        if ((string) $disposal->created_by === (string) $request->user()->getKey()) {
            throw ValidationException::withMessages(['approval_evidence' => 'Le créateur du brouillon ne peut pas approuver sa propre sortie.']);
        }
        try {
            $registry->approve($disposalId, (string) $request->user()->getKey(), $data['approval_evidence']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['approval_evidence' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.fixed-assets.index', $cooperativeId)
            ->with('status', 'La sortie d’immobilisation a été approuvée.');
    }

    public function disposalEvidence(Request $request, string $cooperativeId, string $disposalId): StreamedResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.view');
        $disposal = AccountingFixedAssetDisposal::query()->where('cooperative_id', $cooperativeId)->whereKey($disposalId)->firstOrFail();
        $path = $disposal->evidence_reference;
        abort_unless(is_string($path)
            && str_starts_with($path, 'accounting/fixed-assets/'.$cooperativeId.'/disposals/')
            && Storage::disk('local')->exists($path), 404);
        $actualHash = hash_file('sha256', Storage::disk('local')->path($path));
        abort_unless(is_string($actualHash) && hash_equals((string) $disposal->evidence_sha256, $actualHash), 404);

        return Storage::disk('local')->download($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function reconciliation(Request $request, string $cooperativeId, PcscFixedAssetLedgerReconciliationService $ledger): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.fixed_assets.view');
        $filters = $request->validate(['as_of_date' => ['nullable', 'date_format:Y-m-d']]);
        $asOfDate = $filters['as_of_date'] ?? null;

        return view('backoffice.accounting.fixed-assets.reconciliation', [
            'cooperative' => $cooperative,
            'asOfDate' => $asOfDate,
            'registerAudit' => $ledger->reconcileApprovedRegisters($cooperativeId),
            'balances' => $ledger->reconcileApprovedRegisterBalances($cooperativeId, $asOfDate),
        ]);
    }

    private function authorizedCooperative(Request $request, string $cooperativeId, string $permission): Cooperative
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->hasPermission($permission), 403);

        if ($actor->hasRole('cooperative_admin')) {
            abort_unless($actor->cooperativeId() === $cooperativeId, 403);
        } elseif ($actor->hasRole('super_admin')) {
            abort_unless($actor->cooperatives()->whereKey($cooperativeId)->exists(), 403);
        } else {
            abort_unless($actor->hasRole('super_admin_root'), 403);
        }

        return Cooperative::query()->whereKey($cooperativeId)->firstOrFail();
    }
}
