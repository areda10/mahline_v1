@extends('layouts.admin')

@section('title', 'Consultation des écritures comptables')

@section('content')
<div class="container">
    <div class="page-header">
        <div>
            <h1>Écritures comptables</h1>
            <p class="muted">Coopérative : {{ $cooperative->name }}</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('backoffice.accounting.index', $cooperative->getKey()) }}">Configuration comptable</a>
            <a class="button" href="{{ route('backoffice.accounting.reports', $cooperative->getKey()) }}">Grand livre et balance</a>
            <a class="button button-secondary" href="{{ route('backoffice.accounting.entries.export', array_merge(['cooperativeId' => $cooperative->getKey()], $filters)) }}">Exporter CSV</a>
        </div>
    </div>

    <section class="card">
        <h2>Filtres</h2>
        <form method="GET" action="{{ route('backoffice.accounting.entries.index', $cooperative->getKey()) }}">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
                <div class="field">
                    <label for="journal-code">Journal</label>
                    <select id="journal-code" name="journal_code">
                        <option value="">Tous les journaux</option>
                        @foreach($journals as $journal)
                            <option value="{{ $journal->code }}" @selected(($filters['journal_code'] ?? '') === $journal->code)>{{ $journal->code }} — {{ $journal->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="period-id">Période</label>
                    <select id="period-id" name="period_id">
                        <option value="">Toutes les périodes</option>
                        @foreach($periods as $period)
                            <option value="{{ $period->getKey() }}" @selected(($filters['period_id'] ?? '') === (string) $period->getKey())>{{ $period->period_code }} ({{ $period->starts_on->format('d/m/Y') }} – {{ $period->ends_on->format('d/m/Y') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label for="from-date">Du</label><input id="from-date" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}"></div>
                <div class="field"><label for="to-date">Au</label><input id="to-date" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}"></div>
                <div class="field"><label for="account-code">Compte PCSC</label><input id="account-code" type="text" name="account_code" inputmode="numeric" pattern="[0-9]{3,12}" maxlength="12" value="{{ $filters['account_code'] ?? '' }}"></div>
                <div class="field">
                    <label for="entry-status">État</label>
                    <select id="entry-status" name="status">
                        <option value="">Tous les états</option>
                        <option value="posted" @selected(($filters['status'] ?? '') === 'posted')>Comptabilisée</option>
                        <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Brouillon</option>
                    </select>
                </div>
            </div>
            <div class="actions">
                <button class="button" type="submit">Filtrer</button>
                <a class="button button-secondary" href="{{ route('backoffice.accounting.entries.index', $cooperative->getKey()) }}">Réinitialiser</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="page-header">
            <h2>Résultats</h2>
            <span class="badge">{{ $entries->total() }} écriture(s)</span>
        </div>
        @if($entries->isEmpty())
            <p class="empty">Aucune écriture ne correspond aux filtres sélectionnés.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Journal</th><th>N° écriture</th><th>Libellé</th><th>Lignes</th><th>Total débit</th><th>Total crédit</th><th>État</th><th></th></tr></thead>
                    <tbody>
                    @foreach($entries as $entry)
                        <tr>
                            <td>{{ $entry->accounting_date->format('d/m/Y') }}</td>
                            <td><code>{{ $entry->journal_code }}</code></td>
                            <td>{{ $entry->entry_number ?: '—' }}</td>
                            <td>{{ $entry->description ?: '—' }}</td>
                            <td>{{ $entry->lines_count }}</td>
                            <td>{{ $entry->total_debit }} {{ $entry->currency }}</td>
                            <td>{{ $entry->total_credit }} {{ $entry->currency }}</td>
                            <td>{{ $entry->status === 'posted' ? 'Comptabilisée' : 'Brouillon' }}</td>
                            <td><a href="{{ route('backoffice.accounting.entries.show', [$cooperative->getKey(), $entry->getKey()]) }}">Détail</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $entries->links() }}</div>
        @endif
    </section>
</div>
@endsection
