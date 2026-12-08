@extends('layouts.customer')

@section('title', __('customer.dashboard'))

@section('content')
    <section class="card customer-welcome">
        <div>
            <h1>{{ __('customer.dashboard_greeting') }} {{ $user->first_name ?: __('customer.welcome_default') }} 👋</h1>
            <p>{{ __('customer.dashboard_intro') }}</p>
        </div>
        <a class="button" href="{{ route('storefront.products.index', ['locale' => app()->getLocale()]) }}">{{ __('customer.discover_shop') }}</a>
    </section>

    <section class="card">
        <div class="customer-section-title">
            <div>
                <h2>{{ __('customer.my_purchases') }}</h2>
                <p class="muted">{{ __('customer.purchases_intro') }}</p>
            </div>
        </div>
        <div class="customer-quick-grid">
            <a class="customer-quick-card" href="{{ route('storefront.products.index', ['locale' => app()->getLocale()]) }}">
                <strong>{{ __('customer.explore_shop') }}</strong>
                <p>{{ __('customer.explore_shop_desc') }}</p>
            </a>
            <a class="customer-quick-card" href="{{ route('sales.cart.page', ['locale' => app()->getLocale()]) }}">
                <strong>{{ __('customer.my_cart') }}</strong>
                <p>{{ __('customer.cart_desc') }}</p>
            </a>
            <a class="customer-quick-card" href="{{ route('customer.orders.index') }}">
                <strong>{{ __('customer.my_orders') }}</strong>
                <p>{{ __('customer.orders_desc') }}</p>
            </a>
        </div>
    </section>

    <section class="card">
        <h2>{{ __('customer.my_documents') }}</h2>
        <p class="muted">{{ __('customer.documents_intro') }}</p>
        <div class="actions">
            <a class="button" href="{{ route('customer.finance.invoices.index') }}">{{ __('customer.view_invoices') }}</a>
            <a class="button button-secondary" href="{{ route('customer.finance.receipts.index') }}">{{ __('customer.view_receipts') }}</a>
        </div>
    </section>

    <section class="card">
        <h2>{{ __('customer.my_account') }}</h2>
        <div class="customer-profile-summary">
            <p><strong>{{ __('customer.full_name') }}</strong><br>{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</p>
            <p><strong>{{ __('customer.email') }}</strong><br>{{ $user->email }}</p>
            <p><strong>{{ __('customer.phone') }}</strong><br>{{ $user->telephone ?: __('customer.not_provided') }}</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('customer.profile.edit') }}">{{ __('customer.edit_profile') }}</a>
            <a class="button button-secondary" href="{{ route('customer.security.password.edit') }}">{{ __('customer.account_security') }}</a>
            <a class="button button-secondary" href="{{ route('customer.security.devices.index') }}">{{ __('customer.devices') }}</a>
            <a class="button button-secondary" href="{{ route('notifications.index') }}">{{ __('customer.all_notifications') }}</a>
        </div>
    </section>
@endsection
