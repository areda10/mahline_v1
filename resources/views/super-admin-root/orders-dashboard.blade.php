@extends('layouts.root')

@section('title', 'Statistiques des commandes')

@section('content')
    <div class="page-header">
        <div>
            <h1>Commandes</h1>
            <p class="muted">Suivi global des commandes reçues et livrées par coopérative, et des articles les plus demandés.</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">Retour au tableau de bord</a>
            <a class="button" href="{{ route('root.backoffice.orders.cooperative.index') }}">Consulter les commandes</a>
        </div>
    </div>

    <nav class="dashboard-tabs" aria-label="Tableau de bord Root">
        <a class="dashboard-tab" href="{{ route('root.backoffice.dashboard') }}">Vue générale</a>
        <a class="dashboard-tab active" href="{{ route('root.backoffice.dashboard.orders') }}" aria-current="page">Commandes</a>
    </nav>

    <section class="dashboard-grid" aria-label="Indicateurs des commandes">
        <article class="card dashboard-card"><span class="muted">Commandes clients</span><strong>{{ number_format($ordersTotal, 0, ',', ' ') }}</strong><small>Commandes principales : chaque commande client comptée une seule fois</small></article>
        <article class="card dashboard-card"><span class="muted">Sous-commandes coopératives</span><strong>{{ number_format($subordersTotal, 0, ',', ' ') }}</strong><small>Total exact des sous-commandes créées pour les coopératives</small></article>
        <article class="card dashboard-card"><span class="muted">Sous-commandes livrées</span><strong>{{ number_format($deliveredTotal, 0, ',', ' ') }}</strong><small>Statut : livrée</small></article>
    </section>

    <section class="card">
        <h2>Commandes et sous-commandes par coopérative</h2>
        <p class="muted">Le total général compte les commandes clients uniques. Les lignes par coopérative indiquent combien de commandes principales la coopérative a reçues ; une commande partagée peut apparaître dans plusieurs lignes, mais elle ne compte qu'une fois dans le total général. Les sous-commandes sont comptées individuellement.</p>
        @if($cooperativeOrderStats->isEmpty())
            <p class="empty">Aucune commande enregistrée pour le moment.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Coopérative</th><th>Commandes principales distinctes</th><th>Dont propres à cette coopérative</th><th>Dont partagées</th><th>Sous-commandes exactes</th><th>Livrées</th><th>Taux de livraison</th></tr></thead>
                    <tbody>
                        @foreach($cooperativeOrderStats as $stat)
                            <tr>
                                <th>{{ $stat['cooperative'] }}</th>
                                <td>{{ number_format($stat['orders_received'], 0, ',', ' ') }}</td>
                                <td>{{ number_format($stat['exclusive_orders'], 0, ',', ' ') }}</td>
                                <td>{{ number_format($stat['shared_orders'], 0, ',', ' ') }}</td>
                                <td>{{ number_format($stat['suborders_received'], 0, ',', ' ') }}</td>
                                <td>{{ number_format($stat['delivered'], 0, ',', ' ') }}</td>
                                <td>{{ number_format($stat['delivery_rate'], 1, ',', ' ') }} %</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total général</th>
                            <td>{{ number_format($ordersReceivedTotal, 0, ',', ' ') }} commandes clients uniques</td>
                            <td>—</td>
                            <td>—</td>
                            <td>{{ number_format($subordersTotal, 0, ',', ' ') }} sous-commandes</td>
                            <td>{{ number_format($deliveredTotal, 0, ',', ' ') }}</td>
                            <td>{{ number_format($subordersTotal > 0 ? ($deliveredTotal / $subordersTotal) * 100 : 0, 1, ',', ' ') }} %</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    <section class="card" id="real-order-distribution">
        <h2>Répartition réelle des commandes clients</h2>
        <p class="muted">Chaque ligne représente une commande principale distincte. Les coopératives listées sont celles qui ont réellement reçu une sous-commande liée à cette commande. Cette liste permet d'identifier précisément les commandes partagées.</p>
        @if($realOrderDistribution->isEmpty())
            <p class="empty">Aucune commande principale rattachée à une sous-commande.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Référence commande client</th><th>Coopératives destinataires réelles</th><th>Nombre de coopératives</th><th>Sous-commandes liées</th></tr></thead>
                    <tbody>
                        @foreach($realOrderDistribution as $distribution)
                            <tr>
                                <th>{{ $distribution['reference'] }}</th>
                                <td>{{ $distribution['cooperatives'] }}</td>
                                <td>{{ number_format($distribution['cooperative_count'], 0, ',', ' ') }}</td>
                                <td>{{ number_format($distribution['suborders_count'], 0, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card" id="pending-cooperative-orders">
        <div class="section-heading">
            <div>
                <h2>Commandes en attente de confirmation</h2>
                <p class="muted">Sous-commandes reçues par les coopératives et dont la décision est encore attendue.</p>
            </div>
            <strong>{{ number_format($pendingCooperativeOrdersTotal, 0, ',', ' ') }} en attente</strong>
        </div>
        @if($pendingCooperativeOrders->isEmpty())
            <p class="empty">Aucune commande n'attend actuellement la confirmation d'une coopérative.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Sous-commande</th><th>Commande</th><th>Client</th><th>Coopérative</th><th>Reçue le</th><th>Échéance</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($pendingCooperativeOrders as $suborder)
                            <tr>
                                <th>{{ $suborder->reference }}</th>
                                <td>{{ $suborder->order?->reference ?? '—' }}</td>
                                <td>
                                    {{ $suborder->order?->customer?->display_name ?? 'Client' }}
                                    <div class="muted">{{ $suborder->order?->customer?->email }}</div>
                                </td>
                                <td>{{ $suborder->cooperative?->name ?? '—' }}</td>
                                <td>{{ $suborder->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>
                                    {{ $suborder->response_deadline_at?->format('d/m/Y H:i') ?? 'Non définie' }}
                                    @if($suborder->response_overdue_at)
                                        <div class="muted">Délai dépassé</div>
                                    @endif
                                </td>
                                <td><a class="button button-small" href="{{ route('root.backoffice.orders.cooperative.show', $suborder) }}">Voir le détail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $pendingCooperativeOrders->links() }}</div>
        @endif
    </section>

    <section class="card" id="un-delivered-follow-up">
        <div class="section-heading"><div><h2>Commandes non livrées — suivi des blocages</h2><p class="muted">Commandes principales et sous-commandes encore dans un parcours actif. Chaque référence ouvre l’historique des statuts et les événements Delivery.</p></div><strong>{{ number_format($followupSubordersTotal, 0, ',', ' ') }} sous-commandes à suivre</strong></div>
        <h3>Commandes principales concernées</h3>
        @if($followupOrders->isEmpty())<p class="empty">Aucune commande principale n’a de sous-commande active non livrée.</p>@else
        <div class="table-wrap"><table><thead><tr><th>Commande client</th><th>Sous-commandes non livrées</th><th>Coopératives / étapes</th><th>Suivi</th></tr></thead><tbody>
        @foreach($followupOrders as $mainOrder)
            @php($activeSuborders = $mainOrder->cooperativeOrders)
            @php($firstActiveSuborder = $activeSuborders->first())
            <tr><th><a href="{{ route('root.backoffice.orders.cooperative.show', $firstActiveSuborder) }}">{{ $mainOrder->reference }}</a></th><td>{{ $activeSuborders->count() }}</td><td>@foreach($activeSuborders as $activeSuborder)<div><a href="{{ route('root.backoffice.orders.cooperative.show', $activeSuborder) }}">{{ $activeSuborder->cooperative?->name ?? 'Coopérative' }}</a> — {{ str_replace('_', ' ', $activeSuborder->status->value) }}</div>@endforeach</td><td><a class="button button-small" href="{{ route('root.backoffice.orders.cooperative.show', $firstActiveSuborder) }}">Historique / blocage</a></td></tr>
        @endforeach
        </tbody></table></div><div class="pagination">{{ $followupOrders->links() }}</div>@endif
        <h3>Sous-commandes non livrées</h3>
        @if($followupSuborders->isEmpty())<p class="empty">Aucune sous-commande active à suivre.</p>@else
        <div class="table-wrap"><table><thead><tr><th>Sous-commande</th><th>Commande principale</th><th>Coopérative</th><th>Statut</th><th>Point de blocage / étape</th><th>Dernier événement Delivery</th><th></th></tr></thead><tbody>
        @foreach($followupSuborders as $trackedSuborder)
            @php($mission = $trackedSuborder->deliveryMission)
            @php($latestDeliveryEvent = $mission?->events?->last())
            @php($blocker = match($trackedSuborder->status->value) {'awaiting_cooperative' => 'En attente de décision de la coopérative','confirmed' => 'Confirmation faite — préparation non démarrée','preparing' => 'Préparation en cours par la coopérative','ready_for_shipment' => $mission ? ($mission->status === 'awaiting_pickup' ? 'Prête — attente de prise en charge transporteur' : 'Prête — vérifier l’étape de la mission') : 'Mission Delivery absente : vérifier création / affectation','shipped' => $mission ? ($mission->status === 'picking' ? 'Colis pris en charge — livraison en cours' : 'Expédiée — vérifier la mission transporteur') : 'Expédiée sans mission Delivery liée',default => 'Vérifier le dossier'})
            <tr><th><a href="{{ route('root.backoffice.orders.cooperative.show', $trackedSuborder) }}">{{ $trackedSuborder->reference }}</a></th><td>{{ $trackedSuborder->order?->reference ?? '—' }}</td><td>{{ $trackedSuborder->cooperative?->name ?? '—' }}</td><td>{{ str_replace('_', ' ', $trackedSuborder->status->value) }}</td><td>{{ $blocker }}</td><td>@if($latestDeliveryEvent){{ str_replace('_', ' ', $latestDeliveryEvent->event_type) }}<div class="muted">{{ $latestDeliveryEvent->occurred_at?->format('d/m/Y H:i') }}</div>@else<span class="muted">Aucun événement transporteur</span>@endif</td><td><a class="button button-small" href="{{ route('root.backoffice.orders.cooperative.show', $trackedSuborder) }}">Historique détaillé</a></td></tr>
        @endforeach
        </tbody></table></div><div class="pagination">{{ $followupSuborders->links() }}</div>@endif
    </section>
    <section class="card">
        <h2>Les 10 articles les plus commandés</h2>
        <p class="muted">Classement par quantité demandée, en tenant compte des variantes et des unités.</p>
        @if($popularItems->isEmpty())
            <p class="empty">Aucun article commandé pour le moment.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Article</th><th>Variante</th><th>Quantité demandée</th><th>Unité</th><th>Lignes commandées</th></tr></thead>
                    <tbody>
                        @foreach($popularItems as $item)
                            <tr>
                                <th>{{ $item['name'] }}</th>
                                <td>{{ $item['variant'] ?: '—' }}</td>
                                <td>{{ number_format($item['quantity'], in_array(strtolower($item['unit_code']), ['u'], true) ? 0 : 3, ',', ' ') }}</td>
                                <td>{{ $item['unit'] }}</td>
                                <td>{{ number_format($item['orders'], 0, ',', ' ') }}</td>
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
.dashboard-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 18px}
.dashboard-tab{display:inline-flex;align-items:center;padding:10px 16px;border:1px solid var(--border-color,#d8e0dc);border-radius:9px;text-decoration:none;color:inherit}
.dashboard-tab.active{background:#153d34;color:#fff;border-color:#153d34}
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:14px}
.dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0}
.dashboard-card strong{font-size:30px;color:#153d34}
.dashboard-card small{color:#65737e}\n.section-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}\n.section-heading h2{margin-bottom:6px}\n.section-heading>strong{white-space:nowrap;color:#153d34}
@media(max-width:640px){.page-header{align-items:flex-start;flex-direction:column}.page-header .actions{width:100%;display:grid;grid-template-columns:1fr}.page-header .actions .button{width:100%;text-align:center}.dashboard-tab{flex:1;justify-content:center}}
</style>
@endpush
