@extends(auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin')

@section('breadcrumb', __('operations.products'))

@section('title', __('operations.products'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('operations.products') }}</h1>
        <p class="muted">{{ __('operations.products_of') }} {{ $cooperative->localized_name }}.</p>
    </div>

    @can('create', [\App\Domains\Products\Models\Product::class, (string) $cooperative->getKey()])
        <a class="button"
           href="{{ route('backoffice.products.create', ['cooperative' => $cooperative->getKey()]) }}">
            {{ __('operations.create_product') }}
        </a>
    @endcan
</div>

<div class="actions" style="margin-bottom:14px">
    <a class="button button-secondary button-small" href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('operations.all') }}</a>
    <a class="button button-secondary button-small" href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey(), 'status' => 'active']) }}">{{ __('operations.active') }}</a>
    <a class="button button-secondary button-small" href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey(), 'status' => 'inactive']) }}">{{ __('operations.inactive') }}</a>
</div>
<div class="card">
    @if($products->isEmpty())
        <div class="empty">{{ __('operations.no_products') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('operations.image') }}</th>
                        <th>{{ __('operations.name') }}</th>
                        <th>{{ __('operations.price_mad') }}</th>
                        <th>{{ __('operations.categories') }}</th>
                        <th>{{ __('operations.catalogues') }}</th>
                        <th>{{ __('operations.status') }}</th>
                        <th>{{ __('operations.quantity') }}</th>
                        <th>{{ __('operations.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                        <tr>
                            <td>
                                @if($product->primaryImage)
                                    <img src="{{ route('media.variant', ['media' => $product->primaryImage, 'variant' => 'medium']) }}"
                                         alt="{{ __('operations.image_of') }} {{ $product->localized_name }}"
                                         loading="lazy"
                                         style="width:64px;height:64px;object-fit:cover;border-radius:8px">
                                @else
                                    <span class="muted">{{ __('operations.no_image') }}</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $product->localized_name }}</strong>
                                @if($product->unit && $product->reference_value !== null)
                                    <div class="muted">{{ __('operations.reference') }} : {{ mahline_quantity($product->reference_value, $product->unit->code) }} {{ $product->unit->code }}</div>
                                @elseif(($product->product_type ?? 'simple') === 'variant')
                                    <div class="muted">{{ __('operations.product_with_variants') }}</div>
                                @endif
                                @if(filled($product->localized_description))
                                    <div class="muted">{{ $product->localized_description }}</div>
                                @endif
                            </td>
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
                            <td>
                                <span class="badge {{ $product->is_active ? '' : 'badge-inactive' }}">
                                    {{ $product->is_active ? __('operations.active') : __('operations.inactive') }}
                                </span>
                            </td>
                            <td>{{ $stockQuantities[(string) $product->getKey()] ?? '0' }} {{ __('operations.pieces') }}</td>
                            <td>
                                <div class="actions">
                                    @can('view', $product)
                                        <a class="button button-secondary button-small"
                                           href="{{ route('backoffice.products.show', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
                                            {{ __('operations.view') }}
                                        </a>
                                    @endcan

                                    @can('update', $product)
                                        <a class="button button-secondary button-small"
                                           href="{{ route('backoffice.products.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
                                            {{ __('operations.edit') }}
                                        </a>
                                    @endcan


                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">{{ $products->links() }}</div>
    @endif
</div>
@endsection