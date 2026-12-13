@extends(auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin')

@section('title', $product->localized_name)
@section('breadcrumb', $product->localized_name)

@section('content')
@php
    $isReadOnlyStaff = auth()->user()?->hasRole('user') ?? false;
    $isVariantProduct = ($product->product_type ?? 'simple') === 'variant';
    $primaryImage = $product->primaryImage;
    $simpleStock = $stockBalances->get('product|'.$product->getKey());
    $formatReference = fn ($value, $unit) => $value !== null
        ? mahline_quantity($value, $unit?->code).' '.($unit?->localized_label ?? $unit?->code ?? '')
        : __('catalogue.coop_not_provided');
@endphp

<div class="page-header">
    <div>
        <p class="muted" style="margin:0 0 6px">{{ $cooperative->localized_name }}</p>
        <h1>{{ $product->localized_name }}</h1>
        <p class="muted">{{ $product->localized_description ?: __('catalogue.prod_no_description') }}</p>
    </div>
    <div class="actions">
        <a class="button button-secondary" href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.prod_back') }}</a>
        @can('update', $product)
            <a class="button" href="{{ route('backoffice.products.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">{{ __('catalogue.prod_edit_action') }}</a>
        @endcan
    </div>
</div>

<section class="card" style="display:grid;grid-template-columns:minmax(180px,300px) minmax(0,1fr);gap:24px;align-items:start">
    <div>
        @if($primaryImage)
            <img src="{{ route('media.variant', ['media' => $primaryImage, 'variant' => 'large']) }}" alt="{{ __('catalogue.prod_main_photo', ['name' => $product->localized_name]) }}" style="display:block;width:100%;max-height:320px;object-fit:contain;background:#f5f7f8;border:1px solid #e2e8ec;border-radius:12px">
        @else
            <div style="display:grid;place-items:center;min-height:220px;background:#f5f7f8;border:1px dashed #cbd5dc;border-radius:12px;color:#65737e">{{ __('catalogue.prod_no_photo') }}</div>
        @endif
    </div>
    <div style="min-width:0">
        <div class="actions" style="margin:0 0 12px">
            <span class="badge {{ $product->is_active ? '' : 'badge-inactive' }}">{{ $product->is_active ? __('catalogue.prod_active_state') : __('catalogue.prod_inactive') }}</span>
            <span class="badge">{{ $isVariantProduct ? __('catalogue.prod_variant') : __('catalogue.prod_simple') }}</span>
        </div>
        <h2 style="margin-top:0">{{ __('catalogue.prod_info') }}</h2>
        <div class="table-wrap">
            <table class="data-table">
                <tbody>
                    <tr><th>{{ __('catalogue.prod_name') }}</th><td>{{ $product->localized_name }}</td></tr>
                    <tr><th>{{ __('catalogue.prod_internal_ref') }}</th><td>{{ $product->slug }}</td></tr>
                    <tr><th>{{ __('catalogue.prod_cooperative') }}</th><td>{{ $cooperative->localized_name }}</td></tr>
                    <tr><th>{{ __('catalogue.prod_categories') }}</th><td>@forelse($product->categories as $category)<span class="badge">{{ $category->localized_name }}</span> @empty {{ __('catalogue.prod_none') }} @endforelse</td></tr>
                    <tr><th>{{ __('catalogue.prod_catalogues') }}</th><td>@php($visibleCatalogs = $product->catalogs->filter(fn ($catalog) => auth()->user()->can('view', $catalog))) @forelse($visibleCatalogs as $catalog)<a href="{{ route('backoffice.catalogs.show', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">{{ $catalog->name }}</a>@if(!$loop->last), @endif @empty {{ __('catalogue.prod_none') }} @endforelse</td></tr>
                </tbody>
            </table>
        </div>
        @unless($isVariantProduct)
            <div class="table-wrap" style="margin-top:14px">
                <table class="data-table">
                    <tbody>
                        <tr><th>{{ __('catalogue.prod_price_label') }}</th><td>{{ $product->price !== null ? mahline_money($product->price) : __('catalogue.prod_not_defined') }}</td></tr>
                        <tr><th>{{ __('catalogue.prod_content_piece') }}</th><td>{{ $formatReference($product->reference_value, $product->unit) }}</td></tr>
                        <tr><th>{{ __('catalogue.prod_stock_unit') }}</th><td>{{ __('catalogue.prod_piece') }}</td></tr>
                        <tr><th>{{ __('catalogue.prod_stock_available') }}</th><td>
                            @if(!$simpleStock)
                                {{ __('catalogue.prod_stock_not_initialized') }}
                            @elseif($simpleStock['has_fractional_legacy_value'])
                                <span class="badge badge-inactive">{{ __('catalogue.prod_legacy_check') }}</span>
                            @else
                                <strong>{{ $simpleStock['available_pieces'] }} {{ __('catalogue.prod_pieces') }}</strong>
                                @if($simpleStock['requires_normalization'])
                                    <div class="muted">{{ __('catalogue.prod_legacy_unit', ['unit' => $simpleStock['unit_code']]) }}</div>
                                @endif
                            @endif
                        </td></tr>
                    </tbody>
                </table>
            </div>
        @endunless
    </div>
</section>

@if($isVariantProduct)
<section class="card">
    <div class="page-header">
        <div><h2>{{ __('catalogue.prod_variants_title') }}</h2><p class="muted">{{ __('catalogue.prod_variant_description') }}</p></div>
        @can('update', $product)
            @if($product->is_active)
                <a class="button" href="{{ route('backoffice.products.variants.create', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">{{ __('catalogue.prod_add_variant_action') }}</a>
            @endif
        @endcan
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>{{ __('catalogue.prod_variant_column') }}</th><th>{{ __('catalogue.prod_content_piece') }}</th><th>{{ __('catalogue.prod_price_short') }}</th><th>{{ __('catalogue.prod_stock_available') }}</th><th>{{ __('catalogue.prod_state') }}</th><th>{{ __('catalogue.prod_operations') }}</th></tr></thead>
            <tbody>
            @forelse($product->variants as $variant)
                @php($variantStock = $stockBalances->get('variant|'.$variant->getKey()))
                <tr>
                    <td><strong>{{ $variant->label }}</strong>@if($variant->sku)<div class="muted">SKU : {{ $variant->sku }}</div>@endif</td>
                    <td>{{ $formatReference($variant->reference_value, $variant->unit) }}</td>
                    <td>{{ mahline_money($variant->price) }}</td>
                    <td>
                        @if($variant->trashed())
                            —
                        @elseif(!$variantStock)
                            {{ __('catalogue.prod_stock_not_initialized') }}
                        @elseif($variantStock['has_fractional_legacy_value'])
                            <span class="badge badge-inactive">{{ __('catalogue.prod_check') }}</span>
                        @else
                            <strong>{{ $variantStock['available_pieces'] }} {{ __('catalogue.prod_pieces') }}</strong>
                            @if($variantStock['requires_normalization'])
                                <div class="muted">{{ __('catalogue.prod_legacy_code', ['unit' => $variantStock['unit_code']]) }}</div>
                            @endif
                        @endif
                    </td>
                    <td><span class="badge {{ $variant->trashed() || !$variant->is_active ? 'badge-inactive' : '' }}">{{ $variant->trashed() ? __('catalogue.prod_deleted') : ($variant->is_active ? __('catalogue.prod_active_state') : __('catalogue.prod_inactive')) }}</span></td>
                    <td>
                        @can('update', $product)
                            @unless($variant->trashed())
                                <a class="button button-secondary button-small" href="{{ route('backoffice.products.variants.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">{{ __('catalogue.prod_modify') }}</a>
                                @if($variant->is_active)
                                    <form class="inline-form" method="POST" action="{{ route('backoffice.products.variants.deactivate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">@csrf @method('PATCH')<button class="button button-secondary button-small" type="submit">{{ __('catalogue.prod_deactivate') }}</button></form>
                                @else
                                    <form class="inline-form" method="POST" action="{{ route('backoffice.products.variants.activate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">@csrf @method('PATCH')<button class="button button-secondary button-small" type="submit">{{ __('catalogue.prod_activate') }}</button></form>
                                @endif
                                <form class="inline-form" method="POST" action="{{ route('backoffice.products.variants.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}" onsubmit="return confirm('{{ __('catalogue.prod_delete_variant_confirm') }}');">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">{{ __('catalogue.prod_delete_action') }}</button></form>
                            @else
                                @can('restore', $product)
                                    <form method="POST" action="{{ route('backoffice.products.variants.restore', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">@csrf @method('PATCH')<button class="button button-secondary button-small" type="submit">{{ __('catalogue.prod_restore') }}</button></form>
                                @endcan
                            @endunless
                        @else
                            <span class="muted">{{ __('catalogue.prod_read_only') }}</span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">{{ __('catalogue.prod_no_variants') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif

@include('backoffice.products._images', ['product' => $product])

@if(!$isReadOnlyStaff)
<section class="card">
    <h2>{{ __('catalogue.prod_actions') }}</h2>
    @can('update', $product)
        @if(!$product->is_active)
            <form method="POST" action="{{ route('backoffice.products.reactivate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">@csrf @method('PATCH')<button class="button" type="submit">{{ __('catalogue.prod_reactivate') }}</button></form>
        @endif
    @endcan
    @can('delete', $product)
        <form method="POST" style="margin-top:12px" action="{{ route('backoffice.products.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}" onsubmit="return confirm('{{ __('catalogue.prod_delete_confirm') }}');">@csrf @method('DELETE')<button class="button button-danger" type="submit">{{ __('catalogue.prod_delete_product_action') }}</button></form>
    @endcan
</section>
@endif

<style>
@media(max-width:700px){.card[style*="grid-template-columns"]{grid-template-columns:minmax(0,1fr)!important}.card[style*="grid-template-columns"]>div:first-child{max-width:260px}}
</style>
@endsection
