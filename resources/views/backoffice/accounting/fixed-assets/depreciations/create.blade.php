@extends('layouts.admin')

@section('title', 'Nouvel amortissement')

@section('content')
<div class="page-header">
    <div><h1>Nouvel amortissement</h1><p class="muted">Coopérative : {{ $cooperative->getKey() }}</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Retour au registre</a>
</div>

@if ($errors->any())
    <div class="alert alert-error" role="alert"><strong>Action non effectuée :</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<section class="card">
    <p>Le montant est calculé et validé en amont par la personne responsable de la comptabilité. MAHLINE contrôle la cohérence du registre et de l’écriture postée ; cette interface ne détermine pas automatiquement la durée, la méthode, la valeur résiduelle ou le taux légal d’amortissement.</p>
    @if ($assets->isEmpty())
        <p class="muted">Aucune immobilisation approuvée et encore en service n’est disponible pour un nouvel amortissement.</p>
    @else
    <form method="POST" enctype="multipart/form-data" action="{{ route('backoffice.accounting.fixed-assets.depreciations.store', $cooperative->getKey()) }}">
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
            <div class="field"><label for="period_start">Début de période</label><input id="period_start" type="date" name="period_start" required value="{{ old('period_start') }}"></div>
            <div class="field"><label for="period_end">Fin de période</label><input id="period_end" type="date" name="period_end" required value="{{ old('period_end') }}"></div>
            <div class="field"><label for="depreciation_amount">Montant d’amortissement (MAD)</label><input id="depreciation_amount" name="depreciation_amount" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" required value="{{ old('depreciation_amount') }}"></div>
            <div class="field"><label for="expense_account_code">Compte de charge (classe 6)</label><input id="expense_account_code" name="expense_account_code" maxlength="12" pattern="6[0-9]{2,11}" required value="{{ old('expense_account_code') }}" placeholder="Ex. 6811"></div>
            <div class="field"><label for="accumulated_depreciation_account_code">Amortissements cumulés (classe 28)</label><input id="accumulated_depreciation_account_code" name="accumulated_depreciation_account_code" maxlength="12" pattern="28[0-9]{1,10}" required value="{{ old('accumulated_depreciation_account_code') }}" placeholder="Ex. 2810"></div>
            <div class="field">
                <label for="journal_entry_id">Écriture d’amortissement postée</label>
                <select id="journal_entry_id" name="journal_entry_id" required>
                    <option value="">Choisir une écriture</option>
                    @foreach ($entries as $entry)
                        <option value="{{ $entry->getKey() }}" @selected(old('journal_entry_id') === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="evidence">Justificatif (PDF, JPG ou PNG, 10 Mo maximum)</label><input id="evidence" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></div>
        </div>
        <div class="form-actions"><button class="button" type="submit">Créer le brouillon d’amortissement</button></div>
    </form>
    <div class="pagination-wrap">{{ $entries->links() }}</div>
    @endif
</section>
@endsection
