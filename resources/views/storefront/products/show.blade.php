@extends('layouts.storefront')

@php($productSeoDescription = $product->localized_description ?: ($product->localized_name.' — '.__('storefront.store_desc')))
@section('title', $product->localized_name.' — '.$product->cooperative->localized_name)
@section('meta_description', \Illuminate\Support\Str::limit(trim(strip_tags((string) $productSeoDescription)), 155))

@section('content')
<?php

use Illuminate\Support\Str;

$productUrl = rtrim((string) config('app.url'), '/').route('storefront.products.show', ['locale' => app()->getLocale(), 'product' => $product], false);
$shopUrl = rtrim((string) config('app.url'), '/').route('storefront.products.index', ['locale' => app()->getLocale()], false);
$productOfferPrices = $product->activeVariants
    ->map(fn ($variant) => $variant->price ?? $product->price)
    ->filter(fn ($price) => $price !== null)
    ->map(fn ($price) => (float) $price);
// MAHLINE V1 is Morocco-only: storefront prices and structured offers are always MAD.
$productCurrency = 'MAD';
$productOffers = $product->activeVariants->isNotEmpty()
    ? ($productOfferPrices->isNotEmpty() ? [
        '@type' => 'AggregateOffer',
        'priceCurrency' => $productCurrency,
        'lowPrice' => number_format($productOfferPrices->min(), 2, '.', ''),
        'highPrice' => number_format($productOfferPrices->max(), 2, '.', ''),
        'offerCount' => $productOfferPrices->count(),
        'url' => $productUrl,
    ] : null)
    : ($product->price !== null ? [
        '@type' => 'Offer',
        'priceCurrency' => $productCurrency,
        'price' => (string) $product->price,
        'url' => $productUrl,
    ] : null);

echo '<script type="application/ld+json">'.json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => __('storefront.shop_breadcrumb'),
            'item' => $shopUrl,
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => $product->localized_name,
            'item' => $productUrl,
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).'</script>';
echo '<script type="application/ld+json">'.json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->localized_name,
    'description' => Str::limit(strip_tags((string) ($product->localized_description ?: ($product->localized_name.' — '.__('storefront.store_desc')))), 500),
    'url' => $productUrl,
    'manufacturer' => [
        '@type' => 'Organization',
        '@id' => rtrim((string) config('app.url'), '/').route('storefront.cooperatives.show', ['locale' => app()->getLocale(), 'cooperative' => $product->cooperative], false).'#organization',
        'name' => $product->cooperative->localized_name,
    ],
    'image' => ($product->primaryImage || $product->images->isNotEmpty())
        ? rtrim((string) config('app.url'), '/').route('media.variant', ['media' => $product->primaryImage ?? $product->images->first(), 'variant' => 'large'], false)
        : null,
    'offers' => $productOffers,
], fn ($value) => $value !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).'</script>';
?>
<nav aria-label="{{ __('storefront.shop_breadcrumb') }}" style="margin-bottom:18px;font-size:12px">
    <ol style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;list-style:none;padding:0;margin:0">
        <li><a href="{{ route('storefront.products.index') }}" style="color:#52675c">{{ __('storefront.shop_breadcrumb') }}</a></li>
        <li aria-hidden="true" class="shop-muted">/</li>
        <li aria-current="page">{{ $product->localized_name }}</li>
    </ol>
</nav>

<div class="shop-product-detail" style="display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:34px;align-items:start">
    <section>
        @if ($product->images->isNotEmpty())
            <div class="shop-card" style="padding:10px">
                <img id="product-main-image" src="{{ route('media.variant', ['media' => $product->primaryImage ?? $product->images->first(), 'variant' => 'large']) }}" alt="{{ $product->localized_name }}" style="width:100%;max-height:560px;object-fit:contain;background:#f1f4f0;border-radius:10px">
            </div>
            @if ($product->images->count() > 1)
                <div style="display:flex;gap:9px;overflow:auto;margin-top:10px">
                    @foreach ($product->images as $image)
                        <button type="button" data-product-image="{{ route('media.variant', ['media' => $image, 'variant' => 'medium']) }}" style="width:76px;height:76px;flex:0 0 76px;padding:3px;border:1px solid #dfe6df;border-radius:8px;background:white;cursor:pointer">
                            <img src="{{ route('media.variant', ['media' => $image, 'variant' => 'thumbnail']) }}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:5px">
                        </button>
                    @endforeach
                </div>
            @endif
        @else
            <div class="shop-placeholder" style="aspect-ratio:4/3;border-radius:14px">{{ __('storefront.image_soon') }}</div>
        @endif
    </section>

    <section class="shop-card" style="padding:clamp(20px,4vw,34px)">
        <a class="shop-eyebrow" href="{{ route('storefront.cooperatives.show', $product->cooperative) }}" style="text-decoration:none">{{ $product->cooperative->localized_name }}</a>
        <h1 class="shop-title" style="font-size:clamp(26px,3vw,36px)">{{ $product->localized_name }}</h1>
        <div class="shop-price" id="selected-price" style="font-size:26px">
            @if ($hasVariants)
                {{ __('storefront.select_variant') }}
            @else
                {{ mahline_money($product->price ?? 0, 'DH') }}
            @endif
        </div>
        <p class="shop-muted" id="selected-unit" style="font-size:12px;margin:3px 0 20px">
            {{ $product->unit?->label ? __('storefront.per').' '.($product->reference_value !== null ? mahline_quantity($product->reference_value, $product->unit?->code).' ' : '').$product->unit->code : '' }}
        </p>

        @if ($product->categories->isNotEmpty())
            <div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:18px">
                @foreach ($product->categories as $category)
                    <a class="shop-pill" href="{{ route('storefront.products.index', ['category_id' => $category->getKey()]) }}" style="text-decoration:none">{{ $category->localized_name }}</a>
                @endforeach
            </div>
        @endif

        @if ($product->localized_description)
            <div style="padding:17px 0;border-top:1px solid var(--shop-line);border-bottom:1px solid var(--shop-line);white-space:pre-line">{{ $product->localized_description }}</div>
        @endif

        @if ($hasVariants)
            <div style="margin-top:20px">
                @if ($variantsAvailable)
                    <label class="shop-label" for="product-variant">{{ __('storefront.choose_variant') }}</label>
                    <select class="shop-input" id="product-variant" required>
                        <option value="" data-price="" data-unit="">{{ __('storefront.select_option') }}</option>
                        @foreach ($product->activeVariants as $variant)
                            <option value="{{ $variant->getKey() }}" data-price="{{ $variant->price ?? $product->price }}" data-unit="{{ $variant->unit?->code }}" data-reference="{{ $variant->reference_value !== null ? mahline_quantity($variant->reference_value, $variant->unit?->code) : '' }}" data-unit-code="{{ $variant->unit?->code ?? $product->unit?->code }}" data-label="{{ $variant->label }}">
                                {{ $variant->label }} — {{ mahline_money($variant->price ?? $product->price, 'DH') }} / {{ $variant->reference_value !== null ? mahline_quantity($variant->reference_value, $variant->unit?->code) : '' }} {{ $variant->unit?->code }}
                            </option>
                        @endforeach
                    </select>
                    <p class="shop-muted" style="font-size:11px;margin:6px 0 0">{{ __('storefront.variant_note') }}</p>
                @else
                    <p class="shop-alert shop-error" style="margin:0">{{ __('storefront.no_variants') }}</p>
                    <input type="hidden" id="product-variant" value="">
                @endif
            </div>
        @else
            <input type="hidden" id="product-variant" value="">
        @endif

        <div style="display:flex;gap:12px;align-items:end;margin-top:18px">
            <div style="width:130px">
                <label class="shop-label" for="product-quantity">{{ __('storefront.quantity') }}</label>
                <input class="shop-input" id="product-quantity" type="number"
                       min="1"
                       max="100"
                       step="1"
                       value="1" required>
            </div>
            @auth
                @if (auth()->user()->hasRole('customer'))
                    <button class="shop-button shop-button-secondary" id="add-to-cart" type="button" style="flex:1;min-height:43px" @disabled($hasVariants && ! $variantsAvailable)>{{ __('storefront.add_cart') }}</button>
                @else
                    <span class="shop-muted" style="font-size:11px">{{ __('storefront.customer_only') }}</span>
                @endif
            @else
                <button class="shop-button shop-button-secondary" id="add-to-cart" type="button" style="flex:1;min-height:43px" @disabled($hasVariants && ! $variantsAvailable)>{{ __('storefront.add_cart') }}</button>
            @endauth
        </div>
        @auth
            @if (auth()->user()->hasRole('customer'))
                <form method="POST" action="{{ route('sales.cart.checkout.direct.start') }}" style="margin-top:10px">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->getKey() }}">
                    <input type="hidden" name="product_variant_id" id="direct-product-variant" value="">
                    <input type="hidden" name="quantity" id="direct-product-quantity" value="1">
                    <button class="shop-button" id="buy-now" type="submit" style="width:100%;min-height:45px" @disabled($hasVariants && ! $variantsAvailable)>{{ __('storefront.buy_now') }}</button>
                </form>
            @else
                <p class="shop-muted" style="font-size:11px;margin-top:10px">{{ __('storefront.customer_only') }}</p>
            @endif
        @else
            <a class="shop-button" href="{{ route('customer.login') }}" style="display:block;text-align:center;margin-top:10px">{{ __('storefront.login_to_order') }}</a>
        @endauth
        <p id="add-cart-feedback" role="status" class="shop-muted" style="font-size:12px;min-height:20px;margin:10px 0 0"></p>

        <div style="display:flex;gap:10px;align-items:center;padding-top:18px;margin-top:10px;border-top:1px solid var(--shop-line)">
            @if ($product->cooperative->logo)
                <img src="{{ route('media.variant', ['media' => $product->cooperative->logo, 'variant' => 'thumbnail']) }}" alt="" style="width:42px;height:42px;border-radius:50%;object-fit:cover">
            @endif
            <div>
                <strong style="font-size:12px">{{ $product->cooperative->localized_name }}</strong>
                <div class="shop-muted" style="font-size:11px">{{ __('storefront.active_coop_product') }}</div>
            </div>
        </div>
    </section>
</div>

@if ($relatedProducts->isNotEmpty())
    <section style="margin-top:44px">
        <h2 style="font-size:21px;margin-bottom:16px">{{ __('storefront.related_products') }}</h2>
        <div class="shop-grid">
            @foreach ($relatedProducts as $related)
                <article class="shop-card">
                    <a href="{{ route('storefront.products.show', $related) }}" style="text-decoration:none">
                        @if ($related->primaryImage)
                            <img class="shop-product-image" loading="lazy" src="{{ route('media.variant', ['media' => $related->primaryImage, 'variant' => 'medium']) }}" alt="{{ $related->localized_name }}">
                        @else
                            <div class="shop-placeholder">{{ __('storefront.image_soon') }}</div>
                        @endif
                        <div class="shop-product-body">
                            <h3 style="font-size:14px;margin:0 0 7px">{{ $related->localized_name }}</h3>
                            @php
                                $relatedVariantPrices = $related->activeVariants
                                    ->map(static fn ($variant) => $variant->price ?? $related->price)
                                    ->filter(static fn ($price) => $price !== null);
                                $relatedDisplayPrice = $relatedVariantPrices->isNotEmpty()
                                    ? $relatedVariantPrices->min()
                                    : $related->price;
                            @endphp
                            <div class="shop-price">
                                @if ($related->activeVariants->isNotEmpty())
                                    {{ __('storefront.from') }}
                                @endif
                                {{ mahline_money($relatedDisplayPrice, 'DH') }}
                            </div>
                        </div>
                    </a>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const variant = document.getElementById('product-variant');
    const price = document.getElementById('selected-price');
    const unit = document.getElementById('selected-unit');
    const add = document.getElementById('add-to-cart');
    const feedback = document.getElementById('add-cart-feedback');
    const quantity = document.getElementById('product-quantity');
    let selectedUnitCode = @json($product->unit?->code);
    const directVariant = document.getElementById('direct-product-variant');
    const directQuantity = document.getElementById('direct-product-quantity');
    const buyNow = document.getElementById('buy-now');

    variant?.addEventListener('change', () => {
        const option = variant.options[variant.selectedIndex];
        if (directVariant) directVariant.value = variant.value || '';
        selectedUnitCode = option.dataset.unitCode || selectedUnitCode;
        if (quantity) {
            quantity.min = '1';
            quantity.step = '1';
            if (!Number.isInteger(Number(quantity.value))) {
                quantity.value = String(Math.max(1, Math.floor(Number(quantity.value) || 1)));
            }
        }
        if (price) {
            price.textContent = option.dataset.price
                ? window.mahlineFormatMoney(option.dataset.price)
                : '{{ __('storefront.select_variant') }}';
        }
        if (unit) unit.textContent = option.dataset.unit ? @json(__('storefront.per')) + ' ' + (option.dataset.reference ? option.dataset.reference + ' ' : '') + option.dataset.unit : '';
    });

    document.querySelectorAll('[data-product-image]').forEach((button) => {
        button.addEventListener('click', () => {
            const main = document.getElementById('product-main-image');
            if (main) main.src = button.dataset.productImage;
        });
    });

    buyNow?.addEventListener('click', event => {
        const variantId = variant?.value || '';
        if (variant?.tagName === 'SELECT' && !variantId) {
            event.preventDefault();
            feedback.textContent = '{{ __('storefront.select_variant_error') }}';
            return;
        }
        const amount = Number(quantity.value);
        if (!Number.isFinite(amount) || !Number.isInteger(amount) || amount < 1 || amount > 100 || !/^[0-9]{1,3}$/.test(quantity.value)) {
            event.preventDefault();
            feedback.textContent = '{{ __('storefront.quantity_error') }}';
            return;
        }
        directVariant.value = variantId;
        directQuantity.value = quantity.value;
        buyNow.disabled = true;
        buyNow.textContent = '{{ __('storefront.preparing') }}';
    });

    add?.addEventListener('click', async () => {
        feedback.textContent = '';
        const variantId = variant?.value || null;
        if (variant?.tagName === 'SELECT' && !variantId) {
            feedback.textContent = '{{ __('storefront.select_variant_error') }}';
            return;
        }
        const amount = Number(quantity.value);
        if (!Number.isFinite(amount) || !Number.isInteger(amount) || amount < 1 || amount > 100 || !/^[0-9]{1,3}$/.test(quantity.value)) {
            feedback.textContent = '{{ __('storefront.quantity_error') }}';
            return;
        }

        add.disabled = true;
        add.textContent = '{{ __('storefront.adding') }}';
        try {
            const headers = {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content};
            const cartResponse = await fetch(@json(route('sales.cart.show')), {headers:{'Accept':'application/json'}});
            const cartPayload = await cartResponse.json();
            if (!cartResponse.ok) throw new Error(cartPayload.message || '{{ __('storefront.cart_error') }}');
            const response = await fetch(@json(route('sales.cart.items.store')), {
                method:'POST', headers,
                body:JSON.stringify({
                    product_id:@json((string) $product->getKey()),
                    product_variant_id:variantId,
                    quantity:quantity.value,
                    expected_version:cartPayload.data.version
                })
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || Object.values(payload.errors || {}).flat().join(' ') || '{{ __('storefront.add_error') }}');
            window.location.href = @json(route('sales.cart.page'));
        } catch (error) {
            feedback.textContent = error.message;
            add.disabled = false;
            add.textContent = '{{ __('storefront.add_cart') }}';
        }
    });
});
</script>
@endpush
