@extends('layouts.admin')

@section('title', 'Tableau de bord — Administrateur de coopérative')

@section('content')
    <div class="page-header">
        <div>
            <h1>Bienvenue dans votre espace coopérative</h1>
            <p class="muted">Pilotez les activités de votre coopérative et suivez les opérations qui relèvent de votre périmètre.</p>
        </div>
    </div>

    <section class="card workspace-actions" aria-labelledby="workspace-actions-heading">
        <h2 id="workspace-actions-heading">Accès rapides</h2>
        <p class="muted">Retrouvez les tâches de gestion les plus courantes.</p>
        <div class="actions">
            <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">Traiter les commandes</a>
            <a class="button button-secondary" href="{{ route('backoffice.cooperatives.index') }}">Ma coopérative</a>
            <a class="button button-secondary" href="{{ route('backoffice.users.index') }}">Consulter les utilisateurs</a>
            <a class="button button-secondary" href="{{ route('backoffice.inventory.index') }}">Gérer le stock</a>
            @can('finance.invoices.view')
                <a class="button button-secondary" href="{{ route('backoffice.finance.invoices.index') }}">Factures</a>
            @endcan
        </div>
        <p class="muted workspace-note">La création et l’invitation de comptes restent réservées aux rôles autorisés par les règles d’accès MAHLINE.</p>
    </section>

    <section class="dashboard-grid" aria-label="Indicateurs de votre périmètre">
        <article class="card dashboard-card">
            <span class="muted">{{ $cooperativeTotal === 1 ? 'Ma coopérative' : 'Coopératives accessibles' }}</span>
            <strong>{{ $cooperativeTotal }}</strong>
        </article>
        <article class="card dashboard-card">
            <span class="muted">Utilisateurs</span>
            <strong>{{ $userTotal }}</strong>
            <small>Adresses e-mail à vérifier : {{ $unverifiedUsers }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">Catalogues</span>
            <strong>{{ $catalogTotal }}</strong>
            <small>Actifs : {{ $activeCatalogTotal }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">Produits</span>
            <strong>{{ $productTotal }}</strong>
            <small>Actifs : {{ $activeProductTotal }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">Catégories disponibles</span>
            <strong>{{ $categoryTotal }}</strong>
            <small>Actives : {{ $activeCategoryTotal }}</small>
        </article>
    </section>

    <section class="card">
        <h2>{{ $cooperativeTotal === 1 ? 'Ma coopérative' : 'Mes coopératives accessibles' }}</h2>
        @if($cooperatives->isEmpty())
            <p class="empty">Aucune coopérative n'est actuellement associée à votre compte. Contactez un administrateur habilité pour vérifier votre affectation.</p>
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
.workspace-note{margin:14px 0 0;font-size:13px}
</style>
@endpush
