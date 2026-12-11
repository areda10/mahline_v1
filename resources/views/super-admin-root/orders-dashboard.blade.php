@extends('layouts.root')

@section('title', __('root.orders_dashboard_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('root.customer_orders') }}</h1>
            <p class="muted">{{ __('root.orders_dashboard_intro') }}</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">{{ __('root.back_dashboard') }}</a>
            <a class="button" href="{{ route('root.backoffice.orders.cooperative.index') }}">{{ __('root.consult_orders') }}</a>
        </div>
    </div>

    <nav class="dashboard-tabs" aria-label="{{ __('root.orders_dashboard_nav') }}">
        <a class="dashboard-tab" href="{{ route('root.backoffice.dashboard') }}">{{ __('root.general_view') }}</a>
        <a class="dashboard-tab active" href="{{ route('root.backoffice.dashboard.orders') }}" aria-current="page">{{ __('root.customer_orders') }}</a>
    </nav>

    <section class="dashboard-grid" aria-label="{{ __('root.global_indicators') }}">
        <article class="card dashboard-card"><span class="muted">{{ __('root.customer_orders') }}</span><strong>{{ number_format($ordersTotal, 0, ',', ' ') }}</strong><small>{{ __('root.parent_orders_note') }}</small></article>
        <article class="card dashboard-card"><span class="muted">{{ __('root.cooperative_suborders') }}</span><strong>{{ number_format($subordersTotal, 0, ',', ' ') }}</strong><small>{{ __('root.exact_suborders_note') }}</small></article>
        <article class="card dashboard-card"><span class="muted">{{ __('root.delivered_suborders_title') }}</span><strong>{{ number_format($deliveredTotal, 0, ',', ' ') }}</strong><small>{{ __('root.delivered_status') }}</small></article>
    </section>

    <section class="card">
        <h2>{{ __('root.orders_by_coop') }}</h2>
        <p class="muted">{{ __('root.overall_note') }}</p>
        @if($cooperativeOrderStats->isEmpty())
            <p class="empty">{{ __('root.no_orders') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('root.coop') }}</th><th>{{ __('root.distinct_parent_orders') }}</th><th>{{ __('root.exclusive_orders') }}</th><th>{{ __('root.shared_orders') }}</th><th>{{ __('root.exact_suborders') }}</th><th>{{ __('root.delivered') }}</th><th>{{ __('root.delivery_rate') }}</th></tr></thead>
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
                            <th>{{ __('root.overall_total') }}</th>
                            <td>{{ number_format($ordersReceivedTotal, 0, ',', ' ') }} {{ __('root.unique_orders') }}</td>
                            <td>—</td>
                            <td>—</td>
                            <td>{{ number_format($subordersTotal, 0, ',', ' ') }} {{ __('root.suborders') }}</td>
                            <td>{{ number_format($deliveredTotal, 0, ',', ' ') }}</td>
                            <td>{{ number_format($subordersTotal > 0 ? ($deliveredTotal / $subordersTotal) * 100 : 0, 1, ',', ' ') }} %</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    <section class="card lifecycle" id="order-lifecycle">
        <div class="section-heading">
            <div><h2>{{ __('root.lifecycle_center') }}</h2><p class="muted">Toutes les {{ __('root.suborders') }}, de la réception à la clôture. Sélectionne un statut pour isoler les dossiers concernés ; chaque référence ouvre le détail et l’historique.</p></div>
            <span class="lifecycle-total">{{ number_format($subordersTotal, 0, ',', ' ') }} {{ __('root.suborders') }}</span>
        </div>
        <div class="status-summary" aria-label="{{ __('operations.status_counters') }}">
            <a class="status-tile {{ $selectedStatus === 'all' ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => 'all']) }}"><span>{{ __('root.all_statuses') }}</span><strong>{{ number_format($subordersTotal, 0, ',', ' ') }}</strong></a>
            @foreach($statusLabels as $statusKey => $statusLabel)
                <a class="status-tile {{ $selectedStatus === $statusKey ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => $statusKey]) }}"><span>{{ $statusLabel }}</span><strong>{{ number_format((int) ($statusCounts[$statusKey] ?? 0), 0, ',', ' ') }}</strong></a>
            @endforeach
        </div>
        <div class="lifecycle-filter">
            <label for="lifecycle-status">{{ __('root.filter_status') }}</label>
            <form method="GET" action="{{ route('root.backoffice.dashboard.orders') }}">
                <select id="lifecycle-status" name="status" onchange="this.form.submit()">
                    <option value="all" @selected($selectedStatus === 'all')>{{ __('root.all_statuses') }}</option>
                    @foreach($statusLabels as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($selectedStatus === $statusKey)>{{ $statusLabel }} ({{ (int) ($statusCounts[$statusKey] ?? 0) }})</option>
                    @endforeach
                </select>
                <noscript><button class="button button-small" type="submit">{{ __('operations.filter') }}</button></noscript>
            </form>
        </div>
        <h3>{{ __('root.primary_statuses') }}</h3>
        <div class="status-summary" aria-label="{{ __('operations.parent_order_status_counters') }}">
            <a class="status-tile {{ $selectedParentStatus === 'all' ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => $selectedStatus, 'order_status' => 'all']) }}"><span>{{ __('root.all_parent_orders') }}</span><strong>{{ number_format($ordersTotal, 0, ',', ' ') }}</strong></a>
            @foreach($parentStatusLabels as $parentStatusKey => $parentStatusLabel)
                <a class="status-tile {{ $selectedParentStatus === $parentStatusKey ? 'is-selected' : '' }}" href="{{ route('root.backoffice.dashboard.orders', ['status' => $selectedStatus, 'order_status' => $parentStatusKey]) }}"><span>{{ $parentStatusLabel }}</span><strong>{{ number_format((int) ($parentStatusCounts[$parentStatusKey] ?? 0), 0, ',', ' ') }}</strong></a>
            @endforeach
        </div>
        <div class="lifecycle-filter">
            <label for="lifecycle-parent-status">{{ __('root.filter_parent_orders') }}</label>
            <form method="GET" action="{{ route('root.backoffice.dashboard.orders') }}">
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
                <select id="lifecycle-parent-status" name="order_status" onchange="this.form.submit()">
                    <option value="all" @selected($selectedParentStatus === 'all')>{{ __('root.all_statuses') }}</option>
                    @foreach($parentStatusLabels as $parentStatusKey => $parentStatusLabel)
                        <option value="{{ $parentStatusKey }}" @selected($selectedParentStatus === $parentStatusKey)>{{ $parentStatusLabel }} ({{ (int) ($parentStatusCounts[$parentStatusKey] ?? 0) }})</option>
                    @endforeach
                </select>
                <noscript><button class="button button-small" type="submit">{{ __('operations.filter') }}</button></noscript>
            </form>
        </div>
        <h3>{{ __('root.parent_orders_view') }}</h3>
        <p class="muted">L’état d’une commande client est résumé à partir de ses {{ __('root.suborders') }} : entièrement livrée, partiellement livrée, clôturée sans livraison ou en cours. Le détail par coopérative reste indépendant.</p>
        @if($lifecycleOrders->isEmpty())
            <p class="empty">{{ __('root.no_customer_orders') }}</p>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>{{ __('root.parent_order') }}</th><th>{{ __('root.customer') }}</th><th>{{ __('root.actual_order_status') }}</th><th>Nombre de {{ __('root.suborders') }}</th><th>{{ __('root.status_distribution') }}</th><th>{{ __('root.access') }}</th></tr></thead>
                <tbody>
                @foreach($lifecycleOrders as $parentOrder)
                    @php($parentSubs = $parentOrder->cooperativeOrders)
                    @php($parentStatuses = $parentSubs->pluck('status')->map(fn ($status) => $status instanceof \BackedEnum ? $status->value : (string) $status))
                    @php($parentStatusSummary = $parentStatuses->countBy()->map(fn ($count, $status) => ($statusLabels[$status] ?? $status).' : '.$count)->implode(' · '))
                    @php($firstParentSub = $parentSubs->first())
                    <tr><th>{{ $parentOrder->reference }}</th><td>{{ $parentOrder->customer?->display_name ?: '—' }}</td><td><strong>{{ $parentStatusLabels[$parentOrder->status->value] ?? $parentOrder->status->value }}</strong></td><td>{{ $parentSubs->count() }}</td><td>{{ $parentStatusSummary }}</td><td><a class="button button-small" href="{{ route('root.backoffice.orders.cooperative.show', $firstParentSub) }}">{{ __('root.open_file') }}</a></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination">{{ $lifecycleOrders->links() }}</div>
        @endif
        <h3>Vue détaillée des {{ __('root.suborders') }}</h3>
        @if($lifecycleSuborders->isEmpty())
            <p class="empty">{{ __('root.no_suborders_filter') }}</p>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>{{ __('operations.suborder') }} / {{ __('root.parent_order') }}</th><th>{{ __('root.customer') }}</th><th>{{ __('root.coop') }}</th><th>{{ __('operations.status') }}</th><th>{{ __('root.delivery_stage') }}</th><th>{{ __('root.latest_event') }}</th><th>{{ __('root.history') }}</th></tr></thead>
                <tbody>
                @foreach($lifecycleSuborders as $suborder)
                    @php($mission = $suborder->deliveryMission)
                    @php($events = $mission?->events ?? collect())
                    @php($latestEvent = $events->sortByDesc('occurred_at')->first())
                    @php($currentStage = match($suborder->status->value) {
                        'awaiting_cooperative' => __('root.stage_awaiting_coop'),
                        'confirmed' => __('root.stage_confirmed'),
                        'preparing' => __('root.stage_preparing'),
                        'ready_for_shipment' => $mission ? __('root.stage_mission_created', ['status' => __('delivery.state.'.$mission->status)]) : __('root.stage_mission_check'),
                        'shipped' => $mission ? __('root.stage_carrier_tracking', ['status' => __('delivery.state.'.$mission->status)]) : __('root.stage_no_mission'),
                        'delivered' => __('root.stage_delivered'),
                        'refused' => __('root.stage_refused'),
                        'expired' => __('root.stage_expired'),
                        'cancelled' => __('root.stage_cancelled'),
                        'returned' => __('root.stage_returned'),
                        default => __('root.stage_admin_check'),
                    })
                    <tr><th><a href="{{ route('root.backoffice.orders.cooperative.show', $suborder) }}">{{ $suborder->reference }}</a><div class="muted">{{ $suborder->order?->reference ?? '—' }}</div></th><td>{{ $suborder->order?->customer?->display_name ?: '—' }}</td><td>{{ $suborder->cooperative?->localized_name ?? '—' }}</td><td><span class="status-pill">{{ $statusLabels[$suborder->status->value] ?? $suborder->status->value }}</span></td><td>{{ $currentStage }}@if($mission)<div class="muted">Mission : {{ $mission->reference ?? $mission->getKey() }}</div>@endif</td><td>@if($latestEvent){{ match($latestEvent->event_type) {'picking' => __('delivery.picking_validated'), 'delivered' => __('delivery.delivery_validated'), 'cancelled' => __('delivery.event_cancelled'), default => $latestEvent->event_type} }}<div class="muted">{{ $latestEvent->occurred_at?->format('d/m/Y H:i') ?? '—' }}</div>@else<span class="muted">{{ __('root.no_delivery_event') }}</span>@endif</td><td><a class="button button-small" href="{{ route('root.backoffice.orders.cooperative.show', $suborder) }}">{{ __('root.history_complete') }}</a></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination">{{ $lifecycleSuborders->links() }}</div>
        @endif
    </section>
    <section class="card">
        <h2>{{ __('root.top_products') }}</h2>
        <p class="muted">{{ __('root.top_products_note') }}</p>
        @if($popularItems->isEmpty())
            <p class="empty">{{ __('root.no_product_ordered') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('root.order_item') }}</th><th>{{ __('root.variant') }}</th><th>{{ __('root.quantity_requested') }}</th><th>{{ __('root.unit') }}</th><th>{{ __('root.order_lines') }}</th></tr></thead>
                    <tbody>
                        @foreach($popularItems as $item)
                            <tr>
                                <th>{{ $item['name'] }}</th>
                                <td>{{ $item['variant'] ?: '—' }}</td>
                                <td>{{ mahline_quantity($item['quantity'], $item['unit_code']) }}</td>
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
