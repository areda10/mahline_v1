@extends('layouts.storefront')

@section('title', __('storefront.home_title'))
@section('meta_description', __('storefront.home_meta_description'))

@section('content')
@php
    $seoPrimaryUrl = rtrim((string) config('app.url'), '/');
    $structuredOrganization = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => $seoPrimaryUrl.'/#organization',
        'name' => 'MAHLINE',
        'url' => $seoPrimaryUrl.'/',
    ];
    $structuredWebsite = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => $seoPrimaryUrl.'/#website',
        'url' => $seoPrimaryUrl.'/',
        'name' => 'MAHLINE',
        'inLanguage' => app()->getLocale(),
        'publisher' => ['@id' => 'https://mahline.com/#organization'],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($structuredOrganization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode($structuredWebsite, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<section style="display:grid;grid-template-columns:minmax(0,1.1fr) minmax(260px,.9fr);gap:35px;align-items:center;padding:clamp(25px,6vw,72px) 0">
    <div>
        <span class="shop-eyebrow">{{ __('storefront.home_eyebrow') }}</span>
        <h1 class="shop-title" style="font-size:clamp(36px,5.8vw,62px);max-width:700px">{{ __('storefront.home_title') }}</h1>
        <p class="shop-muted" style="font-size:16px;max-width:600px;margin:18px 0 25px">{{ __('storefront.home_intro') }}</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a class="shop-button" href="{{ route('storefront.products.index') }}">{{ __('storefront.explore') }}</a>
            <a class="shop-button shop-button-secondary" href="{{ route('sales.cart.page') }}">{{ __('storefront.view_cart') }}</a>
        </div>
        <p class="shop-muted" style="font-size:11px;margin-top:18px">{{ __('storefront.guest_note') }}</p>
    </div>
    <div class="shop-card" style="padding:30px;background:linear-gradient(145deg,#173f35,#285b4c);color:#fff;min-height:270px;display:flex;flex-direction:column;justify-content:end">
        <div style="font-size:12px;letter-spacing:2px;color:#e4c58f;font-weight:800">{{ __('storefront.marketplace') }}</div>
        <div style="font-size:31px;line-height:1.15;font-weight:700;margin-top:13px">{{ __('storefront.market_title') }}</div>
        <p style="color:#d5e2db;font-size:13px;margin-bottom:0">{{ __('storefront.market_desc') }}</p>
    </div>
</section>
<section class="shop-card" style="padding:25px;margin-bottom:24px">
    <div class="home-steps" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px">
        <div><span class="shop-eyebrow">01 — {{ __('storefront.discover') }}</span><h2 style="font-size:17px;margin:7px 0">{{ __('storefront.browse') }}</h2><p class="shop-muted" style="font-size:12px;margin:0">{{ __('storefront.browse_desc') }}</p></div>
        <div><span class="shop-eyebrow">02 — {{ __('storefront.select') }}</span><h2 style="font-size:17px;margin:7px 0">{{ __('storefront.choose') }}</h2><p class="shop-muted" style="font-size:12px;margin:0">{{ __('storefront.choose_desc') }}</p></div>
        <div><span class="shop-eyebrow">03 — {{ __('storefront.prepare') }}</span><h2 style="font-size:17px;margin:7px 0">{{ __('storefront.compose') }}</h2><p class="shop-muted" style="font-size:12px;margin:0">{{ __('storefront.compose_desc') }}</p></div>
    </div>
</section>
<style>
@media(max-width:720px){.home-steps{grid-template-columns:1fr!important}}
</style>
@endsection
