@extends('layouts.user')

@section('title', __('dashboard.my_workspace'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('dashboard.hello') }} {{ $user->first_name ?: __('dashboard.welcome_default') }} 👋</h1>
            <p class="muted">{{ __('dashboard.personal_space') }}</p>
            <p class="muted">{{ __('dashboard.workspace_intro') }}</p>
        </div>
        <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('dashboard.view_orders') }}</a>
    </div>

    <section class="dashboard-grid" aria-label="Mon compte">
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.my_account') }}</span>
            <strong>{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</strong>
            <small>{{ $user->email }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.my_cooperative') }}</span>
            <strong>{{ $user->cooperative?->name ?? __('dashboard.no_cooperative') }}</strong>
            <small>{{ __('dashboard.authorized_scope') }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.account_state') }}</span>
            <strong>{{ $user->status->value }}</strong>
            <small>{{ __('dashboard.mahline_access') }}</small>
        </article>
    </section>

    <section class="card">
        <h2>{{ __('dashboard.my_work') }}</h2>
        <p class="muted">{{ __('dashboard.work_intro') }}</p>
        <div class="actions">
            <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('dashboard.prepare_orders') }}</a>
            <a class="button button-secondary" href="{{ route('backoffice.inventory.index') }}">{{ __('dashboard.view_stock') }}</a>
            <a class="button button-secondary" href="{{ route('inventory.security-reports.index') }}">{{ __('dashboard.stock_security_reports') }}</a>
        </div>
    </section>

    <section class="card">
        <h2>{{ __('dashboard.account_security') }}</h2>
        <p class="muted">{{ __('dashboard.keep_updated') }}</p>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('backoffice.profile.edit') }}">{{ __('dashboard.edit_profile') }}</a>
            <a class="button button-secondary" href="{{ route('security.password.edit') }}">{{ __('dashboard.change_password') }}</a>
            <a class="button button-secondary" href="{{ route('backoffice.security.sessions.index') }}">{{ __('dashboard.my_sessions') }}</a>
            <a class="button button-secondary" href="{{ route('backoffice.security.devices.index') }}">{{ __('dashboard.my_devices') }}</a>
            <a class="button button-secondary" href="{{ route('notifications.index') }}">{{ __('dashboard.my_notifications') }}</a>
        </div>
    </section>
@endsection
