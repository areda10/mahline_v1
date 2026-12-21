@extends('layouts.admin')

@section('title', 'Nouvelle écriture comptable')

@section('content')
<div class="container">
    <div class="page-header">
        <div>
            <h1>Nouvelle écriture comptable</h1>
            <p class="muted">Coopérative : {{ $cooperative->name }} — devise unique : MAD</p>
        </div>
        <a class="button button-secondary" href="{{ route('backoffice.accounting.entries.index', $cooperative->getKey()) }}">Retour aux écritures</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Écriture non comptabilisée :</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if($journals->isEmpty())
        <div class="alert alert-error" role="alert">Aucun journal actif n’est configuré pour cette coopérative.</div>
    @elseif($accounts->isEmpty())
        <div class="alert alert-error" role="alert">Aucun plan comptable publié et validé n’est configuré pour cette coopérative.</div>
    @else
        <section class="card">
            <p class="muted">La soumission comptabilise immédiatement l’écriture. Elle doit être équilibrée, utiliser des comptes autorisés du plan PCSC actif et appartenir à une période ouverte. Une écriture comptabilisée est immuable ; toute correction ultérieure passe par une contrepassation.</p>
            <form method="POST" action="{{ route('backoffice.accounting.entries.store', $cooperative->getKey()) }}">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
                    <div class="field">
                        <label for="journal-code">Journal</label>
                        <select id="journal-code" name="journal_code" required>
                            @foreach($journals as $journal)
                                <option value="{{ $journal->code }}" @selected(old('journal_code') === $journal->code)>{{ $journal->code }} — {{ $journal->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="accounting-date">Date comptable</label>
                        <input id="accounting-date" type="date" name="accounting_date" value="{{ old('accounting_date', $defaultDate) }}" required>
                    </div>
                    <div class="field">
                        <label for="entry-description">Libellé général</label>
                        <input id="entry-description" type="text" name="description" value="{{ old('description') }}" maxlength="500">
                    </div>
                </div>

                <h2>Lignes comptables</h2>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Compte PCSC</th><th>Débit (MAD)</th><th>Crédit (MAD)</th><th>Libellé ligne</th><th>Auxiliaire</th><th>Référence</th><th>Catégorie</th></tr></thead>
                        <tbody>
                        @for($index = 0; $index < 8; $index++)
                            <tr>
                                <td>
                                    <select name="lines[{{ $index }}][account_code]">
                                        <option value="">— Compte —</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->code }}" @selected(old("lines.$index.account_code") === $account->code)>{{ $account->code }} — {{ $account->label_official_fr }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input aria-label="Débit ligne {{ $index + 1 }}" type="number" name="lines[{{ $index }}][debit]" min="0" step="0.01" value="{{ old("lines.$index.debit") }}"></td>
                                <td><input aria-label="Crédit ligne {{ $index + 1 }}" type="number" name="lines[{{ $index }}][credit]" min="0" step="0.01" value="{{ old("lines.$index.credit") }}"></td>
                                <td><input aria-label="Libellé ligne {{ $index + 1 }}" type="text" name="lines[{{ $index }}][description]" maxlength="500" value="{{ old("lines.$index.description") }}"></td>
                                <td>
                                    <select aria-label="Type auxiliaire ligne {{ $index + 1 }}" name="lines[{{ $index }}][auxiliary_type]">
                                        <option value="">—</option>
                                        @foreach(['customer','supplier','member','employee','other'] as $type)
                                            <option value="{{ $type }}" @selected(old("lines.$index.auxiliary_type") === $type)>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input aria-label="Référence auxiliaire ligne {{ $index + 1 }}" type="text" name="lines[{{ $index }}][auxiliary_id]" maxlength="100" value="{{ old("lines.$index.auxiliary_id") }}"></td>
                                <td><input aria-label="Catégorie opération ligne {{ $index + 1 }}" type="text" name="lines[{{ $index }}][operation_category_code]" maxlength="1" value="{{ old("lines.$index.operation_category_code") }}"></td>
                            </tr>
                        @endfor
                        </tbody>
                    </table>
                </div>
                <p class="muted">Renseigne au minimum deux lignes. Les lignes entièrement vides sont ignorées. Les comptes collectifs et comptes à ventilation exigent les références et dimensions configurées dans le plan comptable.</p>
                <button class="button button-danger" type="submit">Valider et comptabiliser</button>
            </form>
        </section>
    @endif
</div>
@endsection
