@extends('layouts.root')

@section('title', $product->localized_name)

@section('content')
<div class="page-header">
    <div><h1>{{ $product->localized_name }}</h1><p class="muted">{{ $product->localized_description }}</p></div>
    <div class="actions">
        <a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.prod_back') }}</a>
        @can('update', $product)
            <a class="button" href="{{ route('root.backoffice.cooperatives.products.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">{{ __('catalogue.prod_modify') }}</a>
        @endcan
    </div>
</div>

<div class="card">
    <p><strong>{{ __('catalogue.prod_cooperative') }} :</strong> {{ $cooperative->localized_name }}</p>
    <p><strong>{{ __('catalogue.prod_type_label') }} :</strong> {{ ($product->product_type ?? 'simple') === 'variant' ? __('catalogue.prod_variant') : __('catalogue.prod_simple') }}</p>
    @if(($product->product_type ?? 'simple') === 'simple')
        <p><strong>{{ __('catalogue.prod_price_short') }} :</strong> {{ $product->price !== null ? mahline_money($product->price) : __('catalogue.prod_not_defined') }}</p>
        <p><strong>{{ __('catalogue.prod_reference') }} :</strong> {{ $product->reference_value !== null ? mahline_quantity($product->reference_value, $product->unit?->code) : __('catalogue.prod_not_defined') }} {{ $product->unit?->localized_label }}</p>
        <p><strong>{{ __('catalogue.prod_stock_unit') }} :</strong> {{ $product->unit?->localized_label ?? __('catalogue.prod_not_defined') }}</p>
    @endif
    <p><strong>{{ __('catalogue.catalog_slug') }} :</strong> {{ $product->slug }}</p>
    <p><strong>{{ __('catalogue.prod_state') }} :</strong> <span class="badge {{ $product->is_active ? '' : 'badge-inactive' }}">{{ $product->is_active ? __('catalogue.prod_active_state') : __('catalogue.prod_inactive') }}</span></p>

    <h2>{{ __('catalogue.prod_categories') }}</h2>
    @forelse($product->categories as $category)
        <span class="badge">{{ $category->localized_name }}</span>
    @empty
        <p class="muted">{{ __('catalogue.cat_none') }}</p>
    @endforelse

    <h2>{{ __('catalogue.prod_catalogues') }}</h2>
    @forelse($product->catalogs as $catalog)
        <p><a href="{{ route('root.backoffice.cooperatives.catalogs.show', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">{{ $catalog->name }}</a></p>
    @empty
        <p class="muted">{{ __('catalogue.catalog_none') }}</p>
    @endforelse
</div>

@include('backoffice.products._images', ['product' => $product])

@if(($product->product_type ?? 'simple') === 'variant')
<div class="card">
    <div class="page-header">
        <div>
            <h2>{{ __('catalogue.prod_variants_title') }}</h2>
            <p class="muted">{{ __('catalogue.prod_variant_management_note') }}</p>
        </div>
        @if($product->is_active)
            @can('update', $product)
                <a class="button" href="{{ route('root.backoffice.cooperatives.products.variants.create', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">{{ __('catalogue.prod_add_variant_action') }}</a>
            @endcan
        @else
            <p class="muted">{{ __('catalogue.prod_parent_reactivate_note') }}</p>
        @endif
    </div>

    @php($variants = $product->variants()->withTrashed()->with('unit')->orderBy('created_at')->get())
    @forelse($variants as $variant)
        <div style="padding:14px 0;border-bottom:1px solid #444">
            <div class="page-header">
                <div>
                    <strong>{{ $variant->label }}</strong>
                    @if($variant->sku)<p class="muted">SKU : {{ $variant->sku }}</p>@endif
                    <p>{{ __('catalogue.prod_price_label_short') }} {{ $variant->effectivePrice() !== null ? mahline_money($variant->effectivePrice()) : __('catalogue.prod_not_defined') }}</p>
                    <p>{{ __('catalogue.prod_reference_value_label') }} {{ $variant->reference_value !== null ? mahline_quantity($variant->reference_value, $variant->unit?->code) : __('catalogue.prod_not_defined') }} {{ $variant->unit?->localized_label ?? __('catalogue.prod_unit_unavailable') }}</p>
                    <p>{{ __('catalogue.prod_state_label') }}
                        @if($variant->trashed())
                            <span class="badge badge-inactive">{{ __('catalogue.prod_deleted') }}</span>
                        @else
                            <span class="badge {{ $variant->is_active ? '' : 'badge-inactive' }}">{{ $variant->is_active ? __('catalogue.prod_active_state') : __('catalogue.prod_inactive') }}</span>
                        @endif
                    </p>
                </div>
                <div class="actions">
                    @if($variant->trashed())
                        @can('restore', $product)
                            <form method="POST" action="{{ route('root.backoffice.cooperatives.products.variants.restore', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">
                                @csrf @method('PATCH')
                                <button class="button button-secondary button-small" type="submit">{{ __('catalogue.prod_restore') }}</button>
                            </form>
                        @endcan
                    @else
                        @can('update', $product)
                            <a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.products.variants.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">{{ __('catalogue.prod_modify') }}</a>
                            @if($variant->is_active)
                                <form method="POST" action="{{ route('root.backoffice.cooperatives.products.variants.deactivate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">
                                    @csrf @method('PATCH')
                                    <button class="button button-secondary button-small" type="submit">{{ __('catalogue.prod_deactivate') }}</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('root.backoffice.cooperatives.products.variants.activate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">
                                    @csrf @method('PATCH')
                                    <button class="button button-secondary button-small" type="submit">{{ __('catalogue.prod_activate') }}</button>
                                </form>
                            @endif
                        @endcan
                        @can('delete', $product)
                            <form method="POST" action="{{ route('root.backoffice.cooperatives.products.variants.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}" onsubmit="return confirm(__('catalogue.prod_delete_variant_confirm'));">
                                @csrf @method('DELETE')
                                <button class="button button-danger button-small" type="submit">{{ __('catalogue.prod_delete_action') }}</button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    @empty
        <p class="muted">{{ __('catalogue.prod_no_variants') }}</p>
    @endforelse
</div>
@endif

<div class="card">
    <h2>{{ __('catalogue.prod_actions') }}</h2>
    @can('reactivate', $product)
        @if(!$product->is_active)
            <form method="POST" action="{{ route('root.backoffice.cooperatives.products.reactivate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
                @csrf @method('PATCH')
                <button class="button" type="submit">{{ __('catalogue.prod_reactivate') }}</button>
            </form>
        @endif
    @endcan
    @can('delete', $product)
        <form method="POST" style="margin-top:12px" action="{{ route('root.backoffice.cooperatives.products.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}" onsubmit="return confirm(__('catalogue.prod_delete_confirm'));">
            @csrf @method('DELETE')
            <button class="button button-danger" type="submit">{{ __('catalogue.prod_delete_product_action') }}</button>
        </form>
    @endcan
</div>
@endsection
