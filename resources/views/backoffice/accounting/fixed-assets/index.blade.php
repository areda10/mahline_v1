@extends('layouts.admin')

@section('title', 'Registre des immobilisations')

@section('content')
<div class="page-header">
    <div>
        <h1>Registre des immobilisations</h1>
        <p class="muted">Coopérative : {{ $cooperative->getKey() }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.reconciliation', ['cooperativeId' => $cooperative->getKey(), 'as_of_date' => $asOfDate]) }}">Contrôle et rapprochement</a>
</div>

<section class="card">
    <form method="GET" action="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}" class="form-grid">
        <div class="field">
            <label for="as_of_date">Situation à la date du</label>
            <input id="as_of_date" type="date" name="as_of_date" value="{{ $asOfDate }}">
        </div>
        <div class="form-actions">
            <button class="button" type="submit">Appliquer</button>
            <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="dashboard-grid" aria-label="Indicateurs du registre">
    <article class="card dashboard-card"><span class="muted">Immobilisations actives</span><strong>{{ count(array_filter($positions['assets'], fn ($asset) => $asset['status'] === 'active')) }}</strong><small>Valeur nette : {{ $positions['totals']['net_book_value'] }} MAD</small></article>
    <article class="card dashboard-card"><span class="muted">Immobilisations sorties</span><strong>{{ count(array_filter($positions['assets'], fn ($asset) => $asset['status'] === 'disposed')) }}</strong><small>Coût historique : {{ $positions['disposed_totals']['gross_cost'] }} MAD</small></article>
    <article class="card dashboard-card"><span class="muted">Brouillons en attente</span><strong>{{ array_sum($pending) }}</strong><small>Acquisitions, amortissements, dépréciations et sorties</small></article>
</section>

<section class="card">
    <h2>Positions approuvées</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Référence</th><th>Désignation</th><th>Coût brut</th><th>Amortissements</th><th>Dépréciations</th><th>Valeur nette</th><th>Statut</th><th>Date de sortie</th></tr></thead>
            <tbody>
            @forelse ($positions['assets'] as $asset)
                <tr>
                    <td>{{ $asset['asset_reference'] }}</td><td>{{ $asset['label'] }}</td>
                    <td>{{ $asset['gross_cost'] }} MAD</td><td>{{ $asset['accumulated_depreciation'] }} MAD</td>
                    <td>{{ $asset['accumulated_impairment'] }} MAD</td><td>{{ $asset['net_book_value'] }} MAD</td>
                    <td><span class="badge">{{ $asset['status'] === 'active' ? 'En service' : 'Sortie' }}</span></td>
                    <td>{{ $asset['disposal_date'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Aucune immobilisation approuvée pour cette période.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr><th colspan="2">Total actif</th><th>{{ $positions['totals']['gross_cost'] }} MAD</th><th>{{ $positions['totals']['accumulated_depreciation'] }} MAD</th><th>{{ $positions['totals']['accumulated_impairment'] }} MAD</th><th>{{ $positions['totals']['net_book_value'] }} MAD</th><th colspan="2"></th></tr></tfoot>
        </table>
    </div>
</section>

<section class="card">
    <h2>Brouillons à traiter</h2>
    <div class="table-wrap"><table><thead><tr><th>Registre</th><th>Nombre</th></tr></thead><tbody>
        <tr><td>Acquisitions</td><td>{{ $pending['acquisitions'] }}</td></tr>
        <tr><td>Amortissements</td><td>{{ $pending['depreciations'] }}</td></tr>
        <tr><td>Dépréciations</td><td>{{ $pending['impairments'] }}</td></tr>
        <tr><td>Sorties</td><td>{{ $pending['disposals'] }}</td></tr>
    </tbody></table></div>
    <p class="muted">Les écritures approuvées sont immuables. Les montants présentés proviennent des registres approuvés et ne calculent pas automatiquement les durées ou taux légaux d’amortissement.</p>
</section>
@endsection

@push('styles')
<style>
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px}
.dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0}
.dashboard-card strong{font-size:30px;color:#153d34}
.dashboard-card small{color:#65737e}
</style>
@endpush
