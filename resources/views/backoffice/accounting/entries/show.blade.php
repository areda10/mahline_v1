@extends('layouts.admin')

@section('title', 'Détail de l’écriture comptable')

@section('content')
<div class="container">
    <div class="page-header">
        <div>
            <h1>Détail de l’écriture {{ $entry->entry_number ?: $entry->getKey() }}</h1>
            <p class="muted">{{ $cooperative->name }} — Journal {{ $entry->journal_code }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('backoffice.accounting.entries.index', $cooperative->getKey()) }}">Retour aux écritures</a>
    </div>

    <section class="card">
        <div class="table-wrap">
            <table>
                <tbody>
                    <tr><th>Date comptable</th><td>{{ $entry->accounting_date->format('d/m/Y') }}</td><th>État</th><td>{{ $entry->status === 'posted' ? 'Comptabilisée' : 'Brouillon' }}</td></tr>
                    <tr><th>Journal</th><td>{{ $entry->journal_code }}</td><th>Numéro</th><td>{{ $entry->entry_number ?: '—' }}</td></tr>
                    <tr><th>Libellé</th><td colspan="3">{{ $entry->description ?: '—' }}</td></tr>
                    <tr><th>Devise</th><td>{{ $entry->currency }}</td><th>Comptabilisée le</th><td>{{ $entry->posted_at?->format('d/m/Y H:i:s') ?: '—' }}</td></tr>
                    <tr><th>Source</th><td colspan="3">{{ $entry->source_type ? $entry->source_type.' / '.$entry->source_id : 'Saisie directe' }}</td></tr>
                    @if($entry->reversal_of_entry_id)
                        <tr><th>Contrepassation de</th><td colspan="3">{{ $entry->reversedEntry?->entry_number ?: $entry->reversal_of_entry_id }}</td></tr>
                    @endif
                    @if($entry->reversal->isNotEmpty())
                        <tr><th>Contrepassée par</th><td colspan="3">{{ $entry->reversal->pluck('entry_number')->filter()->implode(', ') }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>Lignes comptables</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ligne</th><th>Compte</th><th>Libellé</th><th>Catégorie</th><th>Auxiliaire</th><th>Débit</th><th>Crédit</th></tr></thead>
                <tbody>
                @foreach($entry->lines as $line)
                    <tr>
                        <td>{{ $line->line_number }}</td>
                        <td><code>{{ $line->account_code }}</code></td>
                        <td>{{ $line->description ?: '—' }}</td>
                        <td>{{ $line->operation_category_code ?: '—' }}</td>
                        <td>{{ $line->auxiliary_type ? $line->auxiliary_type.' / '.$line->auxiliary_id : '—' }}</td>
                        <td>{{ number_format((float) $line->debit, 2, ',', ' ') }} {{ $entry->currency }}</td>
                        <td>{{ number_format((float) $line->credit, 2, ',', ' ') }} {{ $entry->currency }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><th colspan="5">Totaux</th><th>{{ number_format((float) $entry->total_debit, 2, ',', ' ') }} {{ $entry->currency }}</th><th>{{ number_format((float) $entry->total_credit, 2, ',', ' ') }} {{ $entry->currency }}</th></tr></tfoot>
            </table>
        </div>
    </section>
</div>
@endsection
