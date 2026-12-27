<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Accounting\Models\AccountingPcscEticDisclosure;
use App\Domains\Accounting\Models\AccountingSupportingDocument;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Accounting\Services\AccountingSupportingDocumentService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AccountingSupportingDocumentController
{
    private const DOCUMENTABLES = [
        'journal_entry' => JournalEntry::class,
        'accounting_period' => AccountingPeriod::class,
        'fixed_asset_acquisition' => AccountingFixedAssetAcquisition::class,
        'fixed_asset_depreciation' => AccountingFixedAssetDepreciationEvent::class,
        'fixed_asset_impairment' => AccountingFixedAssetImpairmentEvent::class,
        'fixed_asset_disposal' => AccountingFixedAssetDisposal::class,
        'etic_disclosure' => AccountingPcscEticDisclosure::class,
    ];

    public function index(Request $request, string $cooperativeId): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId, 'accounting.documents.view');
        $documents = AccountingSupportingDocument::query()
            ->with('media')
            ->where('cooperative_id', $cooperativeId)
            ->where('status', 'active')
            ->orderByDesc('document_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('backoffice.accounting.documents.index', [
            'cooperative' => $cooperative,
            'documents' => $documents,
            'documentableTypes' => [
                'journal_entry' => 'Écriture comptable',
                'accounting_period' => 'Période comptable',
                'fixed_asset_acquisition' => 'Acquisition d’immobilisation',
                'fixed_asset_depreciation' => 'Amortissement',
                'fixed_asset_impairment' => 'Dépréciation',
                'fixed_asset_disposal' => 'Sortie d’immobilisation',
                'etic_disclosure' => 'Annexe ETIC',
            ],
            'canManageDocuments' => $request->user()->hasPermission('accounting.documents.manage'),
        ]);
    }

    public function store(
        Request $request,
        string $cooperativeId,
        AccountingSupportingDocumentService $documents,
    ): RedirectResponse {
        $this->authorizedCooperative($request, $cooperativeId, 'accounting.documents.manage');
        $data = $request->validate([
            'documentable_type' => ['required', 'string', 'in:'.implode(',', array_keys(self::DOCUMENTABLES))],
            'documentable_id' => ['required', 'string', 'ulid'],
            'document_type' => ['required', 'string', 'in:invoice,receipt,bank_statement,contract,tax_document,purchase_order,delivery_note,other'],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'document_date' => ['nullable', 'date_format:Y-m-d'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $documentableClass = self::DOCUMENTABLES[$data['documentable_type']];
        $documentable = $documentableClass::query()
            ->where('cooperative_id', $cooperativeId)
            ->whereKey($data['documentable_id'])
            ->firstOrFail();

        $documents->register(
            $request->user(),
            $cooperativeId,
            $documentable,
            $data,
            $request->file('file'),
        );

        return redirect()->route('backoffice.accounting.documents.index', $cooperativeId)
            ->with('status', 'La pièce justificative a été enregistrée dans le registre sécurisé.');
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
