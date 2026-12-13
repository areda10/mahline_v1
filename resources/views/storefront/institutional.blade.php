@extends('layouts.storefront')

@section('title', __('storefront.'.$page.'_title'))
@section('meta_description', __('storefront.'.$page.'_meta_description'))

@section('content')
<section class="institutional-hero">
    <span class="shop-eyebrow">MAHLINE</span>
    <h1 class="shop-title">{{ __('storefront.'.$page.'_title') }}</h1>
    <p class="shop-muted institutional-intro">{{ __('storefront.'.$page.'_intro') }}</p>
</section>

@if ($page === 'faq')
    <section class="institutional-faq" aria-label="{{ __('storefront.faq_title') }}">
        @foreach (__('storefront.faq_items') as $item)
            <details class="shop-card institutional-faq-item">
                <summary>{{ $item['q'] }}</summary>
                <p class="shop-muted">{{ $item['a'] }}</p>
            </details>
        @endforeach
    </section>
@elseif ($page === 'features')
    <section class="institutional-feature-grid">
        @foreach (__('storefront.features_sections') as $section)
            <article class="shop-card institutional-card">
                <h2>{{ $section['title'] }}</h2>
                <p class="shop-muted">{{ $section['body'] }}</p>
            </article>
        @endforeach
    </section>
@else
    <section class="institutional-sections">
        @foreach (__('storefront.'.$page.'_sections') as $section)
            <article class="shop-card institutional-card">
                <h2>{{ $section['title'] }}</h2>
                <p class="shop-muted">{{ $section['body'] }}</p>
                @if (!empty($section['points']))
                    <ul>
                        @foreach ($section['points'] as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                @endif
            </article>
        @endforeach
    </section>
@endif

<div class="institutional-cta">
    <a class="shop-button" href="{{ route('storefront.contact.show') }}">
        {{ $page === 'partners' ? __('storefront.institutional_contact_cta') : __('storefront.contact_nav') }}
    </a>
    @if ($page !== 'faq')
        <a class="shop-button shop-button-secondary" href="{{ route('storefront.pricing') }}">{{ __('storefront.pricing_nav') }}</a>
    @endif
</div>

<style>
.institutional-hero{padding:clamp(24px,5vw,52px) 0 24px;text-align:center}
.institutional-intro{max-width:820px;margin:0 auto;font-size:16px}
.institutional-sections{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.institutional-feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.institutional-card{padding:24px}
.institutional-card h2{font-size:19px;margin:0 0 10px;color:var(--shop-green)}
.institutional-card p{margin:0;line-height:1.75}
.institutional-card ul{padding-inline-start:22px;margin:14px 0 0;line-height:1.9;font-size:13px}
.institutional-faq{max-width:920px;margin:0 auto;display:grid;gap:12px}
.institutional-faq-item{padding:18px 22px}
.institutional-faq-item summary{font-weight:750;cursor:pointer;color:var(--shop-green)}
.institutional-faq-item p{margin:12px 0 0;line-height:1.75}
.institutional-cta{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin:28px 0 12px}
@media(max-width:800px){.institutional-sections,.institutional-feature-grid{grid-template-columns:1fr}.institutional-card{padding:20px}}
</style>
@endsection
