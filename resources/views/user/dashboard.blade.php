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

    <section class="dashboard-grid" aria-label="Vue d'ensemble de mon espace">
        <article class="dashboard-card dashboard-card-primary">
            <span class="dashboard-card-label"><span aria-hidden="true">◉</span> {{ __('dashboard.my_account') }}</span>
            <strong class="dashboard-card-value">{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</strong>
            <span class="dashboard-card-note">{{ $user->email }}</span>
        </article>
        <article class="dashboard-card">
            <span class="dashboard-card-label"><span aria-hidden="true">⌂</span> {{ __('dashboard.my_cooperative') }}</span>
            <strong class="dashboard-card-value">{{ $user->cooperative?->name ?? __('dashboard.no_cooperative') }}</strong>
            <span class="dashboard-card-note">{{ __('dashboard.authorized_scope') }}</span>
        </article>
        <article class="dashboard-card">
            <span class="dashboard-card-label"><span aria-hidden="true">✓</span> {{ __('dashboard.account_state') }}</span>
            <strong class="dashboard-card-value">{{ $user->status->value }}</strong>
            <span class="dashboard-card-note">{{ __('dashboard.mahline_access') }}</span>
        </article>
        <article class="dashboard-card">
            <span class="dashboard-card-label"><span aria-hidden="true">▦</span> Espace opérationnel</span>
            <strong class="dashboard-card-value">Collaborateur</strong>
            <span class="dashboard-card-note">Commandes et inventaire de votre coopérative</span>
        </article>
    </section>

    <div class="user-content-grid">
        <div>
            <section class="user-panel" aria-labelledby="user-work-title">
                <div class="user-panel-heading">
                    <h2 id="user-work-title">{{ __('dashboard.my_work') }}</h2>
                    <span class="badge">Espace opérationnel</span>
                </div>
                <div class="user-panel-body">
                    <p class="muted" style="margin:0 0 15px">{{ __('dashboard.work_intro') }}</p>
                    <div class="user-quick-grid">
                        <a class="user-quick-link" href="{{ route('backoffice.orders.cooperative.index') }}">
                            <span class="user-quick-icon" aria-hidden="true">▤</span>
                            <span><span class="user-quick-title">{{ __('dashboard.prepare_orders') }}</span><span class="user-quick-note">Consulter les commandes à traiter</span></span>
                        </a>
                        <a class="user-quick-link" href="{{ route('backoffice.inventory.index') }}">
                            <span class="user-quick-icon" aria-hidden="true">▣</span>
                            <span><span class="user-quick-title">{{ __('dashboard.view_stock') }}</span><span class="user-quick-note">Accéder à l'espace inventaire</span></span>
                        </a>
                        <a class="user-quick-link" href="{{ route('inventory.security-reports.index') }}">
                            <span class="user-quick-icon" aria-hidden="true">⌕</span>
                            <span><span class="user-quick-title">{{ __('dashboard.stock_security_reports') }}</span><span class="user-quick-note">Consulter les rapports disponibles</span></span>
                        </a>
                        <a class="user-quick-link" href="{{ route('notifications.index') }}">
                            <span class="user-quick-icon" aria-hidden="true">♧</span>
                            <span><span class="user-quick-title">{{ __('dashboard.my_notifications') }}</span><span class="user-quick-note">Voir les alertes de votre compte</span></span>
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
                    <h2 id="user-account-title">Informations du compte</h2>
                </div>
                <div class="user-panel-body">
                    <div class="user-info-row"><span>Nom</span><strong>{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</strong></div>
                    <div class="user-info-row"><span>E-mail</span><strong>{{ $user->email }}</strong></div>
                    <div class="user-info-row"><span>Coopérative</span><strong>{{ $user->cooperative?->name ?? __('dashboard.no_cooperative') }}</strong></div>
                    <div class="user-info-row"><span>Statut</span><strong><span class="badge">{{ $user->status->value }}</span></strong></div>
                </div>
            </section>

            <section class="user-panel" aria-labelledby="user-shortcuts-title">
                <div class="user-panel-heading">
                    <h2 id="user-shortcuts-title">Accès rapides</h2>
                </div>
                <div class="user-panel-body" style="display:grid;gap:10px">
                    <a href="{{ route('backoffice.orders.cooperative.index') }}">→ {{ __('navigation.preparation_orders') }}</a>
                    <a href="{{ route('backoffice.inventory.index') }}">→ {{ __('navigation.stock') }}</a>
                    <a href="{{ route('backoffice.profile.edit') }}">→ {{ __('navigation.staff_profile') }}</a>
                    <a href="{{ route('notifications.index') }}">→ {{ __('dashboard.my_notifications') }}</a>
                </div>
            </section>
        </aside>
    </div>
@endsection
