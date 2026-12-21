@extends('layouts.admin')

@section('title', 'Nouvelle dépréciation')

@section('content')
<div class="page-header">
    <div><h1>Nouvelle dépréciation</h1><p class="muted">Coopérative : {{ $cooperative->getKey() }}</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Retour au registre</a>
</div>

@if ($errors->any())
    <div class="alert alert-error" role="alert"><strong>Action non effectuée :</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<section class="card">
    <p>La dépréciation correspond à une perte de valeur documentée et distincte de l’amortissement planifié. Le montant doit être déterminé et justifié par l’évaluation comptable ; MAHLINE vérifie les plafonds du registre, les comptes PCSC et l’écriture postée, sans produire automatiquement une estimation de valeur recouvrable.</p>
    @if ($assets->isEmpty())
        <p class="muted">Aucune immobilisation approuvée et encore en service n’est disponible.</p>
    @else
    <form method="POST" enctype="multipart/form-data" action="{{ route('backoffice.accounting.fixed-assets.impairments.store', $cooperative->getKey()) }}">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="asset_reference">Immobilisation approuvée</label>
                <select id="asset_reference" name="asset_reference" required>
                    <option value="">Choisir une immobilisation</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->asset_reference }}" @selected(old('asset_reference') === $asset->asset_reference)>{{ $asset->asset_reference }} — {{ $asset->asset_label }} ({{ $asset->acquisition_cost }} MAD)</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="impairment_date">Date de constatation</label><input id="impairment_date" type="date" name="impairment_date" required value="{{ old('impairment_date') }}"></div>
            <div class="field"><label for="impairment_amount">Montant de la dépréciation (MAD)</label><input id="impairment_amount" name="impairment_amount" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" required value="{{ old('impairment_amount') }}"></div>
            <div class="field"><label for="expense_account_code">Compte de charge (classe 6)</label><input id="expense_account_code" name="expense_account_code" maxlength="12" pattern="6[0-9]{2,11}" required value="{{ old('expense_account_code') }}" placeholder="Ex. 6812"></div>
            <div class="field"><label for="accumulated_impairment_account_code">Dépréciations cumulées (classe 29)</label><input id="accumulated_impairment_account_code" name="accumulated_impairment_account_code" maxlength="12" pattern="29[0-9]{1,10}" required value="{{ old('accumulated_impairment_account_code') }}" placeholder="Ex. 2910"></div>
            <div class="field">
                <label for="journal_entry_id">Écriture de dépréciation postée</label>
                <select id="journal_entry_id" name="journal_entry_id" required>
                    <option value="">Choisir une écriture</option>
                    @foreach ($entries as $entry)
                        <option value="{{ $entry->getKey() }}" @selected(old('journal_entry_id') === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="evidence">Rapport d’évaluation / justificatif (PDF, JPG ou PNG, 10 Mo maximum)</label><input id="evidence" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></div>
        </div>
        <div class="form-actions"><button class="button" type="submit">Créer le brouillon de dépréciation</button></div>
    </form>
    <div class="pagination-wrap">{{ $entries->links() }}</div>
    @endif
</section>
@endsection
