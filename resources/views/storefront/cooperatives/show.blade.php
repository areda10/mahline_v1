@extends('layouts.storefront')

@php
    $cooperativeSeoDescription = data_get($cooperative->translations, app()->getLocale().'.introduction')
        ?: data_get($cooperative->translations, 'fr.introduction')
        ?: data_get($cooperative->translations, 'en.introduction')
        ?: data_get($cooperative->translations, app()->getLocale().'.description')
        ?: data_get($cooperative->translations, 'fr.description')
        ?: data_get($cooperative->translations, 'en.description')
        ?: ($cooperative->localized_name.' — '.__('storefront.store_desc'));
@endphp
@php
    $isCooperativeCategoryPage = request()->routeIs('storefront.cooperatives.categories.show');
    $storefrontSeoTitle = $isCooperativeCategoryPage
        ? $selectedCategory->localized_name.' — '.$cooperative->localized_name
        : $cooperative->localized_name;
    $categorySeoDescription = $selectedCategory?->localized_description
        ?: ($selectedCategory ? $selectedCategory->localized_name.' — '.$cooperative->localized_name : null);
    $storefrontSeoDescription = $isCooperativeCategoryPage
        ? ($categorySeoDescription ?: $cooperativeSeoDescription)
        : $cooperativeSeoDescription;
@endphp
@section('title', $storefrontSeoTitle)
@section('meta_description', \Illuminate\Support\Str::limit(trim(strip_tags((string) $storefrontSeoDescription)), 155))

@section('content')
@php
    $cooperativeUrl = rtrim((string) config('app.url'), '/') . route('storefront.cooperatives.show', ['locale' => app()->getLocale(), 'cooperative' => $cooperative], false);
    $cooperativeSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => $cooperativeUrl.'#organization',
        'name' => $cooperative->localized_name,
        'url' => $cooperativeUrl,
    ];
    if ($cooperative->logo) {
        $cooperativeSchema['logo'] = rtrim((string) config('app.url'), '/') . route('media.variant', ['media' => $cooperative->logo, 'variant' => 'medium'], false);
    }
    if ($coverImage) {
        $cooperativeSchema['image'] = rtrim((string) config('app.url'), '/') . route('media.variant', ['media' => $coverImage, 'variant' => 'large'], false);
    }
    if ($cooperative->phone) {
        $cooperativeSchema['telephone'] = $cooperative->phone;
    }
    if ($address = $cooperative->address) {
        $cooperativeSchema['address'] = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => collect([$address->number, $address->street, $address->floor])->filter()->implode(' '),
            'postalCode' => $address->postal_code,
            'addressLocality' => $address->city,
            'addressRegion' => $address->region,
            'addressCountry' => $address->country?->name,
        ]);
    }

    $shopUrl = rtrim((string) config('app.url'), '/') . route('storefront.products.index', ['locale' => app()->getLocale()], false);
    $cooperativeBreadcrumb = [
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
                'name' => $cooperative->localized_name,
                'item' => $cooperativeUrl,
            ],
        ],
    ];

    if ($isCooperativeCategoryPage) {
        $categoryBaseUrl = rtrim((string) config('app.url'), '/') . route('storefront.cooperatives.categories.show', [
            'locale' => app()->getLocale(),
            'cooperative' => $cooperative,
            'category' => $selectedCategory,
        ], false);
        $categoryUrl = (int) request()->query('page', 1) > 1
            ? $categoryBaseUrl.'?page='.(int) request()->query('page')
            : $categoryBaseUrl;
        $categorySchema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $storefrontSeoTitle,
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) $storefrontSeoDescription), 500),
            'url' => $categoryUrl,
            'isPartOf' => ['@id' => $cooperativeUrl.'#organization'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->total(),
                'itemListElement' => $products->getCollection()->values()->map(fn ($item, $index) => [
                    '@type' => 'ListItem',
                    'position' => (($products->currentPage() - 1) * $products->perPage()) + $index + 1,
                    'url' => rtrim((string) config('app.url'), '/') . route('storefront.products.show', [
                        'locale' => app()->getLocale(),
                        'product' => $item,
                    ], false),
                    'name' => $item->localized_name,
                ])->all(),
            ],
        ];
    } else {
        $cooperativeSchema['description'] = \Illuminate\Support\Str::limit(strip_tags((string) $cooperativeSeoDescription), 500);
        $cooperativeSchema['url'] = $cooperativeUrl;

        if ($section === 'products') {
            $cooperativePageUrl = (int) request()->query('page', 1) > 1
                ? $cooperativeUrl.'?page='.(int) request()->query('page')
                : $cooperativeUrl;
            $cooperativeCollectionSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                '@id' => $cooperativePageUrl.'#webpage',
                'name' => $cooperative->localized_name,
                'description' => \Illuminate\Support\Str::limit(strip_tags((string) $cooperativeSeoDescription), 500),
                'url' => $cooperativePageUrl,
                'about' => ['@id' => $cooperativeUrl.'#organization'],
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'numberOfItems' => $products->total(),
                    'itemListElement' => $products->getCollection()->values()->map(fn ($item, $index) => [
                        '@type' => 'ListItem',
                        'position' => (($products->currentPage() - 1) * $products->perPage()) + $index + 1,
                        'url' => rtrim((string) config('app.url'), '/') . route('storefront.products.show', [
                            'locale' => app()->getLocale(),
                            'product' => $item,
                        ], false),
                        'name' => $item->localized_name,
                    ])->all(),
                ],
            ];
        }
    }
@endphp
<script type="application/ld+json">@json($cooperativeSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
@if ($isCooperativeCategoryPage)
    <script type="application/ld+json">@json($categorySchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
@endif
@if (! $isCooperativeCategoryPage && isset($cooperativeCollectionSchema))
    <script type="application/ld+json">@json($cooperativeCollectionSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
@endif
@if ($isCooperativeCategoryPage)
    @php
        $cooperativeBreadcrumb['itemListElement'][] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $selectedCategory->localized_name,
            'item' => $categoryBaseUrl,
        ];
    @endphp
@endif
<script type="application/ld+json">@json($cooperativeBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<header class="shop-coop-hero">
    @if ($coverImage)
        <img src="{{ route('media.variant', ['media' => $coverImage, 'variant' => 'large']) }}" alt="{{ $cooperative->localized_name }}" class="shop-coop-cover">
    @else
        <div class="shop-coop-cover shop-coop-cover-empty" aria-hidden="true"></div>
    @endif
    <div class="shop-coop-identity">
        @if ($cooperative->logo)
            <img class="shop-coop-logo" src="{{ route('media.variant', ['media' => $cooperative->logo, 'variant' => 'medium']) }}" alt="">
        @endif
        <div>
            <span class="shop-eyebrow">{{ __('storefront.cooperative_showcase') }}</span>
            <h1 class="shop-title">{{ $isCooperativeCategoryPage ? $selectedCategory->localized_name : $cooperative->localized_name }}</h1>
        </div>
    </div>
</header>

<nav class="shop-coop-tabs" aria-label="{{ __('storefront.cooperative_sections') }}">
    <a href="{{ route('storefront.cooperatives.show', ['cooperative' => $cooperative, 'section' => 'products']) }}" @class(['is-active' => $section === 'products'])>{{ __('storefront.coop_products') }}</a>
    <a href="{{ route('storefront.cooperatives.show', ['cooperative' => $cooperative, 'section' => 'categories']) }}" @class(['is-active' => $section === 'categories'])>{{ __('storefront.coop_categories') }}</a>
    <a href="{{ route('storefront.cooperatives.show', ['cooperative' => $cooperative, 'section' => 'about']) }}" @class(['is-active' => $section === 'about'])>{{ __('storefront.coop_about') }}</a>
</nav>

@if ($section === 'about')
    @php
        $intro = data_get($cooperative->translations, app()->getLocale().'.introduction')
            ?: data_get($cooperative->translations, 'fr.introduction')
            ?: data_get($cooperative->translations, 'en.introduction')
            ?: data_get($cooperative->translations, app()->getLocale().'.description')
            ?: data_get($cooperative->translations, 'fr.description')
            ?: data_get($cooperative->translations, 'en.description');
        $address = $cooperative->address;
        $addressText = $address ? collect([$address->number, $address->street, $address->floor, $address->postal_code, $address->city, $address->region, $address->country?->name])->filter()->implode(', ') : null;
        $mapQuery = $address && $address->latitude && $address->longitude
            ? $address->latitude.','.$address->longitude
            : $addressText;
    @endphp
    <section class="shop-card shop-coop-about">
        <h2>{{ __('storefront.coop_about_heading') }}</h2>
        @if ($intro)
            <p class="shop-coop-intro">{{ $intro }}</p>
        @endif
        <div class="shop-coop-contact">
            @if ($cooperative->phone)
                <p><strong>{{ __('storefront.contact_phone') }} :</strong> <a href="tel:{{ preg_replace('/[^+0-9]/', '', $cooperative->phone) }}">{{ $cooperative->phone }}</a></p>
            @endif
            @if ($addressText)
                <p><strong>{{ __('storefront.coop_address_label') }} :</strong> {{ $addressText }}</p>
                @if ($mapQuery)
                    <a class="shop-button shop-button-secondary" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($mapQuery) }}">{{ __('storefront.open_google_maps') }}</a>
                @endif
            @endif
        </div>
    </section>
@elseif ($section === 'categories')
    <section>
        <h2 class="shop-section-title">{{ __('storefront.coop_categories') }}</h2>
        @if ($categories->isEmpty())
            <p class="shop-card shop-empty">{{ __('storefront.coop_no_categories') }}</p>
        @else
            <div class="shop-coop-category-grid">
                @foreach ($categories as $category)
                    <a class="shop-card shop-coop-category" href="{{ route('storefront.cooperatives.categories.show', ['cooperative' => $cooperative, 'category' => $category]) }}">
                        <strong>{{ $category->localized_name }}</strong>
                        <span>{{ __('storefront.coop_view_category') }}</span>
                    </a>
                @endforeach
            </div>
        @endif
        @if ($selectedCategory)
            <div class="shop-coop-category-heading">
                <h2 class="shop-section-title">{{ $selectedCategory->localized_name }}</h2>
                <a href="{{ route('storefront.cooperatives.show', ['cooperative' => $cooperative, 'section' => 'categories']) }}">{{ __('storefront.coop_all_categories') }}</a>
            </div>
        @endif
    </section>
@endif

@if ($section === 'products' || ($section === 'categories' && $selectedCategory))
    <section class="shop-coop-products">
        <div class="shop-coop-category-heading">
            <h2 class="shop-section-title">{{ $selectedCategory?->localized_name ?? __('storefront.coop_products') }}</h2>
            <span class="shop-muted">{{ $products->total() }} {{ __('storefront.results') }}</span>
        </div>
        @if ($products->isEmpty())
            <p class="shop-card shop-empty">{{ __('storefront.coop_no_products') }}</p>
        @else
            <div class="shop-grid">
                @foreach ($products as $product)
                    @php
                        $prices = $product->activeVariants->map(fn ($variant) => $variant->price ?? $product->price)->filter();
                        $displayPrice = $prices->isNotEmpty() ? $prices->min() : $product->price;
                    @endphp
                    <article class="shop-card">
                        <a href="{{ route('storefront.products.show', $product) }}" style="text-decoration:none">
                            @if ($product->primaryImage)
                                <img class="shop-product-image" loading="lazy" src="{{ route('media.variant', ['media' => $product->primaryImage, 'variant' => 'medium']) }}" alt="{{ $product->localized_name }}">
                            @else
                                <div class="shop-placeholder">{{ __('storefront.image_soon') }}</div>
                            @endif
                        </a>
                        <div class="shop-product-body">
                            <h3 style="font-size:15px;margin:0 0 8px"><a href="{{ route('storefront.products.show', $product) }}">{{ $product->localized_name }}</a></h3>
                            <div class="shop-price">@if ($product->activeVariants->isNotEmpty()){{ __('storefront.from') }} @endif{{ mahline_money($displayPrice, 'DH') }}</div>
                            <a class="shop-button shop-button-secondary" style="width:100%;margin-top:12px" href="{{ route('storefront.products.show', $product) }}">{{ __('storefront.view_product') }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div style="margin-top:24px">{{ $products->links() }}</div>
        @endif
    </section>
@endif
@endsection

@push('styles')
<style>
.shop-coop-hero{margin:-32px -24px 24px;position:relative;background:#e9eee9}
.shop-coop-cover{display:block;width:100%;height:clamp(190px,32vw,360px);object-fit:cover}
.shop-coop-cover-empty{background:linear-gradient(120deg,#173f35,#668675)}
.shop-coop-identity{max-width:1240px;margin:-48px auto 0;padding:0 24px 20px;position:relative;display:flex;align-items:end;gap:16px}
.shop-coop-logo{width:92px;height:92px;border:4px solid white;border-radius:16px;object-fit:cover;background:white}
.shop-coop-tabs{display:flex;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--shop-line);margin-bottom:25px}
.shop-coop-tabs a{padding:12px 17px;color:var(--shop-ink);text-decoration:none;border-bottom:3px solid transparent;font-weight:700;font-size:13px}
.shop-coop-tabs a.is-active{color:var(--shop-green);border-color:var(--shop-gold)}
.shop-section-title{font-size:22px;margin:0 0 16px}
.shop-coop-about{padding:clamp(20px,4vw,34px);max-width:850px}
.shop-coop-about h2{font-size:22px;margin:0 0 12px}
.shop-coop-intro{white-space:pre-line;line-height:1.8}
.shop-coop-contact{border-top:1px solid var(--shop-line);margin-top:20px;padding-top:14px}
.shop-coop-category-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.shop-coop-category{padding:20px;text-decoration:none;color:var(--shop-ink);display:flex;flex-direction:column;gap:8px}
.shop-coop-category span{font-size:12px;color:var(--shop-muted)}
.shop-coop-category-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:20px 0}
.shop-coop-products{margin-top:28px}
.shop-empty{padding:30px;text-align:center}
@media(max-width:600px){.shop-coop-hero{margin:-24px -15px 20px}.shop-coop-identity{padding:0 15px 15px;gap:10px}.shop-coop-logo{width:68px;height:68px}.shop-coop-category-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.shop-coop-tabs a{padding:10px 11px;font-size:12px}}
@media(max-width:420px){.shop-coop-hero{margin:-20px -10px 18px}.shop-coop-identity{padding-inline:10px}.shop-coop-category-grid{grid-template-columns:1fr}}
</style>
@endpush
