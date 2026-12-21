<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Models\AccountingJournal;
use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Accounting\Services\AccountingJournalConfigurationService;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use LogicException;

final class AccountingWorkspaceController
{
    public function index(Request $request, string $cooperativeId, AccountingPeriodService $periodService): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.configuration.view');
        $periods = AccountingPeriod::query()
            ->where('cooperative_id', $cooperativeId)
            ->orderByDesc('starts_on')
            ->paginate(20)
            ->withQueryString();
        $periodPreflights = $periods->getCollection()->mapWithKeys(
            fn (AccountingPeriod $period): array => [
                (string) $period->getKey() => $periodService->preClose((string) $period->getKey()),
            ],
        )->all();

        return view('backoffice.accounting.index', [
            'cooperative' => $cooperative,
            'journals' => AccountingJournal::query()
                ->where('cooperative_id', $cooperativeId)
                ->orderBy('code')
                ->get(),
            'periods' => $periods,
            'periodPreflights' => $periodPreflights,
            'canManageJournals' => $request->user()->hasPermission('accounting.journals.manage'),
            'canCreateEntries' => $request->user()->hasPermission('accounting.entries.create'),
            'canManagePeriods' => $request->user()->hasPermission('accounting.periods.manage'),
            'canClosePeriods' => $request->user()->hasPermission('accounting.periods.close'),
            'canViewReports' => $request->user()->hasPermission('accounting.reports.view'),
            'canViewDocuments' => $request->user()->hasPermission('accounting.documents.view'),
        ]);
    }

    public function storeJournal(Request $request, string $cooperativeId, AccountingJournalConfigurationService $journals): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.journals.manage');
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/\A[A-Z0-9_-]{1,12}\z/'],
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:sales,purchases,cash,bank,operations,miscellaneous'],
            'numbering_prefix' => ['required', 'string', 'regex:/\A[A-Z0-9_-]{1,12}\z/'],
        ]);

        try {
            $journals->create($cooperativeId, [...$data, 'is_active' => true]);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['code' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.index', $cooperativeId)
            ->with('status', 'Le journal comptable a été créé.');
    }

    public function updateJournal(Request $request, string $cooperativeId, string $journalId, AccountingJournalConfigurationService $journals): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.journals.manage');
        $journal = AccountingJournal::query()->where('cooperative_id', $cooperativeId)->whereKey($journalId)->firstOrFail();
        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:sales,purchases,cash,bank,operations,miscellaneous'],
            'numbering_prefix' => ['required', 'string', 'regex:/\A[A-Z0-9_-]{1,12}\z/'],
            'is_active' => ['required', 'boolean'],
        ]);

        try {
            $journals->update($cooperativeId, (string) $journal->getKey(), [
                ...$data,
                'is_active' => (bool) $data['is_active'],
            ]);
        } catch (InvalidArgumentException|LogicException $exception) {
            throw ValidationException::withMessages(['journal' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.index', $cooperativeId)
            ->with('status', 'La configuration du journal a été mise à jour.');
    }

    public function openPeriod(Request $request, string $cooperativeId, AccountingPeriodService $periods): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.periods.manage');
        $data = $request->validate([
            'period_code' => ['required', 'string', 'max:20', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);

        try {
            $periods->open(
                $cooperativeId,
                strtoupper($data['period_code']),
                $data['starts_on'],
                $data['ends_on'],
                (string) $request->user()->getKey(),
            );
        } catch (InvalidArgumentException|LogicException $exception) {
            throw ValidationException::withMessages(['period_code' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.index', $cooperativeId)
            ->with('status', 'La période comptable a été ouverte.');
    }

    public function requestPeriodClosure(Request $request, string $cooperativeId, string $periodId, AccountingPeriodService $periods): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.periods.close');
        $data = $request->validate([
            'closure_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $period = AccountingPeriod::query()->where('cooperative_id', $cooperativeId)->whereKey($periodId)->firstOrFail();

        try {
            $periods->requestClosure((string) $period->getKey(), (string) $request->user()->getKey(), $data['closure_note']);
        } catch (InvalidArgumentException|LogicException $exception) {
            throw ValidationException::withMessages(['closure_note' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.index', $cooperativeId)
            ->with('status', 'La demande de clôture a été transmise. Une approbation par un autre utilisateur est obligatoire.');
    }

    public function approvePeriodClosure(Request $request, string $cooperativeId, string $periodId, AccountingPeriodService $periods): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.periods.close');
        $period = AccountingPeriod::query()->where('cooperative_id', $cooperativeId)->whereKey($periodId)->firstOrFail();

        try {
            $periods->approveClosure((string) $period->getKey(), (string) $request->user()->getKey());
        } catch (LogicException|InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['closure_approval' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.index', $cooperativeId)
            ->with('status', 'La clôture a été approuvée par un second utilisateur. L’instantané comptable SHA-256 est enregistré.');
    }

    public function rejectPeriodClosure(Request $request, string $cooperativeId, string $periodId, AccountingPeriodService $periods): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.periods.close');
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $period = AccountingPeriod::query()->where('cooperative_id', $cooperativeId)->whereKey($periodId)->firstOrFail();

        try {
            $periods->rejectClosure((string) $period->getKey(), (string) $request->user()->getKey(), $data['rejection_reason']);
        } catch (LogicException|InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['rejection_reason' => $exception->getMessage()]);
        }

        return redirect()->route('backoffice.accounting.index', $cooperativeId)
            ->with('status', 'La demande de clôture a été refusée. La période est de nouveau ouverte et la décision est tracée.');
    }

    public function verifyPeriodClosureSnapshot(Request $request, string $cooperativeId, string $periodId, AccountingPeriodService $periods): RedirectResponse
    {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.configuration.view');
        $period = AccountingPeriod::query()->where('cooperative_id', $cooperativeId)->whereKey($periodId)->firstOrFail();

        if (! $periods->verifyClosureSnapshot((string) $period->getKey())) {
            return redirect()->route('backoffice.accounting.index', $cooperativeId)
                ->withErrors(['closure_snapshot' => 'Échec de vérification de l’intégrité de l’instantané de clôture.']);
        }

        return redirect()->route('backoffice.accounting.index', $cooperativeId)
            ->with('status', 'Intégrité de l’instantané vérifiée : SHA-256 conforme.');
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
