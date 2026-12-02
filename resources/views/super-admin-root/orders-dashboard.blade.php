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

    <section class="card lifecycle" id="order-lifecycle">
        <div class="section-heading">
            <div><h2>Centre de suivi — cycle complet des commandes</h2><p class="muted">Toutes les sous-commandes, de la réception à la clôture. Sélectionne un statut pour isoler les dossiers concernés ; chaque référence ouvre le détail et l’historique.</p></div>
            <span class="lifecycle-total">{{ number_format($subordersTotal, 0, ',', ' ') }} sous-commandes</span>
        </div>
        <div class="status-summary" aria-label="Compteurs par statut">
            <a class="status-tile {{ $selectedStatus === 'all' ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => 'all']) }}"><span>Tous les statuts</span><strong>{{ number_format($subordersTotal, 0, ',', ' ') }}</strong></a>
            @foreach($statusLabels as $statusKey => $statusLabel)
                <a class="status-tile {{ $selectedStatus === $statusKey ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => $statusKey]) }}"><span>{{ $statusLabel }}</span><strong>{{ number_format((int) ($statusCounts[$statusKey] ?? 0), 0, ',', ' ') }}</strong></a>
            @endforeach
        </div>
        <div class="lifecycle-filter">
            <label for="lifecycle-status">Filtrer par statut</label>
            <form method="GET" action="{{ route('root.backoffice.dashboard.orders') }}">
                <select id="lifecycle-status" name="status" onchange="this.form.submit()">
                    <option value="all" @selected($selectedStatus === 'all')>Tous les statuts</option>
                    @foreach($statusLabels as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($selectedStatus === $statusKey)>{{ $statusLabel }} ({{ (int) ($statusCounts[$statusKey] ?? 0) }})</option>
                    @endforeach
                </select>
                <noscript><button class="button button-small" type="submit">Filtrer</button></noscript>
            </form>
        </div>
        <h3>Statuts des commandes principales (agrégées)</h3>
        <div class="status-summary" aria-label="Compteurs des commandes principales par statut">
            <a class="status-tile {{ $selectedParentStatus === 'all' ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => $selectedStatus, 'order_status' => 'all']) }}"><span>Toutes les commandes principales</span><strong>{{ number_format($ordersTotal, 0, ',', ' ') }}</strong></a>
            @foreach($parentStatusLabels as $parentStatusKey => $parentStatusLabel)
                <a class="status-tile {{ $selectedParentStatus === $parentStatusKey ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => $selectedStatus, 'order_status' => $parentStatusKey]) }}"><span>{{ $parentStatusLabel }}</span><strong>{{ number_format((int) ($parentStatusCounts[$parentStatusKey] ?? 0), 0, ',', ' ') }}</strong></a>
            @endforeach
        </div>
        <div class="lifecycle-filter">
            <label for="lifecycle-parent-status">Filtrer les commandes principales</label>
            <form method="GET" action="{{ route('root.backoffice.dashboard.orders') }}">
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
                <select id="lifecycle-parent-status" name="order_status" onchange="this.form.submit()">
                    <option value="all" @selected($selectedParentStatus === 'all')>Tous les statuts principaux</option>
                    @foreach($parentStatusLabels as $parentStatusKey => $parentStatusLabel)
                        <option value="{{ $parentStatusKey }}" @selected($selectedParentStatus === $parentStatusKey)>{{ $parentStatusLabel }} ({{ (int) ($parentStatusCounts[$parentStatusKey] ?? 0) }})</option>
                    @endforeach
                </select>
                <noscript><button class="button button-small" type="submit">Filtrer</button></noscript>
            </form>
        </div>
        <h3>Vue des commandes principales</h3>
        <p class="muted">L’état d’une commande client est résumé à partir de ses sous-commandes : entièrement livrée, partiellement livrée, clôturée sans livraison ou en cours. Le détail par coopérative reste indépendant.</p>
        @if($lifecycleOrders->isEmpty())
            <p class="empty">Aucune commande client avec sous-commande.</p>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Commande client</th><th>Statut réel de la commande</th><th>Nombre de sous-commandes</th><th>Répartition des statuts</th><th>Accès</th></tr></thead>
                <tbody>
                @foreach($lifecycleOrders as $parentOrder)
                    @php($parentSubs = $parentOrder->cooperativeOrders)
                    @php($parentStatuses = $parentSubs->pluck('status')->map(fn ($status) => $status instanceof \BackedEnum ? $status->value : (string) $status))
                    @php($parentStatusSummary = $parentStatuses->countBy()->map(fn ($count, $status) => ($statusLabels[$status] ?? $status).' : '.$count)->implode(' · '))
                    @php($firstParentSub = $parentSubs->first())
                    <tr><th>{{ $parentOrder->reference }}</th><td><strong>{{ $parentStatusLabels[$parentOrder->status->value] ?? $parentOrder->status->value }}</strong></td><td>{{ $parentSubs->count() }}</td><td>{{ $parentStatusSummary }}</td><td><a class="button button-small" href="{{ route('root.backoffice.orders.cooperative.show', $firstParentSub) }}">Ouvrir le dossier</a></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination">{{ $lifecycleOrders->links() }}</div>
        @endif
        <h3>Vue détaillée des sous-commandes</h3>
        @if($lifecycleSuborders->isEmpty())
            <p class="empty">Aucune sous-commande pour ce filtre.</p>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Sous-commande / commande client</th><th>Coopérative</th><th>Statut Orders</th><th>Étape Delivery / point à contrôler</th><th>Dernier événement</th><th>Historique</th></tr></thead>
                <tbody>
                @foreach($lifecycleSuborders as $suborder)
                    @php($mission = $suborder->deliveryMission)
                    @php($events = $mission?->events ?? collect())
                    @php($latestEvent = $events->sortByDesc('occurred_at')->first())
                    @php($currentStage = match($suborder->status->value) {
                        'awaiting_cooperative' => 'Décision attendue de la coopérative',
                        'confirmed' => 'Confirmation enregistrée — préparation à démarrer',
                        'preparing' => 'Préparation coopérative en cours',
                        'ready_for_shipment' => $mission ? 'Mission créée — '.$mission->status : 'À contrôler : mission de livraison non liée',
                        'shipped' => $mission ? 'Suivi transporteur — '.$mission->status : 'À contrôler : aucune mission Delivery liée',
                        'delivered' => 'Livraison enregistrée',
                        'refused' => 'Refus — consulter le motif et l’historique',
                        'expired' => 'Délai dépassé — consulter l’historique',
                        'cancelled' => 'Annulation — consulter le motif et les opérations',
                        'returned' => 'Retour (fonction V2) — historique conservé',
                        default => 'Contrôle administratif requis',
                    })
                    <tr><th><a href="{{ route('root.backoffice.orders.cooperative.show', $suborder) }}">{{ $suborder->reference }}</a><div class="muted">{{ $suborder->order?->reference ?? '—' }}</div></th><td>{{ $suborder->cooperative?->name ?? '—' }}</td><td><span class="status-pill">{{ $statusLabels[$suborder->status->value] ?? $suborder->status->value }}</span></td><td>{{ $currentStage }}@if($mission)<div class="muted">Mission : {{ $mission->reference ?? $mission->getKey() }}</div>@endif</td><td>@if($latestEvent){{ $latestEvent->event_type }}<div class="muted">{{ $latestEvent->occurred_at?->format('d/m/Y H:i') ?? '—' }}</div>@else<span class="muted">Aucun événement Delivery</span>@endif</td><td><a class="button button-small" href="{{ route('root.backoffice.orders.cooperative.show', $suborder) }}">Historique complet</a></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination">{{ $lifecycleSuborders->links() }}</div>
        @endif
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
.status-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px;margin:16px 0}
.status-tile{display:flex;flex-direction:column;gap:7px;padding:13px;border:1px solid var(--border-color,#d8e0dc);border-radius:10px;text-decoration:none;color:inherit;background:var(--surface,#fff)}
.status-tile strong{font-size:24px;color:#153d34}
.status-tile.is-selected{border:2px solid #153d34;background:#edf5f1}
.lifecycle-filter{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:12px 0 20px}
.lifecycle-filter form{display:flex;gap:8px}
.lifecycle-filter select{min-width:230px;padding:10px;border:1px solid var(--border-color,#d8e0dc);border-radius:8px}
.status-pill{display:inline-block;padding:5px 9px;border-radius:20px;background:#edf2ef;font-weight:600;font-size:.9em}
@media(max-width:640px){.page-header{align-items:flex-start;flex-direction:column}.page-header .actions{width:100%;display:grid;grid-template-columns:1fr}.page-header .actions .button{width:100%;text-align:center}.dashboard-tab{flex:1;justify-content:center}}
</style>
@endpush
