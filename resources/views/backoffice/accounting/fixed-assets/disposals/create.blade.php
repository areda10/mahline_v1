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
                    <div class="field"><label for="disposal_costs">Frais de cession (MAD)</label><input id="disposal_costs" name="disposal_costs" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ old('disposal_costs') }}" placeholder="0.00"><small>Frais directement liés à la cession, hors TVA récupérable.</small></div>
                    <div class="field"><label for="disposal_vat">TVA sur cession (MAD)</label><input id="disposal_vat" name="disposal_vat" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ old('disposal_vat') }}" placeholder="0.00"><small>Montant de TVA déclaré sur la facture ; distinct du prix HT.</small></div>
                    <div class="field"><label for="proceeds_journal_entry_id">Écriture de vente postée</label><select id="proceeds_journal_entry_id" name="proceeds_journal_entry_id"><option value="">À rattacher lorsque l’écriture est postée</option>@foreach ($entries as $entry)<option value="{{ $entry->getKey() }}" @selected(old('proceeds_journal_entry_id') === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>@endforeach</select></div>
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
