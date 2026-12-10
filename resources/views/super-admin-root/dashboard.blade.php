@extends('layouts.root')

@section('title', __('root.dashboard_page_title'))

@section('content')
    <div class="root-dashboard-heading">
        <div><span class="root-eyebrow">{{ __('root.global_pilotage') }}</span><h1>{{ __('root.dashboard') }}</h1><p class="muted">{{ __('root.dashboard_subtitle') }}</p></div>
        <a class="button" href="{{ route('root.backoffice.users.index', ['role' => 'super_admin']) }}">＋ {{ __('root.assign_super_admin') }}</a>
    </div>

    <section class="root-kpi-grid" aria-label="{{ __('root.global_indicators') }}">
        <a class="root-kpi root-kpi-blue" href="{{ route('root.backoffice.cooperatives.index') }}">
            <span class="root-kpi-label">{{ __('root.active_cooperatives') }}</span><strong>{{ number_format($cooperativeStatuses['active'] ?? 0, 0, ',', ' ') }}</strong>
            <small>{{ __('root.cooperative_total', ['count' => number_format($cooperativeTotal, 0, ',', ' ')]) }}</small><span class="root-kpi-more">{{ __('root.view_cooperatives') }} ↗</span><span class="root-kpi-decoration">◈</span>
        </a>
        <a class="root-kpi root-kpi-green" href="{{ route('root.backoffice.dashboard.orders') }}">
            <span class="root-kpi-label">{{ __('root.completed_orders') }}</span><strong>{{ number_format($ordersTotal, 0, ',', ' ') }}</strong>
            <small>{{ __('root.suborders_total', ['count' => number_format($subordersTotal, 0, ',', ' ')]) }}</small><span class="root-kpi-more">{{ __('root.view_orders') }} ↗</span><span class="root-kpi-decoration">▤</span>
        </a>
        <a class="root-kpi root-kpi-gold" href="{{ route('root.backoffice.dashboard.orders') }}#order-lifecycle">
            <span class="root-kpi-label">{{ __('root.pending_orders') }}</span><strong>{{ number_format($pendingOrdersTotal, 0, ',', ' ') }}</strong>
            <small>{{ __('root.pending_suborders', ['count' => number_format($pendingSubordersTotal, 0, ',', ' ')]) }}</small><span class="root-kpi-more">{{ __('root.process_pending') }} ↗</span><span class="root-kpi-decoration">◷</span>
        </a>
        <a class="root-kpi root-kpi-red" href="{{ route('root.backoffice.dashboard.orders') }}">
            <span class="root-kpi-label">{{ __('root.delivered_orders') }}</span><strong>{{ number_format($deliveredOrdersTotal, 0, ',', ' ') }}</strong>
            <small>{{ __('root.delivered_suborders', ['count' => number_format($deliveredSubordersTotal, 0, ',', ' ')]) }}</small><span class="root-kpi-more">{{ __('root.track_deliveries') }} ↗</span><span class="root-kpi-decoration">✓</span>
        </a>
    </section>

    <section class="root-shortcuts-section">
        <div class="root-section-heading"><div><h2>{{ __('root.quick_access') }}</h2><p class="muted">{{ __('root.open_management_domains') }}</p></div></div>
        <div class="root-shortcuts-grid">
            <a href="{{ route('root.backoffice.cooperatives.index') }}"><span>✎</span><b>{{ __('root.manage_storefront') }}</b><small>{{ __('root.choose_cooperative_to_edit_storefront') }}</small></a>
            <a href="{{ route('root.backoffice.cooperatives.index') }}"><span>◈</span><b>{{ __('root.cooperatives') }}</b><small>{{ __('root.accounts_and_statuses') }}</small></a>
            <a href="{{ route('root.backoffice.users.index') }}"><span>♙</span><b>{{ __('root.user_accounts') }}</b><small>{{ __('root.roles_and_access') }}</small></a>
            <a href="{{ route('root.backoffice.categories.index') }}"><span>▧</span><b>{{ __('root.global_categories') }}</b><small>{{ __('root.global_reference') }}</small></a>
            <a href="{{ route('backoffice.inventory.index') }}"><span>▦</span><b>{{ __('root.inventory') }}</b><small>{{ __('root.stock_movements') }}</small></a>
            <a href="{{ route('inventory.security-reports.index') }}"><span>⚑</span><b>{{ __('root.stock_security_reports') }}</b><small>{{ __('root.reports_and_incidents') }}</small></a>
            <a href="{{ route('media.incidents.index') }}"><span>▧</span><b>{{ __('root.media_incidents') }}</b><small>{{ __('root.reports_and_incidents') }}</small></a>
            <a href="{{ route('root.backoffice.dashboard.orders') }}"><span>▤</span><b>{{ __('root.orders_management') }}</b><small>{{ __('root.global_tracking') }}</small></a>
            <a href="{{ route('backoffice.finance.invoices.index') }}"><span>▨</span><b>{{ __('root.finance_delivery') }}</b><small>{{ __('root.invoices_and_documents') }}</small></a>
            <a href="{{ route('root.backoffice.delivery-missions.index') }}"><span>➤</span><b>{{ __('root.delivery_missions') }}</b><small>{{ __('root.missions_tracking') }}</small></a>
            <a href="{{ route('root.backoffice.cooperative-publications.index') }}"><span>◉</span><b>Marketplace</b><small>{{ __('root.cooperative_publications') }}</small></a>
            <a href="{{ route('root.backoffice.security.sessions.index') }}"><span>⚿</span><b>{{ __('root.access_security') }}</b><small>{{ __('root.sessions_devices') }}</small></a>
            <a href="{{ route('notifications.index') }}"><span>♢</span><b>{{ __('root.notifications') }}</b><small>{{ __('root.notifications_center') }}</small></a>
        </div>
    </section>

    <div class="root-data-grid">
        <section class="root-panel">
            <div class="root-panel-heading"><div><h2>{{ __('root.cooperatives_by_status') }}</h2><p class="muted">{{ __('root.current_distribution') }}</p></div><a href="{{ route('root.backoffice.cooperatives.index') }}">{{ __('root.view_all') }} ↗</a></div>
            @php($cooperativeMax = max(1, (int) $cooperativeStatuses->max()))
            <div class="root-status-list">
                @foreach($cooperativeStatuses as $status => $count)
                    <a class="root-status-row" href="{{ route('root.backoffice.cooperatives.index', ['status' => $status]) }}">
                        <span>{{ __('root.status_'.$status) }}</span><span class="root-status-track"><i style="width:{{ min(100, ($count / $cooperativeMax) * 100) }}%"></i></span><b>{{ number_format($count, 0, ',', ' ') }}</b>
                    </a>
                @endforeach
            </div>
        </section>
        <section class="root-panel">
            <div class="root-panel-heading"><div><h2>{{ __('root.users_by_status') }}</h2><p class="muted">{{ __('root.account_status') }}</p></div><a href="{{ route('root.backoffice.users.index') }}">{{ __('root.view_all') }} ↗</a></div>
            @php($userStatusMax = max(1, (int) $userStatuses->max()))
            <div class="root-status-list">
                @foreach($userStatuses as $status => $count)
                    <a class="root-status-row" href="{{ route('root.backoffice.users.index', ['status' => $status]) }}">
                        <span>{{ ucfirst(str_replace('_', ' ', $status)) }}</span><span class="root-status-track"><i style="width:{{ min(100, ($count / $userStatusMax) * 100) }}%"></i></span><b>{{ number_format($count, 0, ',', ' ') }}</b>
                    </a>
                @endforeach
            </div>
        </section>
        <section class="root-panel">
            <div class="root-panel-heading"><div><h2>{{ __('root.users_by_role') }}</h2><p class="muted">{{ __('root.profile_distribution') }}</p></div><a href="{{ route('root.backoffice.users.index') }}">{{ __('root.view_all') }} ↗</a></div>
            @php($roleMax = max(1, (int) $usersByRole->max()))
            <div class="root-status-list">
                @foreach($usersByRole as $role => $count)
                    <a class="root-status-row" href="{{ route('root.backoffice.users.index', ['role' => $role]) }}">
                        <span>{{ __('root.role_'.$role) }}</span><span class="root-status-track"><i style="width:{{ min(100, ($count / $roleMax) * 100) }}%"></i></span><b>{{ number_format($count, 0, ',', ' ') }}</b>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <section class="root-panel root-activity-panel">
        <div class="root-panel-heading"><div><h2>{{ __('root.recent_activity') }}</h2><p class="muted">{{ __('root.latest_events') }}</p></div><span class="root-live-label"><i></i> {{ __('root.system_journal') }}</span></div>
        @if($recentActivities->isEmpty())
            <p class="empty">{{ __('root.no_activity') }}</p>
        @else
            <div class="table-wrap"><table><thead><tr><th>{{ __('root.event') }}</th><th>{{ __('root.actor') }}</th><th>{{ __('root.subject') }}</th><th>{{ __('root.date') }}</th></tr></thead><tbody>
                @foreach($recentActivities as $activity)
                    <tr>
                        <td>{{ str($activity->event_key)->replace(['_', '.'], ' ')->headline() }}</td>
                        <td>{{ $recentActivityActors->get((string) $activity->actor_id)?->display_name ?? ($activity->actor_id ? __('root.unavailable_account') : __('root.system')) }}</td>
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
.root-dashboard-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px}.root-eyebrow{display:inline-block;margin-bottom:7px;color:#9a7b3d;font-size:10px;font-weight:800;letter-spacing:.16em}.root-dashboard-heading h1{margin:0 0 5px}.root-dashboard-heading p{margin:0;font-size:13px}
.root-kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:25px}.root-kpi{position:relative;isolation:isolate;display:flex;min-height:145px;flex-direction:column;gap:5px;overflow:hidden;padding:17px 18px 0;border-radius:8px;color:#fff!important;box-shadow:0 3px 8px rgba(25,40,50,.12);transition:transform .16s,box-shadow .16s}.root-kpi:hover,.root-kpi:focus-visible{transform:translateY(-2px);box-shadow:0 7px 16px rgba(25,40,50,.17);outline:3px solid rgba(7,91,62,.18);outline-offset:2px}.root-kpi-blue{background:#2879df}.root-kpi-green{background:#19865d}.root-kpi-gold{background:#e9b51d;color:#24302e!important}.root-kpi-red{background:#cf3d4b}.root-kpi-label{font-size:12px;font-weight:650;opacity:.94}.root-kpi strong{font-size:32px;line-height:1.15;font-weight:750}.root-kpi small{font-size:11px;opacity:.88}.root-kpi-more{position:relative;z-index:2;display:block;margin: auto -18px 0;padding:9px 12px;text-align:center;background:rgba(0,0,0,.12);font-size:11px;font-weight:650}.root-kpi-decoration{position:absolute;z-index:-1;right:15px;top:16px;font-size:54px;line-height:1;opacity:.15}.root-shortcuts-section{margin:0 0 23px}.root-section-heading,.root-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:13px}.root-section-heading h2,.root-panel-heading h2{margin:0 0 4px;font-size:16px}.root-section-heading p,.root-panel-heading p{margin:0;font-size:11px}.root-shortcuts-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:12px}.root-shortcuts-grid a{display:grid;grid-template-columns:36px minmax(0,1fr);grid-template-rows:auto auto;align-items:center;column-gap:11px;min-height:88px;padding:14px;border:1px solid #e4e9ed;border-radius:12px;background:#fff;color:#34434d;text-decoration:none;box-shadow:0 1px 4px rgba(30,45,55,.04);transition:border-color .15s,transform .15s,box-shadow .15s}.root-shortcuts-grid a:hover,.root-shortcuts-grid a:focus-visible{border-color:#8db6a1;transform:translateY(-2px);box-shadow:0 7px 16px rgba(30,45,55,.07);outline:3px solid rgba(7,91,62,.13);outline-offset:2px}.root-shortcuts-grid a>span{grid-row:1/3;display:grid;place-items:center;width:34px;height:34px;border-radius:8px;background:#edf5f0;color:#176747;font-size:18px}.root-shortcuts-grid b{font-size:11px}.root-shortcuts-grid small{font-size:10px;color:#82909a}.root-data-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:16px}.root-panel{min-width:0;padding:17px;border:1px solid #e4e9ed;border-radius:8px;background:#fff;box-shadow:0 2px 7px rgba(30,45,55,.045)}.root-panel-heading>a{font-size:11px;font-weight:650}.root-status-list{display:grid;gap:13px}.root-status-row{display:grid;grid-template-columns:minmax(75px,1fr) minmax(55px,1.2fr) 27px;align-items:center;gap:8px;color:#4c5962;font-size:10px}.root-status-row b{text-align:end;font-size:11px}.root-status-track{height:7px;overflow:hidden;border-radius:9px;background:#edf1f3}.root-status-track i{display:block;height:100%;border-radius:9px;background:linear-gradient(90deg,#0a6746,#64b38c)}.root-activity-panel{margin-top:15px}.root-live-label{display:inline-flex;align-items:center;gap:6px;color:#77858f;font-size:10px}.root-live-label i{width:7px;height:7px;border-radius:50%;background:#2ca66d}.root-activity-panel .table-wrap{overflow-x:auto}.root-activity-panel table{min-width:650px}
@media(max-width:1100px){.root-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.root-shortcuts-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.root-data-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.root-data-grid .root-panel:last-child{grid-column:1/-1}}
@media(max-width:650px){.root-dashboard-heading{align-items:flex-start;flex-direction:column}.root-kpi-grid{gap:10px}.root-kpi{min-height:137px;padding:14px 13px 0}.root-kpi-more{margin-inline:-13px}.root-kpi strong{font-size:27px}.root-kpi small{font-size:10px}.root-shortcuts-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.root-data-grid{grid-template-columns:1fr}.root-data-grid .root-panel:last-child{grid-column:auto}.root-panel{padding:14px}}
@media(max-width:380px){.root-kpi-grid{grid-template-columns:1fr}.root-shortcuts-grid{grid-template-columns:1fr}}
</style>
@endpush
