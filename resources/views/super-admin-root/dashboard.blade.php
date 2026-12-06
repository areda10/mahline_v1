@extends('layouts.root')

@section('title', 'Tableau de bord Super Admin Root')

@section('content')
    <div class="page-header">
        <div><h1>Tableau de bord</h1><p class="muted">Vue globale de la plateforme MAHLINE</p></div>
        <div class="actions">
            <a class="button" href="{{ route('root.backoffice.users.index', ['role' => 'super_admin']) }}">Affecter des coopératives aux super administrateurs</a>
            <a class="button button-secondary" href="{{ route('root.backoffice.users.index', ['role' => 'super_admin']) }}">Gérer les super administrateurs</a>
        </div>
    </div>
    <section class="dashboard-grid root-overview-grid" aria-label="Indicateurs globaux">
        <a class="card dashboard-card dashboard-card-link" href="{{ route('root.backoffice.cooperatives.index') }}">
            <span class="muted">Coopératives actives</span><strong>{{ $cooperativeStatuses['active'] ?? 0 }}</strong>
            <small>Total des coopératives : {{ $cooperativeTotal }}</small>
            <span class="dashboard-card-action">Voir les coopératives →</span>
        </a>
        <a class="card dashboard-card dashboard-card-link" href="{{ route('root.backoffice.dashboard.orders') }}">
            <span class="muted">Commandes effectuées</span><strong>{{ number_format($ordersTotal, 0, ',', ' ') }}</strong>
            <small>Sous-commandes créées : {{ number_format($subordersTotal, 0, ',', ' ') }}</small><span class="dashboard-card-action">Consulter →</span>
        </a>
        <a class="card dashboard-card dashboard-card-link" href="{{ route('root.backoffice.dashboard.orders') }}#pending-cooperative-orders">
            <span class="muted">Commandes en attente</span><strong>{{ number_format($pendingOrdersTotal, 0, ',', ' ') }}</strong>
            <small>Sous-commandes en attente : {{ number_format($pendingSubordersTotal, 0, ',', ' ') }}</small><span class="dashboard-card-action">Voir les commandes →</span>
        </a>
        <a class="card dashboard-card dashboard-card-link" href="{{ route('root.backoffice.dashboard.orders') }}">
            <span class="muted">Commandes livrées</span><strong>{{ number_format($deliveredOrdersTotal, 0, ',', ' ') }}</strong>
            <small>Sous-commandes livrées : {{ number_format($deliveredSubordersTotal, 0, ',', ' ') }}</small>
            <span class="dashboard-card-action">Suivre les livraisons →</span>
        </a>
    </section>
    <div class="dashboard-columns root-dashboard-columns">
        <section class="card"><h2>Coopératives par statut</h2><table><tbody>
            @foreach($cooperativeStatuses as $status => $count)
                <tr><th><a href="{{ route('root.backoffice.cooperatives.index', ['status' => $status]) }}">{{ ucfirst($status) }}</a></th><td><a href="{{ route('root.backoffice.cooperatives.index', ['status' => $status]) }}">{{ $count }}</a></td></tr>
            @endforeach
        </tbody></table></section>
        <section class="card"><h2>Utilisateurs par statut</h2><table><tbody>
            @foreach($userStatuses as $status => $count)
                <tr><th><a href="{{ route('root.backoffice.users.index', ['status' => $status]) }}">{{ ucfirst($status) }}</a></th><td><a href="{{ route('root.backoffice.users.index', ['status' => $status]) }}">{{ $count }}</a></td></tr>
            @endforeach
        </tbody></table></section>
        <section class="card"><h2>Utilisateurs par rôle</h2><table><tbody>
            @foreach($usersByRole as $role => $count)
                <tr><th><a href="{{ route('root.backoffice.users.index', ['role' => $role]) }}">{{ str($role)->replace('_', ' ')->title() }}</a></th><td><a href="{{ route('root.backoffice.users.index', ['role' => $role]) }}">{{ $count }}</a></td></tr>
            @endforeach
        </tbody></table></section>
    </div>
    <section class="card">
        <h2>Activité récente</h2>
        @if($recentActivities->isEmpty())<p class="empty">Aucune activité enregistrée pour le moment.</p>
        @else
            <div class="table-wrap"><table><thead><tr><th>Événement</th><th>Acteur</th><th>Élément concerné</th><th>Date</th></tr></thead><tbody>
                @foreach($recentActivities as $activity)
                    <tr>
                        <td>{{ str($activity->event_key)->replace(['_', '.'], ' ')->headline() }}</td>
                        <td>{{ $recentActivityActors->get((string) $activity->actor_id)?->display_name ?? ($activity->actor_id ? 'Compte indisponible' : 'Système') }}</td>
                        <td>{{ $activity->subject_type ? class_basename($activity->subject_type) : '—' }} <span class="muted">{{ $activity->subject_id ? str($activity->subject_id)->limit(12, '…') : '' }}</span></td>
                        <td>{{ $activity->occurred_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
@endsection

@push('styles')
<style>
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:14px}
.dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0}
.dashboard-card strong{font-size:30px;color:#153d34}
.dashboard-card-link{color:inherit;text-decoration:none;transition:transform .15s ease,border-color .15s ease}
.dashboard-card-link:hover,.dashboard-card-link:focus-visible{transform:translateY(-2px);border-color:#247a62;text-decoration:none;outline-offset:3px}
.dashboard-card-action{font-size:13px;font-weight:600;color:#247a62}
.root-overview-grid{grid-template-columns:repeat(auto-fit,minmax(205px,1fr))}
.root-dashboard-columns a{color:inherit;text-decoration:none;display:inline-block;padding:3px 0}
.root-dashboard-columns a:hover,.root-dashboard-columns a:focus-visible{color:#2e9c7b;text-decoration:underline}
@media(max-width:600px){.root-overview-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.root-dashboard-columns{grid-template-columns:1fr}}

.dashboard-card small{color:#65737e}
.dashboard-columns{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:4px 14px;margin-top:18px}
.dashboard-columns .card{margin-bottom:10px}
</style>
@endpush
