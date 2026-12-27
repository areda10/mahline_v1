@extends('layouts.admin')

@section('title', 'Nouvelle sortie d’immobilisation')

@section('content')
<div class="page-header">
    <div><h1>Nouvelle sortie d’immobilisation</h1><p class="muted">Coopérative : {{ $cooperative->getKey() }}</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Retour au registre</a>
</div>
@if ($errors->any())
    <div class="alert alert-error" role="alert"><strong>Action non effectuée :</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<section class="card">
    <h2>Mapping PCSC des cinq rôles de cession</h2>
    @if (!$chartReady)
        <p class="alert alert-warning">Aucun plan comptable publié et validé n’est configuré pour cette coopérative. Les paramètres financiers de cession restent indisponibles.</p>
    @else
        <p class="muted">Les comptes sont sélectionnés dans la version publiée {{ $chart->version_code }}. Un mapping créé doit être approuvé par un autre utilisateur disposant du droit d’approbation avant de pouvoir être utilisé.</p>
        @if ($disposalMappings->isNotEmpty())
            <h3>Mappings approuvés et utilisables</h3>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Version</th><th>Créance débit</th><th>Produit crédit</th><th>TVA crédit</th><th>Frais débit</th><th>Règlement crédit</th></tr></thead>
                    <tbody>
                    @foreach ($disposalMappings as $mapping)
                        <tr>
                            <td>{{ $mapping->version_code }} — {{ $mapping->title }}</td>
                            <td>{{ $mapping->receivable_account_code }}</td>
                            <td>{{ $mapping->disposal_revenue_account_code }}</td>
                            <td>{{ $mapping->vat_payable_account_code }}</td>
                            <td>{{ $mapping->disposal_cost_expense_account_code }}</td>
                            <td>{{ $mapping->disposal_cost_settlement_account_code }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="alert alert-warning">Aucun mapping approuvé. Configure les cinq comptes ci-dessous, puis fais approuver le brouillon par un autre utilisateur.</p>
        @endif

        @if ($disposalMappingDrafts->isNotEmpty())
            <h3>Mappings en attente d’approbation</h3>
            @foreach ($disposalMappingDrafts as $mapping)
                <div class="card">
                    <p><strong>{{ $mapping->version_code }} — {{ $mapping->title }}</strong></p>
                    <p class="muted">Créance {{ $mapping->receivable_account_code }} · Produit {{ $mapping->disposal_revenue_account_code }} · TVA {{ $mapping->vat_payable_account_code }} · Frais {{ $mapping->disposal_cost_expense_account_code }} · Règlement {{ $mapping->disposal_cost_settlement_account_code }}</p>
                    @if ($canApproveDisposalMapping && (string) $mapping->created_by !== (string) auth()->id())
                        <form method="POST" action="{{ route('backoffice.accounting.fixed-assets.disposals.account-mappings.approve', [$cooperative->getKey(), $mapping->getKey()]) }}">
                            @csrf
                            <div class="field"><label for="mapping_approval_evidence_{{ $mapping->getKey() }}">Preuve d’approbation</label><textarea id="mapping_approval_evidence_{{ $mapping->getKey() }}" name="approval_evidence" required minlength="3" maxlength="2000"></textarea></div>
                            <button class="button" type="submit">Approuver ce mapping</button>
                        </form>
                    @endif
                </div>
            @endforeach
        @endif

        @if ($canCreateDisposalMapping)
            <details>
                <summary>Créer un mapping de comptes de cession</summary>
                <form method="POST" action="{{ route('backoffice.accounting.fixed-assets.disposals.account-mappings.store', $cooperative->getKey()) }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field"><label for="mapping_version_code">Code de version</label><input id="mapping_version_code" name="version_code" maxlength="40" required value="{{ old('version_code') }}" placeholder="DISP-PCSC-V1"></div>
                        <div class="field"><label for="mapping_title">Titre</label><input id="mapping_title" name="title" maxlength="160" required value="{{ old('title', 'Mapping cession immobilisations') }}"></div>
                        <div class="field"><label for="receivable_account_code">1. Créance sur cession — débit (famille 3481)</label><select id="receivable_account_code" name="receivable_account_code" required><option value="">Choisir un compte validé</option>@foreach ($accountChoices['receivable'] as $account)<option value="{{ $account->code }}" @selected(old('receivable_account_code') === $account->code)>{{ $account->code }} — {{ $account->label_official_fr }}</option>@endforeach</select></div>
                        <div class="field"><label for="disposal_revenue_account_code">2. Produit de cession — crédit ({{ $chart->accounting_model === 'normal' ? '7512/7513/7514' : 'famille 75 du modèle simplifié' }})</label><select id="disposal_revenue_account_code" name="disposal_revenue_account_code" required><option value="">Choisir selon la nature de l’actif</option>@foreach ($accountChoices['revenue'] as $account)<option value="{{ $account->code }}" @selected(old('disposal_revenue_account_code') === $account->code)>{{ $account->code }} — {{ $account->label_official_fr }}</option>@endforeach</select></div>
                        <div class="field"><label for="vat_payable_account_code">3. TVA à reverser — crédit (famille 4455)</label><select id="vat_payable_account_code" name="vat_payable_account_code" required><option value="">Choisir un compte validé</option>@foreach ($accountChoices['vat'] as $account)<option value="{{ $account->code }}" @selected(old('vat_payable_account_code') === $account->code)>{{ $account->code }} — {{ $account->label_official_fr }}</option>@endforeach</select></div>
                        <div class="field"><label for="disposal_cost_expense_account_code">4. Frais de cession — débit (classe 6)</label><select id="disposal_cost_expense_account_code" name="disposal_cost_expense_account_code" required><option value="">Choisir selon la nature des frais</option>@foreach ($accountChoices['expense'] as $account)<option value="{{ $account->code }}" @selected(old('disposal_cost_expense_account_code') === $account->code)>{{ $account->code }} — {{ $account->label_official_fr }}</option>@endforeach</select><small>Ne pas confondre avec le compte de VNC 651x de l’écriture de sortie d’actif.</small></div>
                        <div class="field"><label for="disposal_cost_settlement_account_code">5. Règlement des frais — crédit (classe 5)</label><select id="disposal_cost_settlement_account_code" name="disposal_cost_settlement_account_code" required><option value="">Choisir le compte de trésorerie</option>@foreach ($accountChoices['settlement'] as $account)<option value="{{ $account->code }}" @selected(old('disposal_cost_settlement_account_code') === $account->code)>{{ $account->code }} — {{ $account->label_official_fr }}</option>@endforeach</select></div>
                    </div>
                    <button class="button" type="submit">Créer le mapping en brouillon</button>
                </form>
            </details>
        @endif
    @endif
</section>
<section class="card">
    <p>La sortie doit être appuyée par une écriture comptable postée à la date de sortie. Le coût brut, les amortissements et dépréciations sont contrôlés par le registre. Le responsable de la coopérative peut renseigner le prix de cession, les frais et la TVA ; ces paramètres sont conservés avec le brouillon et contrôlés avant approbation. La plus ou moins-value ETIC est calculée hors TVA : prix de cession HT diminué des frais de cession et de la VNC.</p>
    @if ($assets->isEmpty())
        <p class="muted">Aucune immobilisation approuvée sans dossier de sortie existant n’est disponible.</p>
    @else
    <form method="POST" enctype="multipart/form-data" action="{{ route('backoffice.accounting.fixed-assets.disposals.store', $cooperative->getKey()) }}">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="asset_reference">Immobilisation</label><select id="asset_reference" name="asset_reference" required><option value="">Choisir</option>@foreach ($assets as $asset)<option value="{{ $asset->asset_reference }}" @selected(old('asset_reference') === $asset->asset_reference)>{{ $asset->asset_reference }} — {{ $asset->asset_label }} ({{ $asset->acquisition_cost }} MAD)</option>@endforeach</select></div>
            <div class="field"><label for="asset_label">Désignation du registre</label><input id="asset_label" name="asset_label" maxlength="160" required value="{{ old('asset_label') }}"></div>
            <div class="field"><label for="disposal_date">Date de sortie</label><input id="disposal_date" type="date" name="disposal_date" required value="{{ old('disposal_date') }}"></div>
            <div class="field"><label for="acquisition_cost">Coût brut (MAD)</label><input id="acquisition_cost" name="acquisition_cost" inputmode="decimal" required value="{{ old('acquisition_cost') }}"></div>
            <div class="field"><label for="accumulated_depreciation">Amortissements cumulés approuvés (MAD)</label><input id="accumulated_depreciation" name="accumulated_depreciation" inputmode="decimal" required value="{{ old('accumulated_depreciation', '0.00') }}"></div>
            <div class="field"><label for="accumulated_impairment">Dépréciations cumulées approuvées (MAD)</label><input id="accumulated_impairment" name="accumulated_impairment" inputmode="decimal" required value="{{ old('accumulated_impairment', '0.00') }}"></div>
            <div class="field"><label for="asset_account_code">Compte immobilisation (classe 2)</label><input id="asset_account_code" name="asset_account_code" maxlength="12" pattern="2[0-9]{2,11}" required value="{{ old('asset_account_code') }}"></div>
            <div class="field"><label for="accumulated_depreciation_account_code">Compte amortissements (classe 28)</label><input id="accumulated_depreciation_account_code" name="accumulated_depreciation_account_code" maxlength="12" pattern="28[0-9]{1,10}" required value="{{ old('accumulated_depreciation_account_code') }}"></div>
            <div class="field"><label for="impairment_account_code">Compte dépréciations (classe 29)</label><input id="impairment_account_code" name="impairment_account_code" maxlength="12" pattern="29[0-9]{1,10}" required value="{{ old('impairment_account_code') }}"></div>
            <fieldset class="field" style="grid-column: 1 / -1">
                <legend>Paramètres de cession — renseignés par la coopérative</legend>
                <div class="form-grid">
                    <div class="field"><label for="disposal_proceeds">Prix de cession HT (MAD)</label><input id="disposal_proceeds" name="disposal_proceeds" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ old('disposal_proceeds') }}" placeholder="Ex. 15000.00"><small>Montant hors TVA. Laisser vide si la cession n’est pas encore facturée.</small></div>
                    <div class="field"><label for="disposal_costs">Frais de cession (MAD)</label><input id="disposal_costs" name="disposal_costs" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ old('disposal_costs') }}" placeholder="0.00"><small>Montant des frais retenu en charge et réglé pour le même montant. En V1, les factures avec TVA récupérable ou retenue à la source doivent être traitées séparément et ne sont pas couvertes par cette écriture simplifiée.</small></div>
                    <div class="field"><label for="disposal_vat">TVA sur cession (MAD)</label><input id="disposal_vat" name="disposal_vat" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ old('disposal_vat') }}" placeholder="0.00"><small>Montant de TVA déclaré sur la facture ; distinct du prix HT.</small></div>
                    <div class="field"><label for="proceeds_journal_entry_id">Écriture de vente postée</label><select id="proceeds_journal_entry_id" name="proceeds_journal_entry_id"><option value="">À rattacher lorsque l’écriture est postée</option>@foreach ($entries as $entry)<option value="{{ $entry->getKey() }}" @selected(old('proceeds_journal_entry_id') === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>@endforeach</select></div>
                    <div class="field"><label for="disposal_account_mapping_set_id">Mapping des cinq comptes approuvé</label><select id="disposal_account_mapping_set_id" name="disposal_account_mapping_set_id"><option value="">Obligatoire avec un prix de cession</option>@foreach ($disposalMappings as $mapping)<option value="{{ $mapping->getKey() }}" @selected(old('disposal_account_mapping_set_id') === (string) $mapping->getKey())>{{ $mapping->version_code }} — {{ $mapping->title }} (créance {{ $mapping->receivable_account_code }}, produit {{ $mapping->disposal_revenue_account_code }}, TVA {{ $mapping->vat_payable_account_code }}, frais {{ $mapping->disposal_cost_expense_account_code }}, règlement {{ $mapping->disposal_cost_settlement_account_code }})</option>@endforeach</select></div>
                    <div class="field"><label for="disposal_costs_journal_entry_id">Écriture des frais de cession postée</label><select id="disposal_costs_journal_entry_id" name="disposal_costs_journal_entry_id"><option value="">Obligatoire si les frais sont supérieurs à zéro</option>@foreach ($entries as $entry)<option value="{{ $entry->getKey() }}" @selected(old('disposal_costs_journal_entry_id') === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>@endforeach</select></div>
                </div>
            </fieldset>
            <div class="field"><label for="disposal_journal_entry_id">Écriture de sortie postée</label><select id="disposal_journal_entry_id" name="disposal_journal_entry_id" required><option value="">Choisir une écriture</option>@foreach ($entries as $entry)<option value="{{ $entry->getKey() }}" @selected(old('disposal_journal_entry_id') === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>@endforeach</select></div>
            <div class="field"><label for="evidence">Acte de cession / PV / justificatif (PDF, JPG ou PNG, 10 Mo max.)</label><input id="evidence" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></div>
        </div>
        <div class="form-actions"><button class="button" type="submit">Créer le brouillon de sortie</button></div>
    </form>
    <div class="pagination-wrap">{{ $entries->links() }}</div>
    @endif
</section>
@endsection
