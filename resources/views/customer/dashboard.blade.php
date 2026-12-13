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
        <div class="customer-domain-grid">
            <a class="customer-domain-card" href="{{ route('customer.finance.invoices.index') }}"><strong>{{ __('customer.view_invoices') }}</strong><span aria-hidden="true">→</span></a>
            <a class="customer-domain-card" href="{{ route('customer.finance.receipts.index') }}"><strong>{{ __('customer.view_receipts') }}</strong><span aria-hidden="true">→</span></a>
        </div>
    </section>

    <section class="card">
        <h2>{{ __('customer.my_account') }}</h2>
        <div class="customer-profile-summary">
            <p><strong>{{ __('customer.full_name') }}</strong><br>{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</p>
            <p><strong>{{ __('customer.email') }}</strong><br>{{ $user->email }}</p>
            <p><strong>{{ __('customer.phone') }}</strong><br>{{ $user->telephone ?: __('customer.not_provided') }}</p>
        </div>
        <div class="customer-domain-grid">
            <a class="customer-domain-card" href="{{ route('customer.profile.edit') }}"><strong>{{ __('customer.edit_profile') }}</strong><span aria-hidden="true">→</span></a>
            <a class="customer-domain-card" href="{{ route('customer.security.password.edit') }}"><strong>{{ __('customer.account_security') }}</strong><span aria-hidden="true">→</span></a>
            <a class="customer-domain-card" href="{{ route('customer.security.devices.index') }}"><strong>{{ __('customer.devices') }}</strong><span aria-hidden="true">→</span></a>
            <a class="customer-domain-card" href="{{ route('notifications.index') }}"><strong>{{ __('customer.all_notifications') }}</strong><span aria-hidden="true">→</span></a>
        </div>
    </section>
@endsection

@push('styles')
<style>
.customer-domain-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-top:14px}
.customer-domain-card{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:76px;padding:16px;border:1px solid #e5ebee;border-radius:13px;background:#fff;color:#263b31;text-decoration:none;transition:transform .15s,border-color .15s,box-shadow .15s}
.customer-domain-card:hover,.customer-domain-card:focus-visible{transform:translateY(-2px);border-color:#a8d9bb;box-shadow:0 7px 18px rgba(15,23,42,.06);text-decoration:none;outline:3px solid rgba(22,131,75,.13);outline-offset:2px}
.customer-domain-card span{color:#16834b;font-size:19px}
@media(max-width:480px){.customer-domain-grid{grid-template-columns:1fr}}
</style>
@endpush
