@extends('layouts.storefront')

@section('title', __('storefront.store_title'))
@section('meta_description', __('storefront.store_desc'))

@section('content')
<section style="padding:30px 0 24px">
    <span class="shop-eyebrow">{{ __('storefront.eyebrow') }}</span>
    <h1 class="shop-title">{{ __('storefront.store_title') }}</h1>
    <p class="shop-muted" style="max-width:650px;margin:0">{{ __('storefront.store_intro') }}</p>
</section>

<form method="GET" action="{{ route('storefront.products.index') }}" class="shop-card shop-filters" style="padding:18px;margin-bottom:24px">
    <div class="shop-filter-grid">
        <div>
            <label class="shop-label" for="q">{{ __('storefront.search') }}</label>
            <input class="shop-input" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('storefront.search_placeholder') }}">
        </div>
        <div id="categories">
            <label class="shop-label" for="category_id">{{ __('storefront.category') }}</label>
            <select class="shop-input" id="category_id" name="category_id">
                <option value="">{{ __('storefront.all') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->getKey() }}" @selected(($filters['category_id'] ?? '') === (string) $category->getKey())>{{ $category->localized_name }}</option>
                @endforeach
            </select>
        </div>
        <div id="cooperatives">
            <label class="shop-label" for="cooperative_id">{{ __('storefront.cooperative') }}</label>
            <select class="shop-input" id="cooperative_id" name="cooperative_id">
                <option value="">{{ __('storefront.all') }}</option>
                @foreach ($cooperatives as $cooperative)
                    <option value="{{ $cooperative->getKey() }}" @selected(($filters['cooperative_id'] ?? '') === (string) $cooperative->getKey())>{{ $cooperative->localized_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="shop-label" for="min_price">{{ __('storefront.min_price') }}</label>
            <input class="shop-input" id="min_price" name="min_price" type="number" min="0" step="0.01" value="{{ $filters['min_price'] ?? '' }}">
        </div>
        <div>
            <label class="shop-label" for="max_price">{{ __('storefront.max_price') }}</label>
            <input class="shop-input" id="max_price" name="max_price" type="number" min="0" step="0.01" value="{{ $filters['max_price'] ?? '' }}">
        </div>
    </div>
    <div class="shop-filter-footer">
        <div class="shop-sort-control">
            <label class="shop-label" for="sort" style="margin:0">{{ __('storefront.sort') }}</label>
            <select class="shop-input" id="sort" name="sort" style="width:auto;min-width:170px">
                <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('storefront.newest') }}</option>
                <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>{{ __('storefront.price_asc') }}</option>
                <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>{{ __('storefront.price_desc') }}</option>
                <option value="name" @selected(($filters['sort'] ?? '') === 'name')>{{ __('storefront.name_sort') }}</option>
            </select>
        </div>
        <div class="shop-filter-actions">
            <a class="shop-button shop-button-secondary" href="{{ route('storefront.products.index') }}">{{ __('storefront.reset') }}</a>
            <button class="shop-button" type="submit">{{ __('storefront.apply') }}</button>
        </div>
    </div>
</form>

<div style="display:flex;justify-content:space-between;align-items:end;gap:12px;margin-bottom:14px">
    <div>
        <h2 style="font-size:20px;margin:0">{{ __('storefront.products') }}</h2>
        <p class="shop-muted" style="margin:3px 0 0;font-size:12px">{{ $products->total() }} {{ __('storefront.results') }}</p>
    </div>
</div>

@if ($products->isEmpty())
    <div class="shop-card" style="padding:42px 20px;text-align:center">
        <h2 style="margin:0 0 8px">{{ __('storefront.none') }}</h2>
        <p class="shop-muted">{{ __('storefront.change_filters') }}</p>
        <a class="shop-button shop-button-secondary" href="{{ route('storefront.products.index') }}">{{ __('storefront.all_products') }}</a>
    </div>
@else
    <div class="shop-grid">
        @foreach ($products as $product)
            @php
                $variantPrices = $product->activeVariants
                    ->map(static fn ($variant) => $variant->price ?? $product->price)
                    ->filter(static fn ($price) => $price !== null);
                $displayPrice = $variantPrices->isNotEmpty()
                    ? $variantPrices->min()
                    : $product->price;
            @endphp
            <article class="shop-card">
                <a href="{{ route('storefront.products.show', $product) }}" style="display:block;text-decoration:none">
                    @if ($product->primaryImage)
                        <img class="shop-product-image" loading="lazy" src="{{ route('media.variant', ['media' => $product->primaryImage, 'variant' => 'medium']) }}" alt="{{ $product->localized_name }}">
                    @else
                        <div class="shop-placeholder">{{ __('storefront.image_soon') }}</div>
                    @endif
                </a>
                <div class="shop-product-body">
                    <a class="shop-pill" href="{{ route('storefront.cooperatives.show', $product->cooperative) }}" style="text-decoration:none">{{ $product->cooperative->localized_name }}</a>
                    <h3 style="font-size:15px;line-height:1.35;margin:10px 0 7px">
                        <a href="{{ route('storefront.products.show', $product) }}" style="text-decoration:none">{{ $product->localized_name }}</a>
                    </h3>
                    <div class="shop-price">@if ($product->activeVariants->isNotEmpty()) {{ __('storefront.from') }} @endif {{ mahline_money($displayPrice, 'DH') }}</div>
                    @if ($product->unit)
                        <div class="shop-muted" style="font-size:11px">Par {{ $product->reference_value !== null ? mahline_quantity($product->reference_value, $product->unit->code) . ' ' : '' }}{{ $product->unit->code }}</div>
                    @elseif ($product->activeVariants->isNotEmpty())
                        <div class="shop-muted" style="font-size:11px">{{ __('storefront.variants') }}</div>
                    @endif
                    <a href="{{ route('storefront.products.show', $product) }}" class="shop-button shop-button-secondary" style="width:100%;margin-top:13px">{{ __('storefront.view_product') }}</a>
                    @if ($product->activeVariants->isEmpty())
                        @auth
                            @if (auth()->user()->hasRole('customer'))
                                <button type="button" class="shop-button shop-button-secondary" data-add-cart data-product-id="{{ $product->getKey() }}" data-cart-url="{{ route('sales.cart.show', [], false) }}" data-cart-store-url="{{ route('sales.cart.items.store', [], false) }}" style="width:100%;margin-top:8px">{{ __('storefront.add_cart') }}</button>
                                <form method="POST" action="{{ route('sales.cart.checkout.direct.start') }}" style="margin-top:8px">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->getKey() }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button class="shop-button" type="submit" style="width:100%">{{ __('storefront.order') }}</button>
                                </form>
                            @elseif (auth()->user()->hasRole('user') || auth()->user()->hasRole('cooperative_admin') || auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('super_admin_root'))
                                <span class="shop-muted" style="display:block;margin-top:8px;font-size:11px">{{ __('storefront.customer_only') }}</span>
                            @endif
                        @else
                            <button type="button" class="shop-button shop-button-secondary" data-add-cart data-product-id="{{ $product->getKey() }}" data-cart-url="{{ route('sales.cart.show', [], false) }}" data-cart-store-url="{{ route('sales.cart.items.store', [], false) }}" style="width:100%;margin-top:8px">{{ __('storefront.add_cart') }}</button>
                        @endauth
                    @else
                        <a href="{{ route('storefront.products.show', $product) }}" class="shop-button shop-button-secondary" style="width:100%;margin-top:8px">{{ __('storefront.choose_variant') }}</a>
                        @auth
                            @if (auth()->user()->hasRole('customer'))
                                <a href="{{ route('storefront.products.show', $product) }}" class="shop-button" style="width:100%;margin-top:8px">{{ __('storefront.choose_order_variant') }}</a>
                            @elseif (auth()->user()->hasRole('user') || auth()->user()->hasRole('cooperative_admin') || auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('super_admin_root'))
                                <span class="shop-muted" style="display:block;margin-top:8px;font-size:11px">{{ __('storefront.customer_only') }}</span>
                            @endif
                        @endauth
                    @endif
                    <p data-cart-feedback="{{ $product->getKey() }}" role="status" class="shop-muted" style="font-size:11px;min-height:16px;margin:5px 0 0"></p>
                </div>
            </article>
        @endforeach
    </div>
    <div style="margin-top:24px">{{ $products->links() }}</div>
@endif


@php
    $shopHasFilters = array_intersect(
        array_keys(request()->query()),
        ['q', 'category_id', 'cooperative_id', 'min_price', 'max_price', 'sort'],
    ) !== [];
    $shopCanonicalParameters = ['locale' => app()->getLocale()];
    if (! $shopHasFilters && (int) request()->query('page', 1) > 1) {
        $shopCanonicalParameters['page'] = (int) request()->query('page');
    }
    $shopCanonicalUrl = rtrim((string) config('app.url'), '/')
        . route('storefront.products.index', $shopCanonicalParameters, false);

    $shopItemList = $products->getCollection()
        ->values()
        ->map(static fn ($product, $index) => [
            '@type' => 'ListItem',
            'position' => (($products->currentPage() - 1) * $products->perPage()) + $index + 1,
            'name' => $product->localized_name,
            'url' => rtrim((string) config('app.url'), '/')
                . route('storefront.products.show', [
                    'locale' => app()->getLocale(),
                    'product' => $product,
                ], false),
        ])
        ->all();
@endphp
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => __('storefront.store_title'),
    'description' => __('storefront.store_desc'),
    'url' => $shopCanonicalUrl,
    'mainEntity' => [
        '@type' => 'ItemList',
        'numberOfItems' => $products->total(),
        'itemListElement' => $shopItemList,
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const formatCount = value => Number(value || 0).toLocaleString(document.documentElement.lang === 'ar' ? 'ar-MA' : (document.documentElement.lang === 'en' ? 'en-MA' : 'fr-MA'));

    document.querySelectorAll('[data-add-cart]').forEach(button => {
        button.addEventListener('click', async () => {
            const productId = button.dataset.productId;
            const feedback = document.querySelector('[data-cart-feedback="' + CSS.escape(productId) + '"]');
            if (!productId || button.disabled) return;

            button.disabled = true;
            button.textContent = '{{ __('storefront.adding') }}';
            if (feedback) {
                feedback.className = 'shop-muted';
                feedback.textContent = '';
            }

            try {
                const cartResponse = await fetch(button.dataset.cartUrl, {
                    headers: {'Accept': 'application/json'},
                    credentials: 'same-origin'
                });
                const cartPayload = await cartResponse.json();
                if (!cartResponse.ok) {
                    throw new Error(cartPayload.message || '{{ __('storefront.cart_error') }}');
                }

                const response = await fetch(button.dataset.cartStoreUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        product_id: productId,
                        product_variant_id: null,
                        quantity: '1',
                        expected_version: cartPayload.data.version
                    })
                });
                const payload = await response.json();
                if (!response.ok) {
                    const errors = Object.values(payload.errors || {}).flat();
                    throw new Error(payload.message || errors.join(' ') || '{{ __('storefront.add_error') }}');
                }

                const count = (payload.data?.items || []).reduce(
                    (total, item) => total + Number(item.quantity || 0), 0
                );
                document.querySelectorAll('[data-cart-count]').forEach(element => {
                    element.textContent = formatCount(count);
                });

                button.textContent = '{{ __('storefront.added') }}';
                if (feedback) {
                    feedback.className = 'shop-alert';
                    feedback.textContent = '{{ __('storefront.added_feedback') }}';
                }
            } catch (error) {
                button.disabled = false;
                button.textContent = '{{ __('storefront.add_cart') }}';
                if (feedback) {
                    feedback.className = 'shop-alert shop-error';
                    feedback.textContent = error.message;
                }
            }
        });
    });
});
</script>
@endpush

@endsection
