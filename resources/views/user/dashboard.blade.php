@extends('layouts.user')

@section('title', __('dashboard.my_workspace'))
@section('breadcrumb', __('navigation.dashboard'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('dashboard.hello') }} {{ $user->first_name ?: __('dashboard.welcome_default') }} 👋</h1>
            <p>{{ __('dashboard.personal_space') }} — {{ __('dashboard.workspace_intro') }}</p>
        </div>
        <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">
            <span aria-hidden="true">＋</span> {{ __('dashboard.prepare_orders') }}
        </a>
    </div>

    <section class="dashboard-grid" aria-label="{{ __('dashboard.overview_aria') }}">
        <article class="dashboard-card dashboard-card-primary">
            <span class="dashboard-card-label"><span aria-hidden="true">◉</span> {{ __('dashboard.my_account') }}</span>
            <strong class="dashboard-card-value">{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</strong>
            <span class="dashboard-card-note">{{ $user->email }}</span>
        </article>
        <article class="dashboard-card">
            <span class="dashboard-card-label"><span aria-hidden="true">⌂</span> {{ __('dashboard.my_cooperative') }}</span>
            <strong class="dashboard-card-value">{{ $user->cooperative?->localized_name ?? __('dashboard.no_cooperative') }}</strong>
            <span class="dashboard-card-note">{{ __('dashboard.authorized_scope') }}</span>
        </article>
        <article class="dashboard-card">
            <span class="dashboard-card-label"><span aria-hidden="true">✓</span> {{ __('dashboard.account_state') }}</span>
            <strong class="dashboard-card-value">{{ __('dashboard.status_'.$user->status->value) }}</strong>
            <span class="dashboard-card-note">{{ __('dashboard.mahline_access') }}</span>
        </article>
        <article class="dashboard-card">
            <span class="dashboard-card-label"><span aria-hidden="true">▦</span> {{ __('dashboard.operational_space') }}</span>
            <strong class="dashboard-card-value">{{ __('dashboard.member_role') }}</strong>
            <span class="dashboard-card-note">{{ __('dashboard.cooperative_orders_inventory') }}</span>
        </article>
    </section>

    <div class="user-content-grid">
        <div>
            <section class="user-panel" aria-labelledby="user-work-title">
                <div class="user-panel-heading">
                    <h2 id="user-work-title">{{ __('dashboard.my_work') }}</h2>
                    <span class="badge">{{ __('dashboard.operational_badge') }}</span>
                </div>
                <div class="user-panel-body">
                    <p class="muted" style="margin:0 0 15px">{{ __('dashboard.work_intro') }}</p>
                    <div class="user-quick-grid">
                        <a class="user-quick-link" href="{{ route('backoffice.orders.cooperative.index') }}">
                            <span class="user-quick-icon" aria-hidden="true">▤</span>
                            <span><span class="user-quick-title">{{ __('dashboard.prepare_orders') }}</span><span class="user-quick-note">{{ __('dashboard.view_orders_to_process') }}</span></span>
                        </a>
                        @if($user->cooperative_id && $user->hasPermission('products.view'))
                            <a class="user-quick-link" href="{{ route('backoffice.products.index', ['cooperative' => $user->cooperative_id]) }}">
                                <span class="user-quick-icon" aria-hidden="true">◇</span>
                                <span><span class="user-quick-title">{{ __('navigation.products') }}</span><span class="user-quick-note">{{ __('dashboard.manage_products') }}</span></span>
                            </a>
                        @endif
                        @if($user->hasPermission('inventory.stock.view'))
                            <a class="user-quick-link" href="{{ route('backoffice.inventory.index') }}">
                                <span class="user-quick-icon" aria-hidden="true">▣</span>
                                <span><span class="user-quick-title">{{ __('dashboard.view_stock') }}</span><span class="user-quick-note">{{ __('dashboard.open_inventory_workspace') }}</span></span>
                            </a>
                        @endif
                        @if($user->hasPermission('inventory.security_reports.view_own'))
                            <a class="user-quick-link" href="{{ route('inventory.security-reports.index') }}">
                                <span class="user-quick-icon" aria-hidden="true">⌕</span>
                                <span><span class="user-quick-title">{{ __('dashboard.stock_security_reports') }}</span><span class="user-quick-note">{{ __('dashboard.view_available_reports') }}</span></span>
                            </a>
                        @endif
                        <a class="user-quick-link" href="{{ route('notifications.index') }}">
                            <span class="user-quick-icon" aria-hidden="true">♧</span>
                            <span><span class="user-quick-title">{{ __('dashboard.my_notifications') }}</span><span class="user-quick-note">{{ __('dashboard.view_account_alerts') }}</span></span>
                        </a>
                    </div>
                </div>
            </section>

            <section class="user-panel" aria-labelledby="user-security-title">
                <div class="user-panel-heading">
                    <h2 id="user-security-title">{{ __('dashboard.account_security') }}</h2>
                </div>
                <div class="user-panel-body">
                    <p class="muted" style="margin:0 0 14px">{{ __('dashboard.keep_updated') }}</p>
                    <div class="actions">
                        <a class="button button-secondary" href="{{ route('backoffice.profile.edit') }}">{{ __('dashboard.edit_profile') }}</a>
                        <a class="button button-secondary" href="{{ route('security.password.edit') }}">{{ __('dashboard.change_password') }}</a>
                        <a class="button button-secondary" href="{{ route('backoffice.security.sessions.index') }}">{{ __('dashboard.my_sessions') }}</a>
                        <a class="button button-secondary" href="{{ route('backoffice.security.devices.index') }}">{{ __('dashboard.my_devices') }}</a>
                    </div>
                </div>
            </section>
        </div>

        <aside>
            <section class="user-panel" aria-labelledby="user-account-title">
                <div class="user-panel-heading">
                    <h2 id="user-account-title">{{ __('dashboard.account_information') }}</h2>
                </div>
                <div class="user-panel-body">
                    <div class="user-info-row"><span>{{ __('dashboard.name') }}</span><strong>{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</strong></div>
                    <div class="user-info-row"><span>{{ __('dashboard.email') }}</span><strong>{{ $user->email }}</strong></div>
                    <div class="user-info-row"><span>{{ __('dashboard.cooperative') }}</span><strong>{{ $user->cooperative?->localized_name ?? __('dashboard.no_cooperative') }}</strong></div>
                    <div class="user-info-row"><span>{{ __('dashboard.status') }}</span><strong><span class="badge">{{ __('dashboard.status_'.$user->status->value) }}</span></strong></div>
                </div>
            </section>

            <section class="user-panel" aria-labelledby="user-shortcuts-title">
                <div class="user-panel-heading">
                    <h2 id="user-shortcuts-title">{{ __('dashboard.quick_access') }}</h2>
                </div>
                <div class="user-panel-body user-domain-grid">
                    <a class="user-domain-card" href="{{ route('backoffice.orders.cooperative.index') }}"><span class="user-domain-icon" aria-hidden="true">▤</span><span>{{ __('navigation.preparation_orders') }}</span><b aria-hidden="true">→</b></a>
                    @if($user->cooperative_id && $user->hasPermission('products.view'))
                        <a class="user-domain-card" href="{{ route('backoffice.products.index', ['cooperative' => $user->cooperative_id]) }}"><span class="user-domain-icon" aria-hidden="true">◇</span><span>{{ __('navigation.products') }}</span><b aria-hidden="true">→</b></a>
                    @endif
                    @if($user->hasPermission('inventory.stock.view'))
                        <a class="user-domain-card" href="{{ route('backoffice.inventory.index') }}"><span class="user-domain-icon" aria-hidden="true">▣</span><span>{{ __('navigation.stock') }}</span><b aria-hidden="true">→</b></a>
                    @endif
                    @if($user->hasPermission('inventory.security_reports.view_own'))
                        <a class="user-domain-card" href="{{ route('inventory.security-reports.index') }}"><span class="user-domain-icon" aria-hidden="true">⚑</span><span>{{ __('dashboard.stock_security_reports') }}</span><b aria-hidden="true">→</b></a>
                    @endif
                    <a class="user-domain-card" href="{{ route('backoffice.profile.edit') }}"><span class="user-domain-icon" aria-hidden="true">♙</span><span>{{ __('navigation.staff_profile') }}</span><b aria-hidden="true">→</b></a>
                    <a class="user-domain-card" href="{{ route('notifications.index') }}"><span class="user-domain-icon" aria-hidden="true">♧</span><span>{{ __('dashboard.my_notifications') }}</span><b aria-hidden="true">→</b></a>
                </div>
            </section>
        </aside>
    </div>
@endsection

@push('styles')
<style>
.user-domain-grid{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:11px!important}
.user-domain-card{display:flex;align-items:center;gap:10px;min-height:72px;padding:13px;border:1px solid #e5ebee;border-radius:12px;background:#fff;color:#263b31;text-decoration:none;font-weight:650;transition:transform .15s,border-color .15s,box-shadow .15s}
.user-domain-card:hover,.user-domain-card:focus-visible{transform:translateY(-2px);border-color:#a8d9bb;box-shadow:0 6px 16px rgba(15,23,42,.06);text-decoration:none;outline:3px solid rgba(22,131,75,.13);outline-offset:2px}
.user-domain-card>span:nth-child(2){flex:1;min-width:0}
.user-domain-card>b{color:#16834b;font-size:18px;font-weight:500}
.user-domain-icon{display:grid;place-items:center;flex:0 0 36px;width:36px;height:36px;border-radius:10px;background:#eaf8f0;color:#16834b;font-size:18px}
.user-quick-link{min-height:94px}
@media(max-width:520px){.user-domain-grid{grid-template-columns:1fr}}
</style>
@endpush
