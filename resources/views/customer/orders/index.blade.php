@extends('layouts.customer')

@section('title', __('customer.orders_history'))

@push('styles')
    <style>
        .orders-toolbar{display:flex;gap:10px;flex-wrap:wrap;margin:16px 0}
        .orders-toolbar input,.orders-toolbar select{padding:10px 12px;border:1px solid #cbd8d1;border-radius:7px;background:#fff}
        .orders-toolbar button,.order-link{display:inline-block;padding:10px 14px;border-radius:7px;background:#1d5b49;color:#fff;text-decoration:none;border:0;cursor:pointer}
        .order-row{display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap;padding:16px 0;border-bottom:1px solid #e7eee9}
        .order-row:last-child{border-bottom:0}
        .order-meta{display:flex;gap:16px;flex-wrap:wrap;color:#65736e;font-size:14px;margin-top:6px}
        .status-pill{display:inline-block;padding:5px 9px;border-radius:999px;background:#edf3ef;color:#25483b;font-size:13px}
        .empty-state{text-align:center;padding:36px 12px}
    </style>
@endpush

@section('content')
    <section class="card">
        <h1>{{ __('customer.orders_history') }}</h1>
        <p class="muted">{{ __('customer.orders_history_intro') }}</p>

        <form class="orders-toolbar" method="GET" action="{{ route('customer.orders.index') }}">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80" placeholder="{{ __('customer.order_reference') }}" aria-label="{{ __('customer.search_reference') }}">
            <select name="status" aria-label="{{ __('customer.filter_status') }}">
                <option value="">{{ __('customer.all_statuses') }}</option>
                @foreach ($statusLabels as $value => $label)
                    @if (in_array($value, ['awaiting_cooperatives','partially_confirmed','confirmed','partially_refused','refused','preparing','partially_shipped','shipped','completed','partially_cancelled','cancelled'], true))
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endif
                @endforeach
            </select>
            <button type="submit">{{ __('customer.search') }}</button>
            @if (!empty($filters['q']) || !empty($filters['status']))
                <a href="{{ route('customer.orders.index') }}">{{ __('customer.clear') }}</a>
            @endif
        </form>

        @forelse ($orders as $order)
            <article class="order-row">
                <div>
                    <strong>{{ __('customer.order') }} {{ $order->reference }}</strong>
                    <div class="order-meta">
                        <span>{{ ($order->placed_at ?? $order->created_at)->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</span>
                        <span>{{ $order->cooperative_orders_count }} {{ __('customer.cooperatives_count') }}</span>
                        <span>{{ mahline_money($order->grand_total, $order->currency) }}</span>
                    </div>
                    <p><span class="status-pill">{{ $statusLabels[$order->status->value] ?? $order->status->value }}</span></p>
                </div>
                <a class="order-link" href="{{ route('customer.orders.show', $order) }}">{{ __('customer.view_details') }}</a>
            </article>
        @empty
            <div class="empty-state">
                <h2>{{ __('customer.no_orders') }}</h2>
                <p class="muted">{{ __('customer.no_orders_intro') }}</p>
                <a href="{{ route('storefront.products.index', ['locale' => app()->getLocale()]) }}">{{ __('customer.discover_shop') }}</a>
            </div>
        @endforelse

        <div>{{ $orders->links() }}</div>
    </section>
@endsection
