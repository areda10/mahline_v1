@extends('layouts.admin')

@section('title', __('dashboard.super_admin_title'))

@section('content')
    <header class="executive-heading">
        <div>
            <span class="executive-eyebrow"><span></span> {{ __('dashboard.executive_eyebrow') }}</span>
            <h1>{{ __('dashboard.coops_overview') }}</h1>
            <p>{{ __('dashboard.coops_intro') }}</p>
        </div>
        @can('viewAny', \App\Domains\Cooperatives\Models\Cooperative::class)
            <a class="button" href="{{ route('backoffice.cooperatives.index') }}">{{ __('dashboard.view_my_coops') }}</a>
        @endcan
    </header>

    <section class="executive-section" aria-labelledby="executive-metrics-title">
        <div class="executive-section-heading">
            <h2 id="executive-metrics-title">{{ __('dashboard.main_indicators') }}</h2>
            <span>{{ __('dashboard.assignment_scope') }}</span>
        </div>
        <div class="executive-metrics">
            <article class="executive-metric metric-indigo">
                <span class="metric-icon" aria-hidden="true">♙</span>
                <div><span class="metric-label">{{ __('dashboard.assigned_coops') }}</span><strong>{{ number_format($cooperativeTotal, 0, ',', ' ') }}</strong><small>{{ __('dashboard.within_scope') }}</small></div>
            </article>
            <article class="executive-metric metric-green">
                <span class="metric-icon" aria-hidden="true">♧</span>
                <div><span class="metric-label">{{ __('dashboard.users') }}</span><strong>{{ number_format($userTotal, 0, ',', ' ') }}</strong><small>{{ __('dashboard.unverified_count', ['count' => number_format($unverifiedUsers, 0, ',', ' ')]) }}</small></div>
            </article>
            <article class="executive-metric metric-orange">
                <span class="metric-icon" aria-hidden="true">▤</span>
                <div><span class="metric-label">{{ __('dashboard.catalogues') }}</span><strong>{{ number_format($catalogTotal, 0, ',', ' ') }}</strong><small>{{ __('dashboard.active_count', ['count' => number_format($activeCatalogTotal, 0, ',', ' ')]) }}</small></div>
            </article>
            <article class="executive-metric metric-purple">
                <span class="metric-icon" aria-hidden="true">◇</span>
                <div><span class="metric-label">{{ __('dashboard.products') }}</span><strong>{{ number_format($productTotal, 0, ',', ' ') }}</strong><small>{{ __('dashboard.active_count', ['count' => number_format($activeProductTotal, 0, ',', ' ')]) }}</small></div>
            </article>
        </div>
        <div class="executive-secondary-metrics">
            <article><span class="secondary-icon">▦</span><div><span>{{ __('dashboard.accessible_categories') }}</span><strong>{{ number_format($categoryTotal, 0, ',', ' ') }}</strong></div><small>{{ __('dashboard.active_categories_count', ['count' => number_format($activeCategoryTotal, 0, ',', ' ')]) }}</small></article>
            @foreach($cooperativeStatuses as $status => $count)
                <article><span class="secondary-icon">●</span><div><span>{{ __('dashboard.cooperative') }} · {{ __('dashboard.status_'.$status) }}</span><strong>{{ number_format($count, 0, ',', ' ') }}</strong></div></article>
            @endforeach
        </div>
    </section>

    <section class="card cooperative-context-card" aria-labelledby="cooperative-context-title">
        <div class="executive-section-heading">
            <h2 id="cooperative-context-title">{{ __('dashboard.select_working_cooperative') }}</h2>
            <span>{{ __('dashboard.context_applies_to_session') }}</span>
        </div>
        @if($cooperatives->isEmpty())
            <p class="empty">{{ __('dashboard.no_assigned_coops') }}</p>
        @else
            <form method="POST" action="{{ route('backoffice.cooperative-context.select') }}" class="cooperative-context-form">
                @csrf
                <div class="cooperative-context-field">
                    <label for="cooperative-context-id">{{ __('dashboard.cooperative') }}</label>
                    <select id="cooperative-context-id" name="cooperative_id" required>
                        <option value="">{{ __('dashboard.choose_cooperative') }}</option>
                        @foreach($cooperatives as $cooperative)
                            <option value="{{ $cooperative->getKey() }}" @selected((string) optional($selectedCooperative)->getKey() === (string) $cooperative->getKey())>
                                {{ $cooperative->localized_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('cooperative_id')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button class="button" type="submit">{{ __('dashboard.access_cooperative') }}</button>
            </form>
            @if($selectedCooperative)
                <div class="cooperative-context-active" role="status">
                    <strong>{{ __('dashboard.active_cooperative_context') }} :</strong>
                    {{ $selectedCooperative->localized_name }}
                    <span class="badge">{{ __('dashboard.status_'.$selectedCooperative->status->value) }}</span>
                </div>
                <div class="cooperative-context-shortcuts">
                    @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)
                        <a class="cooperative-context-domain-card" href="{{ route('backoffice.catalogs.index', ['cooperative' => $selectedCooperative->getKey()]) }}"><span aria-hidden="true">▤</span><strong>{{ __('dashboard.catalogues_link') }}</strong><small>{{ __('dashboard.catalogues') }}</small><b aria-hidden="true">→</b></a>
                    @endcan
                    @can('viewAny', \App\Domains\Categories\Models\Category::class)
                        <a class="cooperative-context-domain-card" href="{{ route('backoffice.categories.index', ['cooperative' => $selectedCooperative->getKey()]) }}"><span aria-hidden="true">▦</span><strong>{{ __('dashboard.categories_link') }}</strong><small>{{ __('dashboard.accessible_categories') }}</small><b aria-hidden="true">→</b></a>
                    @endcan
                    @can('viewAny', \App\Domains\Products\Models\Product::class)
                        <a class="cooperative-context-domain-card" href="{{ route('backoffice.products.index', ['cooperative' => $selectedCooperative->getKey()]) }}"><span aria-hidden="true">◇</span><strong>{{ __('dashboard.products_link') }}</strong><small>{{ __('dashboard.products') }}</small><b aria-hidden="true">→</b></a>
                    @endcan
                </div>
            @endif
        @endif
    </section>

    <section class="executive-section" aria-labelledby="executive-actions-title">
        <div class="executive-section-heading">
            <h2 id="executive-actions-title">{{ __('dashboard.quick_operational_access') }}</h2>
            <span>{{ __('dashboard.authorized_shortcuts') }}</span>
        </div>
        <div class="executive-actions" aria-label="{{ __('dashboard.authorized_shortcuts') }}">
            @can('viewAny', \App\Domains\Cooperatives\Models\Cooperative::class)
            <a href="{{ route('backoffice.cooperatives.index') }}"><span class="action-icon action-blue">✎</span><span><strong>{{ __('dashboard.manage_storefront') }}</strong><small>{{ __('dashboard.choose_cooperative_to_edit_storefront') }}</small></span><b>›</b></a>
            <a href="{{ route('backoffice.cooperatives.index') }}"><span class="action-icon action-blue">♧</span><span><strong>{{ __('dashboard.my_cooperatives') }}</strong><small>{{ __('dashboard.consult_assigned_coops') }}</small></span><b>›</b></a>
            @endcan
            @can('viewAny', \App\Domains\Identity\Users\Models\User::class)
            <a href="{{ route('backoffice.users.index') }}"><span class="action-icon action-green">♙</span><span><strong>{{ __('dashboard.users') }}</strong><small>{{ __('dashboard.follow_team') }}</small></span><b>›</b></a>
            @endcan
            <a href="{{ route('backoffice.orders.cooperative.index') }}"><span class="action-icon action-orange">▣</span><span><strong>{{ __('dashboard.cooperative_orders') }}</strong><small>{{ __('dashboard.follow_orders') }}</small></span><b>›</b></a>
            @if($user->hasPermission('inventory.stock.view'))
            <a href="{{ route('backoffice.inventory.index') }}"><span class="action-icon action-cyan">▤</span><span><strong>{{ __('navigation.inventory') }}</strong><small>{{ __('dashboard.authorized_stock') }}</small></span><b>›</b></a>
            @endif
            @if($user->hasPermission('inventory.security_reports.view'))
            <a href="{{ route('inventory.security-reports.index') }}"><span class="action-icon action-orange">⌁</span><span><strong>{{ __('dashboard.stock_security') }}</strong><small>{{ __('dashboard.stock_incidents') }}</small></span><b>›</b></a>
            @endif
            <a href="{{ route('notifications.index') }}"><span class="action-icon action-blue">♧</span><span><strong>{{ __('dashboard.notifications') }}</strong><small>{{ __('dashboard.workspace_alerts') }}</small></span><b>›</b></a>
            @can('finance.invoices.view')
                <a href="{{ route('backoffice.finance.invoices.index') }}"><span class="action-icon action-purple">▧</span><span><strong>{{ __('dashboard.invoices') }}</strong><small>{{ __('dashboard.financial_documents') }}</small></span><b>›</b></a>
            @endcan
        </div>
    </section>

    <section class="card executive-cooperatives" aria-labelledby="assigned-cooperatives-title">
        <div class="executive-section-heading">
            <h2 id="assigned-cooperatives-title">{{ __('dashboard.assigned_coops_section') }}</h2>
            @can('viewAny', \\App\\Domains\\Cooperatives\\Models\\Cooperative::class)
                <a href="{{ route('backoffice.cooperatives.index') }}">{{ __('dashboard.show_all') }} <span aria-hidden="true">›</span></a>
            @endcan
        </div>
        @if($cooperatives->isEmpty())
            <p class="empty">{{ __('dashboard.no_assigned_coops') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('dashboard.cooperative') }}</th><th>{{ __('dashboard.cooperative_status') }}</th><th>{{ __('dashboard.access') }}</th></tr></thead>
                    <tbody>
                        @foreach($cooperatives as $cooperative)
                            <tr>
                                <td><strong>{{ $cooperative->localized_name }}</strong></td>
                                <td><span class="badge">{{ __('dashboard.status_'.$cooperative->status->value) }}</span></td>
                                <td>
                                    <div class="cooperative-row-actions">
                                        <a class="cooperative-open-link" href="{{ route('backoffice.cooperatives.show', $cooperative) }}">{{ __('dashboard.cooperative_profile') }}</a>
                                        @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)
                                            <a href="{{ route('backoffice.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('dashboard.catalogues_link') }}</a>
                                        @endcan
                                        @can('viewAny', \App\Domains\Categories\Models\Category::class)
                                            <a href="{{ route('backoffice.categories.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('dashboard.categories_link') }}</a>
                                        @endcan
                                        @can('viewAny', \App\Domains\Products\Models\Product::class)
                                            <a href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('dashboard.products_link') }}</a>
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
.executive-actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(225px,1fr));gap:13px}
.executive-actions>a{display:flex;align-items:flex-start;gap:12px;min-width:0;min-height:118px;padding:17px;border:1px solid #e5eaf1;border-radius:14px;background:#fff;color:#24344a;text-decoration:none;transition:transform .15s ease,border-color .15s ease,box-shadow .15s ease}
.executive-actions>a:hover,.executive-actions>a:focus-visible{transform:translateY(-2px);border-color:#b8c5f3;box-shadow:0 7px 18px rgba(26,42,68,.08);text-decoration:none;outline:3px solid rgba(83,102,213,.16);outline-offset:2px}
.action-icon{display:grid;place-items:center;flex:0 0 40px;width:40px;height:40px;border-radius:11px;font-size:19px}
.action-blue{background:#edf0ff;color:#5366d5}.action-green{background:#e8f5ef;color:#39916c}.action-orange{background:#fff2e5;color:#cf812f}.action-cyan{background:#e8f5f8;color:#328ba2}.action-purple{background:#f2ebff;color:#8657c9}
.executive-actions>a>span:nth-child(2){display:flex;flex:1;flex-direction:column;gap:6px;min-width:0;padding-top:2px}
.executive-actions strong{font-size:13px}.executive-actions small{color:#8793a3;font-size:11px;line-height:1.4}
.executive-actions b{color:#9aa5b4;font-size:22px;font-weight:400}
.cooperative-context-card{margin-bottom:24px}.cooperative-context-form{display:flex;align-items:flex-end;gap:12px;max-width:760px}.cooperative-context-field{flex:1;min-width:0}.cooperative-context-field label{display:block;margin-bottom:7px;font-weight:700}.cooperative-context-field select{width:100%;min-height:44px;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:#fff;font:inherit}.cooperative-context-active{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin-top:15px;color:#334155}.cooperative-context-shortcuts{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:11px;margin-top:15px}.cooperative-context-domain-card{display:flex;align-items:center;gap:10px;min-height:74px;padding:13px;border:1px solid #e5eaf1;border-radius:12px;background:#fff;color:#24344a;text-decoration:none;transition:transform .15s,border-color .15s,box-shadow .15s}.cooperative-context-domain-card:hover,.cooperative-context-domain-card:focus-visible{transform:translateY(-2px);border-color:#b8c5f3;box-shadow:0 7px 18px rgba(26,42,68,.07);text-decoration:none;outline:3px solid rgba(83,102,213,.14);outline-offset:2px}.cooperative-context-domain-card>span{display:grid;place-items:center;flex:0 0 36px;width:36px;height:36px;border-radius:10px;background:#edf1fb;color:#5366d5;font-size:18px}.cooperative-context-domain-card strong{flex:1;font-size:12px}.cooperative-context-domain-card small{display:none}.cooperative-context-domain-card b{color:#9aa5b4;font-size:18px;font-weight:400}.executive-cooperatives{margin-top:4px}
.executive-cooperatives .executive-section-heading{margin-bottom:15px}
.executive-cooperatives .executive-section-heading h2{font-size:17px}
.cooperative-open-link{font-weight:700}
.cooperative-row-actions{display:flex;flex-wrap:wrap;gap:7px 12px;font-size:12px}
.cooperative-row-actions a{font-weight:700;white-space:nowrap}
body.super-admin-theme .executive-metric,body.super-admin-theme .executive-secondary-metrics article,body.super-admin-theme .executive-actions>a{border-color:#e7ebf2}
@media(max-width:1050px){.executive-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:680px){.executive-actions{grid-template-columns:repeat(auto-fit,minmax(205px,1fr))}.cooperative-context-form{align-items:stretch;flex-direction:column}.cooperative-context-form .button{width:100%}.executive-heading{align-items:flex-start;flex-direction:column}.executive-heading>.button{width:100%;text-align:center}.executive-metrics{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.executive-metric{align-items:flex-start;flex-direction:column;gap:10px;padding:13px;min-height:132px}.metric-icon{width:40px;height:40px;flex-basis:40px}.executive-metric strong{font-size:22px}.executive-actions{grid-template-columns:minmax(0,1fr)}.executive-section-heading>span{display:none}}
@media(max-width:380px){.executive-metrics{grid-template-columns:minmax(0,1fr)}.executive-metric{align-items:center;flex-direction:row;min-height:96px}}
</style>
@endpush
