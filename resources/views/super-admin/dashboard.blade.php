@extends('layouts.admin')

@section('title', 'Tableau de bord — Super Admin')

@section('content')
    <div class="page-header">
        <div>
            <h1>Supervision des coopératives affectées</h1>
            <p class="muted">Suivez les activités des coopératives qui vous sont attribuées. Les données affichées restent limitées à ce périmètre.</p>
        </div>
    </div>

    <section class="card workspace-actions" aria-labelledby="workspace-actions-heading">
        <h2 id="workspace-actions-heading">Accès rapides</h2>
        <p class="muted">Accédez aux opérations de supervision et de suivi.</p>
        <div class="actions">
            <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">Suivre les commandes</a>
            <a class="button button-secondary" href="{{ route('backoffice.cooperatives.index') }}">Coopératives affectées</a>
            <a class="button button-secondary" href="{{ route('backoffice.users.index') }}">Utilisateurs du périmètre</a>
            <a class="button button-secondary" href="{{ route('backoffice.inventory.index') }}">Inventaire</a>
            @can('finance.invoices.view')
                <a class="button button-secondary" href="{{ route('backoffice.finance.invoices.index') }}">Factures</a>
            @endcan
        </div>
    </section>

    <section class="dashboard-grid" aria-label="Indicateurs des coopératives affectées">
        <article class="card dashboard-card"><span class="muted">Coopératives affectées</span><strong>{{ $cooperativeTotal }}</strong></article>
        <article class="card dashboard-card"><span class="muted">Utilisateurs</span><strong>{{ $userTotal }}</strong><small>Adresses e-mail à vérifier : {{ $unverifiedUsers }}</small></article>
        <article class="card dashboard-card"><span class="muted">Catalogues</span><strong>{{ $catalogTotal }}</strong><small>Actifs : {{ $activeCatalogTotal }}</small></article>
        <article class="card dashboard-card"><span class="muted">Produits</span><strong>{{ $productTotal }}</strong><small>Actifs : {{ $activeProductTotal }}</small></article>
        <article class="card dashboard-card"><span class="muted">Catégories disponibles</span><strong>{{ $categoryTotal }}</strong><small>Actives : {{ $activeCategoryTotal }}</small></article>
    </section>

    <section class="card">
        <h2>Mes coopératives affectées</h2>
        @if($cooperatives->isEmpty())
            <p class="empty">Aucune coopérative n'est actuellement affectée à votre compte. Contactez le Super Admin Root pour vérifier vos affectations.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Coopérative</th><th>Statut</th><th>Accès</th></tr></thead>
                    <tbody>
                        @foreach($cooperatives as $cooperative)
                            <tr>
                                <td>{{ $cooperative->name }}</td>
                                <td><span class="badge">{{ $cooperative->status->value }}</span></td>
                                <td><a href="{{ route('backoffice.cooperatives.show', $cooperative) }}">Ouvrir la fiche</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@push('styles')
<style>
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:14px}
.dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0;min-width:0}
.dashboard-card strong{font-size:clamp(25px,3vw,30px);color:#153d34;overflow-wrap:anywhere}
.dashboard-card small{color:#65737e}
.workspace-actions{margin-bottom:18px}
</style>
@endpush
