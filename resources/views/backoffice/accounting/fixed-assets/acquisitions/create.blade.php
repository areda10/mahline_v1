@extends('layouts.admin')

@section('title', 'Nouvelle acquisition d’immobilisation')

@section('content')
<div class="page-header">
    <div><h1>Nouvelle acquisition</h1><p class="muted">Coopérative : {{ $cooperative->getKey() }}</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Retour au registre</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert"><strong>Vérifie les informations :</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<section class="card">
    <p>Le brouillon doit être lié à une écriture déjà comptabilisée, datée du même jour et portant exactement le coût brut au débit du compte d’immobilisation. Le justificatif sera conservé dans le stockage privé de MAHLINE.</p>
    <form method="POST" enctype="multipart/form-data" action="{{ route('backoffice.accounting.fixed-assets.acquisitions.store', $cooperative->getKey()) }}">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="asset_reference">Référence immobilisation</label><input id="asset_reference" name="asset_reference" maxlength="80" required value="{{ old('asset_reference') }}"></div>
            <div class="field"><label for="asset_label">Désignation</label><input id="asset_label" name="asset_label" maxlength="160" required value="{{ old('asset_label') }}"></div>
            <div class="field"><label for="acquisition_date">Date d’acquisition</label><input id="acquisition_date" type="date" name="acquisition_date" required value="{{ old('acquisition_date') }}"></div>
            <div class="field"><label for="acquisition_cost">Coût brut (MAD)</label><input id="acquisition_cost" name="acquisition_cost" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" required value="{{ old('acquisition_cost') }}"></div>
            <div class="field"><label for="asset_account_code">Compte d’immobilisation (classe 2)</label><input id="asset_account_code" name="asset_account_code" maxlength="12" pattern="2[0-9]{2,11}" required value="{{ old('asset_account_code') }}" placeholder="Ex. 2310"></div>
            <div class="field"><label for="acquisition_journal_entry_id">Écriture comptabilisée</label><select id="acquisition_journal_entry_id" name="acquisition_journal_entry_id" required><option value="">Choisir une écriture</option>@foreach ($entries as $entry)<option value="{{ $entry->getKey() }}" @selected(old('acquisition_journal_entry_id') === $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>@endforeach</select></div>
            <div class="field"><label for="evidence">Justificatif (PDF, JPG ou PNG, 10 Mo maximum)</label><input id="evidence" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></div>
        </div>
        <div class="form-actions"><button class="button" type="submit">Créer le brouillon</button></div>
    </form>
    <div class="pagination-wrap">{{ $entries->links() }}</div>
</section>
@endsection
