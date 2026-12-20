@extends('layouts.storefront')

@section('title', __('storefront.pricing_title'))
@section('meta_description', __('storefront.pricing_meta_description'))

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
@endphp
<script type="application/ld+json">{!! json_encode($structuredOrganization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<section style="padding:clamp(24px,5vw,54px) 0 28px;text-align:center">
    <span class="shop-eyebrow">MAHLINE — {{ __('storefront.pricing_nav') }}</span>
    <h1 class="shop-title">{{ __('storefront.pricing_title') }}</h1>
    <p class="shop-muted" style="max-width:760px;margin:0 auto">{{ __('storefront.pricing_intro') }}</p>
</section>

<section class="pricing-grid" aria-label="{{ __('storefront.pricing_title') }}">
    @foreach ([
        ['name' => 'START', 'description' => __('storefront.pricing_start'), 'ht' => __('storefront.pricing_start_ht'), 'ttc' => __('storefront.pricing_start_ttc')],
        ['name' => 'PRO', 'description' => __('storefront.pricing_pro'), 'ht' => __('storefront.pricing_pro_ht'), 'ttc' => __('storefront.pricing_pro_ttc')],
        ['name' => 'BUSINESS', 'description' => __('storefront.pricing_business'), 'ht' => __('storefront.pricing_business_ht'), 'ttc' => __('storefront.pricing_business_ttc')],
    ] as $plan)
        <article class="shop-card pricing-card">
            <h2>{{ $plan['name'] }}</h2>
            <p class="shop-muted pricing-description">{{ $plan['description'] }}</p>
            <div class="pricing-amount">{{ $plan['ht'] }} <span>{{ __('storefront.pricing_excl_tax') }}</span></div>
            <p class="shop-muted pricing-period">{{ __('storefront.pricing_monthly') }}</p>
            <div class="pricing-tax">{{ $plan['ttc'] }} <span>{{ __('storefront.pricing_incl_tax') }}</span></div>
            <a class="shop-button" href="{{ route('storefront.contact.show') }}">{{ __('storefront.pricing_contact') }}</a>
        </article>
    @endforeach
</section>

<p class="shop-muted pricing-note">{{ __('storefront.pricing_vat_note') }}</p>
<p class="shop-muted pricing-note">{{ __('storefront.pricing_disclaimer') }}</p>

<style>
.pricing-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;align-items:stretch}
.pricing-card{padding:25px;display:flex;flex-direction:column;align-items:flex-start;gap:12px}
.pricing-card h2{font-size:22px;letter-spacing:1px;margin:0;color:var(--shop-green)}
.pricing-description{min-height:48px;font-size:13px;margin:0}
.pricing-amount{font-size:clamp(23px,3vw,31px);font-weight:800;color:var(--shop-green);line-height:1.2}
.pricing-amount span,.pricing-tax span{font-size:12px;font-weight:700;color:var(--shop-muted)}
.pricing-period{font-size:12px;margin:-7px 0 4px}
.pricing-tax{font-size:16px;font-weight:700;margin-bottom:8px}
.pricing-card .shop-button{margin-top:auto}
.pricing-note{font-size:12px;max-width:950px;margin:16px auto 0;text-align:center}
@media(max-width:800px){.pricing-grid{grid-template-columns:1fr}.pricing-description{min-height:0}.pricing-card{padding:22px}}
</style>
@endsection
