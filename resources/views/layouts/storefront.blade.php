<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($seoTitle = trim($__env->yieldContent('title', __('storefront.shop'))))
    @php($seoDescription = trim($__env->yieldContent('meta_description', __('storefront.store_desc'))))
    @php($seoImageUrl = null)
    <?php if (request()->routeIs('storefront.products.show')) { ?>
        {{-- Product detail view computes one image URL shared with its Product JSON-LD. --}}
        @php($seoImageUrl = $productSeoImageUrl ?? null)
    <?php } elseif (request()->routeIs('storefront.cooperatives.show', 'storefront.cooperatives.categories.show') && isset($cooperative)) { ?>
        @php($seoImage = (isset($coverImage) ? $coverImage : null) ?? $cooperative->logo)
        <?php if ($seoImage) { ?>
            @php($seoImageUrl = rtrim((string) config('app.url'), '/') . route('media.variant', ['media' => $seoImage, 'variant' => 'large'], false))
        <?php } ?>
    <?php } ?>
    @php($storefrontRouteParameters = array_diff_key(request()->route()->parameters(), ['view' => true, 'data' => true, 'status' => true, 'headers' => true]))
    @php($seoRoute = request()->route()->getName())
    @php($seoRouteParameters = $storefrontRouteParameters)
    <?php if (request()->routeIs('storefront.cooperatives.show') && in_array(request()->query('section'), ['categories', 'about'], true)) { ?>
        @php($seoRouteParameters['section'] = request()->query('section'))
    <?php } ?>
    @php($seoCurrentLocale = request()->route('locale', app()->getLocale()))
    @php($seoCanonicalLocale = $seoCurrentLocale)
    <?php if ($seoCurrentLocale !== 'fr' && request()->routeIs('storefront.products.show') && (! is_string(data_get($product->translations, $seoCurrentLocale.'.name')) || trim(data_get($product->translations, $seoCurrentLocale.'.name')) === '')) { ?>
        @php($seoCanonicalLocale = 'fr')
    <?php } elseif ($seoCurrentLocale !== 'fr' && request()->routeIs('storefront.products.show') && is_string($product->description) && trim($product->description) !== '' && (! is_string(data_get($product->translations, $seoCurrentLocale.'.description')) || trim(data_get($product->translations, $seoCurrentLocale.'.description')) === '')) { ?>
        @php($seoCanonicalLocale = 'fr')
    <?php } elseif ($seoCurrentLocale !== 'fr' && request()->routeIs('storefront.cooperatives.show', 'storefront.cooperatives.categories.show') && (! is_string(data_get($cooperative->translations, $seoCurrentLocale.'.name')) || trim(data_get($cooperative->translations, $seoCurrentLocale.'.name')) === '')) { ?>
        @php($seoCanonicalLocale = 'fr')
    <?php } elseif ($seoCurrentLocale !== 'fr' && request()->routeIs('storefront.cooperatives.show') && request()->query('section') === 'about' && ! ((is_string(data_get($cooperative->translations, $seoCurrentLocale.'.introduction')) && trim(data_get($cooperative->translations, $seoCurrentLocale.'.introduction')) !== '') || (is_string(data_get($cooperative->translations, $seoCurrentLocale.'.description')) && trim(data_get($cooperative->translations, $seoCurrentLocale.'.description')) !== ''))) { ?>
        @php($seoCanonicalLocale = 'fr')
    <?php } elseif ($seoCurrentLocale !== 'fr' && request()->routeIs('storefront.cooperatives.categories.show') && (! is_string(data_get($selectedCategory->translations, $seoCurrentLocale.'.name')) || trim(data_get($selectedCategory->translations, $seoCurrentLocale.'.name')) === '')) { ?>
        @php($seoCanonicalLocale = 'fr')
    <?php } ?>
    @php($seoIsFilteredShop = request()->routeIs('storefront.products.index') && array_intersect(array_keys(request()->query()), ['q', 'category_id', 'cooperative_id', 'min_price', 'max_price', 'sort']) !== [])
    @php($seoPreservePageParameter = ((request()->routeIs('storefront.products.index') && ! $seoIsFilteredShop || request()->routeIs('storefront.cooperatives.show', 'storefront.cooperatives.categories.show')) && (int) request()->query('page', 1) > 1))
    <?php if ($seoPreservePageParameter) { ?>
        @php($seoRouteParameters['page'] = (int) request()->query('page'))
    <?php } ?>
    @php($seoCanonicalUrl = rtrim((string) config('app.url'), '/') . route($seoRoute, array_merge($seoRouteParameters, ['locale' => $seoCanonicalLocale]), false))
    <?php if (request()->routeIs('sales.cart.page', 'sales.cart.checkout.*')) { ?>
        <meta name="robots" content="noindex,nofollow">
    <?php } elseif ($seoCanonicalLocale !== $seoCurrentLocale) { ?>
        <meta name="robots" content="noindex,follow">
    <?php } elseif (request()->routeIs('storefront.products.index') && array_intersect(array_keys(request()->query()), ['q', 'category_id', 'cooperative_id', 'min_price', 'max_price', 'sort']) !== []) { ?>
        <meta name="robots" content="noindex,follow">
    <?php } ?>
    <title>{{ $seoTitle }} — MAHLINE</title>
    <meta name="description" content="{{ $seoDescription }}">
    <?php if (! request()->routeIs('sales.cart.page', 'sales.cart.checkout.*')) { ?>
        <meta property="og:type" content="{{ request()->routeIs('storefront.products.show') ? 'product' : 'website' }}">
        <meta property="og:site_name" content="MAHLINE">
        <meta property="og:title" content="{{ $seoTitle }} — MAHLINE">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:url" content="{{ $seoCanonicalUrl }}">
        <meta property="og:locale" content="{{ ['fr' => 'fr_MA', 'ar' => 'ar_MA', 'en' => 'en_MA'][$seoCanonicalLocale] ?? 'fr_MA' }}">
        <?php if ($seoImageUrl) { ?>
            <meta property="og:image" content="{{ $seoImageUrl }}">
            <meta name="twitter:image" content="{{ $seoImageUrl }}">
        <?php } ?>
        <meta name="twitter:card" content="{{ $seoImageUrl ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $seoTitle }} — MAHLINE">
        <meta name="twitter:description" content="{{ $seoDescription }}">
    <?php } ?>
    <?php if (! request()->routeIs('sales.cart.page', 'sales.cart.checkout.*')) { ?>
        @php($seoPrimaryDomain = rtrim((string) config('app.url'), '/'))
        {{-- Canonical and Open Graph URLs share one primary-domain URL. --}}
        <link rel="canonical" href="{{ $seoCanonicalUrl }}">
        @php($seoAvailableLocales = ['fr', 'ar', 'en'])
        {{-- Product/cooperative content may fall back to its source language; hreflang must only claim a real translation. --}}
        <?php if (request()->routeIs('storefront.products.show')) { ?>
            <?php
                // Read the persisted translation map explicitly. Only a non-empty
                // localized name (and description when the source has one) is a real
                // alternate URL; missing locales must never inherit source content.
                $seoProductTranslations = $product->getAttribute('translations');
                $seoProductTranslations = is_array($seoProductTranslations) ? $seoProductTranslations : [];
                $seoHasSourceDescription = is_string($product->description) && trim($product->description) !== '';
                $seoAvailableLocales = array_values(array_filter(
                    $seoAvailableLocales,
                    static function (string $locale) use ($seoProductTranslations, $seoHasSourceDescription): bool {
                        if ($locale === 'fr') {
                            return true;
                        }

                        $localizedName = data_get($seoProductTranslations, $locale.'.name');
                        if (! is_string($localizedName) || trim($localizedName) === '') {
                            return false;
                        }

                        if (! $seoHasSourceDescription) {
                            return true;
                        }

                        $localizedDescription = data_get($seoProductTranslations, $locale.'.description');

                        return is_string($localizedDescription) && trim($localizedDescription) !== '';
                    },
                ));
            ?>
        <?php } elseif (request()->routeIs('storefront.cooperatives.show', 'storefront.cooperatives.categories.show')) { ?>
            @php($seoAvailableLocales = array_values(array_filter($seoAvailableLocales, fn ($locale) => $locale === 'fr' || (is_string(data_get($cooperative->translations, $locale.'.name')) && trim(data_get($cooperative->translations, $locale.'.name')) !== ''))))
            <?php if (request()->routeIs('storefront.cooperatives.show') && request()->query('section') === 'about') { ?>
                {{-- The about tab is a translation only when its own editorial text exists. --}}
                @php($seoAvailableLocales = array_values(array_filter($seoAvailableLocales, fn ($locale) => $locale === 'fr' || ((is_string(data_get($cooperative->translations, $locale.'.introduction')) && trim(data_get($cooperative->translations, $locale.'.introduction')) !== '') || (is_string(data_get($cooperative->translations, $locale.'.description')) && trim(data_get($cooperative->translations, $locale.'.description')) !== '')))))
            <?php } ?>
            <?php if (request()->routeIs('storefront.cooperatives.categories.show')) { ?>
                {{-- A category URL is a valid translation only when both the cooperative and category are translated. --}}
                @php($seoAvailableLocales = array_values(array_filter($seoAvailableLocales, fn ($locale) => $locale === 'fr' || (in_array($locale, $seoAvailableLocales, true) && is_string(data_get($selectedCategory->translations, $locale.'.name')) && trim(data_get($selectedCategory->translations, $locale.'.name')) !== ''))))
            <?php } ?>
        <?php } ?>
        <?php foreach (['fr' => 'fr-MA', 'ar' => 'ar-MA', 'en' => 'en-MA'] as $seoLocale => $hreflang) { ?>
            <?php if (in_array($seoLocale, $seoAvailableLocales, true)) { ?>
                <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $seoPrimaryDomain . route($seoRoute, array_merge($seoRouteParameters, ['locale' => $seoLocale]), false) }}">
            <?php } ?>
        <?php } ?>
        <?php if (in_array('fr', $seoAvailableLocales, true)) { ?>
            <link rel="alternate" hreflang="x-default" href="{{ $seoPrimaryDomain . route($seoRoute, array_merge($seoRouteParameters, ['locale' => 'fr']), false) }}">
        <?php } ?>
    <?php } ?>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root{--shop-green:#173f35;--shop-green-dark:#102f28;--shop-gold:#c9a66b;--shop-bg:#f7f8f5;--shop-ink:#202923;--shop-muted:#718078;--shop-line:#e4e9e4}
        body.shop-page{margin:0;background:var(--shop-bg);color:var(--shop-ink);font-family:Inter,"Segoe UI",Arial,sans-serif;line-height:1.55;direction:inherit;text-align:start}
        .shop-topbar{background:var(--shop-green);color:#fff}
        .shop-nav{max-width:1240px;margin:auto;padding:15px 24px;display:flex;align-items:center;justify-content:space-between;gap:22px}
        .shop-brand{font-size:23px;font-weight:800;letter-spacing:2px;color:#fff;text-decoration:none}
        .shop-brand span{color:var(--shop-gold)}
        .shop-links{display:flex;align-items:center;gap:22px;flex-wrap:wrap}
        .shop-links a{color:#fff;text-decoration:none;font-size:13px}
        .shop-links a:hover{text-decoration:underline;text-underline-offset:5px}
        .shop-cart-link{padding:8px 13px;border:1px solid #ffffff55;border-radius:999px}
        .shop-main{max-width:1240px;margin:0 auto;padding:32px 24px 64px}
        .shop-footer{padding:28px 24px;background:#102f28;color:#dbe5df;text-align:center;font-size:12px}
        .shop-eyebrow{color:#9a7a45;font-size:10px;font-weight:800;letter-spacing:2px;text-transform:uppercase}
        .shop-title{margin:7px 0 12px;font-size:clamp(27px,4vw,42px);line-height:1.15;letter-spacing:-1px}
        .shop-muted{color:var(--shop-muted)}
        .shop-card{background:#fff;border:1px solid var(--shop-line);border-radius:14px;overflow:hidden}
        .shop-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 17px;border:1px solid var(--shop-green);border-radius:8px;background:var(--shop-green);color:#fff;text-decoration:none;font-weight:700;font-size:13px;cursor:pointer}
        .shop-button:hover{background:var(--shop-green-dark)}
        .shop-button-secondary{background:#fff;color:var(--shop-green)}
        .shop-button-secondary:hover{background:#f1f5f1}
        .shop-input{width:100%;min-height:43px;padding:9px 12px;border:1px solid #dce4de;border-radius:8px;background:#fff;color:var(--shop-ink)}
        .shop-label{display:block;margin-bottom:6px;font-size:12px;font-weight:700;color:#405047}
        .shop-alert{padding:12px 15px;margin-bottom:18px;border-radius:9px;background:#edf8f1;color:#216447}
        .shop-error{background:#fff0f0;color:#982d35}
        .shop-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
        .shop-product-image{width:100%;aspect-ratio:4/3;object-fit:cover;background:#eef2ed;display:block}
        .shop-placeholder{display:grid;place-items:center;aspect-ratio:4/3;background:#edf2ed;color:#819087;font-size:12px}
        .shop-product-body{padding:15px}
        .shop-price{font-size:18px;font-weight:800;color:var(--shop-green)}
        .shop-pill{display:inline-flex;padding:4px 9px;border-radius:999px;background:#edf3ee;color:#426052;font-size:10px;font-weight:700}
        @media(max-width:900px){.shop-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:760px){.shop-product-detail{grid-template-columns:1fr!important}}
        @media(max-width:600px){.shop-nav{padding:13px 16px;align-items:flex-start;flex-direction:column;gap:12px}.shop-links{gap:13px}.shop-main{padding:24px 15px 45px}.shop-grid{grid-template-columns:1fr 1fr;gap:10px}.shop-product-body{padding:11px}.shop-product-image,.shop-placeholder{aspect-ratio:1/1}}
        @media(max-width:380px){.shop-grid{grid-template-columns:1fr}}
        html[dir="rtl"] .shop-page{direction:rtl;text-align:start}
        html[dir="rtl"] .shop-label{text-align:start}
        html[dir="rtl"] .shop-input{text-align:start}
        html[dir="rtl"] .shop-nav{direction:rtl}
        html[dir="rtl"] .shop-links{direction:rtl}
    </style>
    <style>

        html { overflow-x: hidden; }
        body.shop-page { min-width: 320px; }
        .shop-nav, .shop-main { width: min(100%, 1240px); }
        .shop-links { min-width: 0; }
        .shop-card, .shop-product-body { min-width: 0; overflow-wrap: anywhere; }
        .shop-grid > * { min-width: 0; }
        .shop-input { min-width: 0; font-size: 16px; }
        .shop-button { min-height: 42px; }
        img, video { max-width: 100%; }
        @media (max-width: 760px) {
            .shop-nav { width: 100%; padding: 13px 16px; align-items: flex-start; flex-direction: column; gap: 12px; }
            .shop-links { width: 100%; gap: 8px 14px; }
            .shop-links a { min-height: 38px; display: inline-flex; align-items: center; }
            .shop-main { width: 100%; padding: 24px 15px 45px; }
            .shop-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .shop-product-body { padding: 12px; }
            .shop-product-detail { grid-template-columns: minmax(0, 1fr) !important; }
        }
        @media (max-width: 420px) {
            .shop-nav { padding-inline: 12px; }
            .shop-links { gap: 6px 10px; }
            .shop-links a { font-size: 12px; }
            .shop-main { padding: 20px 10px 36px; }
            .shop-grid { gap: 9px; }
            .shop-product-body { padding: 9px; }
            .shop-title { font-size: clamp(25px, 8vw, 32px); }
            .shop-button { padding: 10px 11px; font-size: 12px; }
        }
        @media (max-width: 340px) {
            .shop-grid { grid-template-columns: minmax(0, 1fr); }
        }

    </style>

    <style>
        /* Responsive form controls for layouts without the global Vite stylesheet. */
        form, fieldset, .field, .form-field, .form-grid, .form-row { min-width: 0; max-width: 100%; }
        input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
        select, textarea { box-sizing: border-box; width: 100%; max-width: 100%; min-width: 0; }
        input:not([type="checkbox"]):not([type="radio"]), select, textarea { min-height: 42px; }
        textarea { min-height: 110px; resize: vertical; }
        input[type="checkbox"], input[type="radio"] { width: 18px; height: 18px; flex: 0 0 auto; accent-color: #176b57; }
        input[type="file"] { display: block; max-width: 100%; min-height: auto; padding: 8px; }
        .form-grid, .form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        @media (max-width: 640px) {
            .form-grid, .form-row { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
            select, textarea { min-height: 46px; font-size: 16px; }
            input[type="checkbox"], input[type="radio"] { width: 20px; height: 20px; }
            .form-actions, .form-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
            .form-actions button, .form-buttons button { min-height: 44px; }
        }
        @media (max-width: 380px) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
            select, textarea { padding-inline: 10px; }
        }
    </style>

    <style>
        /* Boutique filters: desktop grid, tablet two columns, phone one column. */
        .shop-filter-grid {
            display: grid;
            grid-template-columns: minmax(220px, 2fr) repeat(4, minmax(125px, 1fr));
            gap: 12px;
            align-items: end;
        }
        .shop-filter-grid > div { min-width: 0; }
        .shop-filter-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 13px;
        }
        .shop-sort-control {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
        }
        .shop-sort-control .shop-input { width: auto; min-width: 170px; }
        .shop-filter-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        @media (max-width: 900px) {
            .shop-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .shop-filter-grid > div:first-child { grid-column: 1 / -1; }
        }
        @media (max-width: 600px) {
            .shop-filters { padding: 13px !important; }
            .shop-filter-grid { grid-template-columns: minmax(0, 1fr); gap: 11px; }
            .shop-filter-grid > div:first-child { grid-column: auto; }
            .shop-filter-footer { align-items: stretch; flex-direction: column; }
            .shop-sort-control { align-items: stretch; flex-direction: column; gap: 5px; }
            .shop-sort-control .shop-input { width: 100% !important; min-width: 0; }
            .shop-filter-actions { display: grid; grid-template-columns: 1fr 1fr; }
            .shop-filter-actions .shop-button { width: 100%; padding-inline: 8px; }
        }
        @media (max-width: 360px) {
            .shop-filter-actions { grid-template-columns: 1fr; }
        }
    </style>

    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body class="shop-page">
<header class="shop-topbar">
    <nav class="shop-nav" aria-label="{{ __('storefront.nav') }}">
        <a class="shop-brand mahline-brand-link" href="{{ route('storefront.products.index') }}" aria-label="MAHLINE — accueil boutique"><x-branding.logo height="42" /></a>
        <div class="shop-links">
            @php($currentRoute = request()->route()->getName())
            @php($languageQuery = request()->routeIs('storefront.products.index')
                ? request()->only(['q', 'category_id', 'cooperative_id', 'min_price', 'max_price', 'sort', 'page'])
                : (request()->routeIs('storefront.cooperatives.show') && in_array(request()->query('section'), ['categories', 'about'], true)
                    ? request()->only(['section', 'page'])
                    : []))
            @php($languageOptions = [])
            @php($languageRouteParameters = $storefrontRouteParameters)
            @foreach (['fr', 'ar', 'en'] as $language)
                @php($languageOptions[$language] = route($currentRoute, array_merge($languageRouteParameters, $languageQuery, ['locale' => $language])))
            @endforeach
            @include('layouts.partials.language-select', ['id' => 'storefront-language', 'labelKey' => 'navigation.language', 'options' => $languageOptions, 'dark' => true])
            <a href="{{ route('storefront.products.index') }}">{{ __('storefront.shop') }}</a>
            <a href="{{ route('storefront.solution') }}">{{ __('storefront.solution_nav') }}</a>
            <a href="{{ route('storefront.features') }}">{{ __('storefront.features_nav') }}</a>
            <a href="{{ route('storefront.pricing') }}">{{ __('storefront.pricing_nav') }}</a>
            <a href="{{ route('storefront.contact.show') }}">{{ __('storefront.contact_nav') }}</a>
            <a href="{{ route('storefront.products.index') }}#categories">{{ __('storefront.categories') }}</a>
            <a href="{{ route('storefront.products.index') }}#cooperatives">{{ __('storefront.cooperatives') }}</a>
            <a class="shop-cart-link" href="{{ route('sales.cart.page') }}">{{ __('storefront.cart') }} <span data-cart-count>0</span></a>
            @auth
                @if (auth()->user()->hasRole('customer'))
                    <a href="{{ url('/customer/dashboard') }}">{{ __('storefront.account') }}</a>
                    <a href="{{ url('/customer/orders') }}">{{ __('storefront.orders') }}</a>
                    <a href="{{ url('/customer/profile') }}">{{ __('storefront.profile') }}</a>
                @else
                    <a href="{{ url('/') }}">{{ __('storefront.space') }}</a>
                @endif
            @else
                <a href="{{ route('customer.login') }}">{{ __('storefront.login') }}</a>
            @endauth
        </div>
    </nav>
</header>
<main class="shop-main">
    @include('layouts.partials.breadcrumb')
    @if (session('success'))
        <div class="shop-alert" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="shop-alert shop-error" role="alert">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
<footer class="shop-footer">
    <p>{{ __('storefront.footer') }}</p>
    <p style="display:flex;justify-content:center;gap:16px;flex-wrap:wrap">
        <a href="{{ route('storefront.about') }}" style="color:inherit">{{ __('storefront.about_nav') }}</a>
        <a href="{{ route('storefront.partners') }}" style="color:inherit">{{ __('storefront.partners_nav') }}</a>
        <a href="{{ route('storefront.faq') }}" style="color:inherit">{{ __('storefront.faq_nav') }}</a>
        <a href="{{ route('storefront.contact.show') }}" style="color:inherit">{{ __('storefront.contact_nav') }}</a>
    </p>
</footer>
@stack('scripts')
<script>
window.mahlineFormatMoney = value => {
    const locale = document.documentElement.lang === 'ar' ? 'ar-MA' : (document.documentElement.lang === 'en' ? 'en-MA' : 'fr-MA');
    return new Intl.NumberFormat(locale, {minimumFractionDigits:2, maximumFractionDigits:2}).format(Number(value || 0)) + ' DH';
};
document.addEventListener('DOMContentLoaded', async () => {
    const count = document.querySelector('[data-cart-count]');
    if (!count) return;
    try {
        const response = await fetch(@json(route('sales.cart.show')), {headers:{'Accept':'application/json'}});
        if (!response.ok) return;
        const payload = await response.json();
        count.textContent = (payload.data?.items || []).reduce((sum, item) => sum + Number(item.quantity || 0), 0).toLocaleString(document.documentElement.lang === 'ar' ? 'ar-MA' : (document.documentElement.lang === 'en' ? 'en-MA' : 'fr-MA'));
    } catch (_) {}
});
</script>
</body>
</html>
