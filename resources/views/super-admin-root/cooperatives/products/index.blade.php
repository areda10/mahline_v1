@extends('layouts.root')

@section('title', __('catalogue.prod_name'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('catalogue.prod_name') }}</h1>
        <p class="muted">{{ __('catalogue.catalog_for', ['name' => $cooperative->localized_name]) }}</p>
    </div>

    @can('create', [\App\Domains\Products\Models\Product::class, (string) $cooperative->getKey()])
        <a class="button" href="{{ route('root.backoffice.cooperatives.products.create', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.prod_create') }}</a>
    @endcan
</div>

<div class="actions" style="margin-bottom:14px">
    <a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.prod_all') }}</a>
    <a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.products.index', ['cooperative' => $cooperative->getKey(), 'status' => 'active']) }}">{{ __('catalogue.prod_active_state') }}</a>
    <a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.products.index', ['cooperative' => $cooperative->getKey(), 'status' => 'inactive']) }}">{{ __('catalogue.prod_inactive') }}</a>
</div>
<div class="card">
    @if($products->isEmpty())
        <div class="empty">{{ __('catalogue.catalog_no_product') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>{{ __('catalogue.prod_image') }}</th><th>{{ __('catalogue.prod_name') }}</th><th>{{ __('catalogue.prod_price_mad') }}</th>
                        <th>{{ __('catalogue.prod_categories') }}</th><th>{{ __('catalogue.prod_catalogues') }}</th><th>{{ __('catalogue.prod_state') }}</th><th>{{ __('catalogue.prod_quantity') }}</th><th>{{ __('catalogue.prod_operations') }}</th></tr></thead>
                <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>
                            @if($product->primaryImage)
                                <img src="{{ route('media.variant', ['media' => $product->primaryImage, 'variant' => 'medium']) }}" alt="{{ __('catalogue.prod_main_photo', ['name' => $product->localized_name]) }}" loading="lazy" style="width:64px;height:64px;object-fit:cover;border-radius:8px">
                            @else
                                <span class="muted">{{ __('catalogue.prod_no_image') }}</span>
                            @endif
                        </td>
                        <td><strong>{{ $product->localized_name }}</strong>@if($product->unit && $product->reference_value !== null)<div class="muted">{{ __('catalogue.prod_reference_label') }} : {{ mahline_quantity($product->reference_value, $product->unit->code) }} {{ $product->unit->code }}</div>@elseif(($product->product_type ?? 'simple') === 'variant')<div class="muted">{{ __('catalogue.prod_variant') }}</div>@endif @if(filled($product->localized_description))<div class="muted">{{ $product->localized_description }}</div>@endif</td>
                        <td>
                            @if($product->price !== null)
                                {{ mahline_money($product->price) }}
                            @elseif($product->variants->isNotEmpty())
                                @php($variantPrices = $product->variants->pluck('price')->filter(fn ($price) => $price !== null)->map(fn ($price) => (float) $price))
                                @if($variantPrices->isNotEmpty())
                                    {{ $variantPrices->min() === $variantPrices->max() ? mahline_money($variantPrices->min()) : mahline_money($variantPrices->min()).' – '.mahline_money($variantPrices->max()) }}
                                @else
                                    —
                                @endif
                            @else
                                —
                            @endif
                        </td>
                            <td>{{ $product->categories->map(fn ($category) => $category->localized_name)->join(', ') ?: '—' }}</td>
                        <td>{{ $product->catalogs->pluck('name')->join(', ') ?: '—' }}</td>
                        <td><span class="badge {{ $product->is_active ? '' : 'badge-inactive' }}">{{ $product->is_active ? __('catalogue.prod_active_state') : __('catalogue.prod_inactive') }}</span></td>
                        <td>{{ $stockQuantities[(string) $product->getKey()] ?? '0' }} {{ __('catalogue.prod_stock_pieces') }}</td>
                        <td><div class="actions">
                            @can('view', $product)
                                <a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.products.show', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">{{ __('catalogue.prod_view') }}</a>
                            @endcan
                            @can('update', $product)
                                <a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.products.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">{{ __('catalogue.prod_modify') }}</a>
                            @endcan
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $products->links() }}</div>
    @endif
</div>
@endsection
