@extends('layouts.admin')

@section('title', __('dashboard.super_admin_title'))

@section('content')
    <header class="executive-heading">
        <div>
            <span class="executive-eyebrow"><span></span> TABLEAU DE BORD EXÉCUTIF</span>
            <h1>Vue d’ensemble des coopératives</h1>
            <p>Suivez les coopératives qui vous sont affectées, leurs équipes, leurs catalogues et leurs activités depuis un espace centralisé.</p>
        </div>
        <a class="button" href="{{ route('backoffice.cooperatives.index') }}">Voir mes coopératives</a>
    </header>

    <section class="executive-section" aria-labelledby="executive-metrics-title">
        <div class="executive-section-heading">
            <h2 id="executive-metrics-title">Indicateurs principaux</h2>
            <span>Votre périmètre d’affectation</span>
        </div>
        <div class="executive-metrics">
            <article class="executive-metric metric-indigo">
                <span class="metric-icon" aria-hidden="true">♙</span>
                <div><span class="metric-label">Coopératives affectées</span><strong>{{ number_format($cooperativeTotal, 0, ',', ' ') }}</strong><small>Dans votre périmètre</small></div>
            </article>
            <article class="executive-metric metric-green">
                <span class="metric-icon" aria-hidden="true">♧</span>
                <div><span class="metric-label">Utilisateurs</span><strong>{{ number_format($userTotal, 0, ',', ' ') }}</strong><small>{{ number_format($unverifiedUsers, 0, ',', ' ') }} e-mails non vérifiés</small></div>
            </article>
            <article class="executive-metric metric-orange">
                <span class="metric-icon" aria-hidden="true">▤</span>
                <div><span class="metric-label">Catalogues</span><strong>{{ number_format($catalogTotal, 0, ',', ' ') }}</strong><small>{{ number_format($activeCatalogTotal, 0, ',', ' ') }} actifs</small></div>
            </article>
            <article class="executive-metric metric-purple">
                <span class="metric-icon" aria-hidden="true">◇</span>
                <div><span class="metric-label">Produits</span><strong>{{ number_format($productTotal, 0, ',', ' ') }}</strong><small>{{ number_format($activeProductTotal, 0, ',', ' ') }} actifs</small></div>
            </article>
        </div>
        <div class="executive-secondary-metrics">
            <article><span class="secondary-icon">▦</span><div><span>Catégories accessibles</span><strong>{{ number_format($categoryTotal, 0, ',', ' ') }}</strong></div><small>{{ number_format($activeCategoryTotal, 0, ',', ' ') }} actives</small></article>
            @foreach($cooperativeStatuses as $status => $count)
                <article><span class="secondary-icon">●</span><div><span>Coopératives · {{ ucfirst(str_replace('_', ' ', $status)) }}</span><strong>{{ number_format($count, 0, ',', ' ') }}</strong></div></article>
            @endforeach
        </div>
    </section>

    <section class="executive-section" aria-labelledby="executive-actions-title">
        <div class="executive-section-heading">
            <h2 id="executive-actions-title">Accès opérationnels rapides</h2>
            <span>Raccourcis vers vos espaces autorisés</span>
        </div>
        <div class="executive-actions">
            <a href="{{ route('backoffice.cooperatives.index') }}"><span class="action-icon action-blue">♧</span><span><strong>Mes coopératives</strong><small>Consulter les coopératives affectées</small></span><b>›</b></a>
            <a href="{{ route('backoffice.users.index') }}"><span class="action-icon action-green">♙</span><span><strong>Utilisateurs</strong><small>Suivre les équipes de votre périmètre</small></span><b>›</b></a>
            <a href="{{ route('backoffice.orders.cooperative.index') }}"><span class="action-icon action-orange">▣</span><span><strong>Commandes</strong><small>Consulter les commandes coopératives</small></span><b>›</b></a>
            <a href="{{ route('backoffice.inventory.index') }}"><span class="action-icon action-cyan">▤</span><span><strong>Inventaire</strong><small>Suivre les stocks autorisés</small></span><b>›</b></a>
            <a href="{{ route('inventory.security-reports.index') }}"><span class="action-icon action-orange">⌁</span><span><strong>Sécurité du stock</strong><small>Consulter les rapports et incidents d’inventaire</small></span><b>›</b></a>
            <a href="{{ route('notifications.index') }}"><span class="action-icon action-blue">♧</span><span><strong>Notifications</strong><small>Consulter les alertes de votre espace</small></span><b>›</b></a>
            @can('finance.invoices.view')
                <a href="{{ route('backoffice.finance.invoices.index') }}"><span class="action-icon action-purple">▧</span><span><strong>Factures</strong><small>Consulter les documents financiers autorisés</small></span><b>›</b></a>
            @endcan
        </div>
    </section>

    <section class="card executive-cooperatives" aria-labelledby="assigned-cooperatives-title">
        <div class="executive-section-heading">
            <h2 id="assigned-cooperatives-title">Mes coopératives affectées</h2>
            <a href="{{ route('backoffice.cooperatives.index') }}">Tout afficher <span aria-hidden="true">›</span></a>
        </div>
        @if($cooperatives->isEmpty())
            <p class="empty">Aucune coopérative ne vous est actuellement affectée.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Coopérative</th><th>Statut</th><th>Accès</th></tr></thead>
                    <tbody>
                        @foreach($cooperatives as $cooperative)
                            <tr>
                                <td><strong>{{ $cooperative->name }}</strong></td>
                                <td><span class="badge">{{ $cooperative->status->value }}</span></td>
                                <td>
                                    <div class="cooperative-row-actions">
                                        <a class="cooperative-open-link" href="{{ route('backoffice.cooperatives.show', $cooperative) }}">Fiche</a>
                                        @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)
                                            <a href="{{ route('backoffice.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">Catalogues</a>
                                        @endcan
                                        @can('viewAny', \App\Domains\Categories\Models\Category::class)
                                            <a href="{{ route('backoffice.categories.index', ['cooperative' => $cooperative->getKey()]) }}">Catégories</a>
                                        @endcan
                                        @can('viewAny', \App\Domains\Products\Models\Product::class)
                                            <a href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]) }}">Produits</a>
                                        @endcan
                                    </div>
                                </td>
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
.executive-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin:0 0 26px}
.executive-heading h1{margin:12px 0 7px;font-size:clamp(25px,3vw,34px);font-weight:800;letter-spacing:-.7px;color:#172338}
.executive-heading p{max-width:760px;margin:0;color:#64748b;line-height:1.6}
.executive-eyebrow{display:inline-flex;align-items:center;gap:8px;padding:7px 11px;border-radius:20px;background:#e6f3ef;color:#27705f;font-size:10px;font-weight:800;letter-spacing:1px}
.executive-eyebrow span{width:8px;height:8px;border-radius:50%;background:#38a77b}
.executive-section{margin:0 0 25px}
.executive-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 12px}
.executive-section-heading h2{margin:0;color:#25364b;font-size:14px;font-weight:800;letter-spacing:.35px}
.executive-section-heading>span{color:#8a97a8;font-size:11px}
.executive-section-heading>a{font-size:13px;font-weight:700}
.executive-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}
.executive-metric{display:flex;align-items:center;gap:13px;min-width:0;min-height:112px;padding:17px;border:1px solid #e7ebf2;border-radius:15px;background:#fff;box-shadow:0 4px 14px rgba(26,42,68,.035)}
.metric-icon{display:grid;place-items:center;flex:0 0 48px;width:48px;height:48px;border-radius:13px;color:#fff;font-size:24px;box-shadow:0 5px 12px rgba(28,45,85,.14)}
.metric-indigo .metric-icon{background:linear-gradient(145deg,#6677f4,#3d4bc6)}
.metric-green .metric-icon{background:linear-gradient(145deg,#5ac39b,#26936d)}
.metric-orange .metric-icon{background:linear-gradient(145deg,#f3b34e,#d98223)}
.metric-purple .metric-icon{background:linear-gradient(145deg,#9a6af0,#7040c8)}
.executive-metric>div{display:flex;flex-direction:column;gap:4px;min-width:0}
.metric-label{color:#778397;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.4px}
.executive-metric strong{color:#172338;font-size:25px;line-height:1.1;font-weight:800}
.executive-metric small{color:#8b96a6;font-size:11px}
.executive-secondary-metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:11px;margin-top:12px}
.executive-secondary-metrics article{display:flex;align-items:center;gap:11px;min-width:0;padding:15px;border:1px solid #e7ebf2;border-radius:13px;background:#fff}
.secondary-icon{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:11px;background:#edf1fb;color:#4c60c7}
.executive-secondary-metrics article>div{display:flex;flex:1;flex-direction:column;gap:3px;min-width:0}
.executive-secondary-metrics article span:not(.secondary-icon){color:#788599;font-size:10px}
.executive-secondary-metrics article strong{color:#26364b;font-size:18px}
.executive-secondary-metrics article>small{color:#8793a3;font-size:10px}
.executive-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
.executive-actions>a{display:flex;align-items:center;gap:12px;min-width:0;padding:14px;border:1px solid #e5eaf1;border-radius:13px;background:#fff;color:#24344a;transition:transform .15s ease,box-shadow .15s ease}
.executive-actions>a:hover{transform:translateY(-2px);box-shadow:0 7px 18px rgba(26,42,68,.07);text-decoration:none}
.action-icon{display:grid;place-items:center;flex:0 0 40px;width:40px;height:40px;border-radius:11px;font-size:19px}
.action-blue{background:#edf0ff;color:#5366d5}.action-green{background:#e8f5ef;color:#39916c}.action-orange{background:#fff2e5;color:#cf812f}.action-cyan{background:#e8f5f8;color:#328ba2}.action-purple{background:#f2ebff;color:#8657c9}
.executive-actions>a>span:nth-child(2){display:flex;flex:1;flex-direction:column;gap:3px;min-width:0}
.executive-actions strong{font-size:13px}.executive-actions small{color:#8793a3;font-size:11px;line-height:1.4}
.executive-actions b{color:#9aa5b4;font-size:22px;font-weight:400}
.executive-cooperatives{margin-top:4px}
.executive-cooperatives .executive-section-heading{margin-bottom:15px}
.executive-cooperatives .executive-section-heading h2{font-size:17px}
.cooperative-open-link{font-weight:700}
.cooperative-row-actions{display:flex;flex-wrap:wrap;gap:7px 12px;font-size:12px}
.cooperative-row-actions a{font-weight:700;white-space:nowrap}
body.super-admin-theme .executive-metric,body.super-admin-theme .executive-secondary-metrics article,body.super-admin-theme .executive-actions>a{border-color:#e7ebf2}
@media(max-width:1050px){.executive-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:680px){.executive-heading{align-items:flex-start;flex-direction:column}.executive-heading>.button{width:100%;text-align:center}.executive-metrics{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.executive-metric{align-items:flex-start;flex-direction:column;gap:10px;padding:13px;min-height:132px}.metric-icon{width:40px;height:40px;flex-basis:40px}.executive-metric strong{font-size:22px}.executive-actions{grid-template-columns:minmax(0,1fr)}.executive-section-heading>span{display:none}}
@media(max-width:380px){.executive-metrics{grid-template-columns:minmax(0,1fr)}.executive-metric{align-items:center;flex-direction:row;min-height:96px}}
</style>
@endpush
