@extends(auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin')

@section('breadcrumb', 'Produits')

@section('title', 'Produits')

@section('content')
<div class="page-header">
    <div>
        <h1>Produits</h1>
        <p class="muted">Produits de {{ $cooperative->name }}.</p>
    </div>

    @can('create', [\App\Domains\Products\Models\Product::class, (string) $cooperative->getKey()])
        <a class="button"
           href="{{ route('backoffice.products.create', ['cooperative' => $cooperative->getKey()]) }}">
            Créer un produit
        </a>
    @endcan
</div>

<div class="card">
    @if($products->isEmpty())
        <div class="empty">Aucun produit pour le moment.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Nom</th>
                        <th>Prix (MAD)</th>
                        <th>Catégories</th>
                        <th>Catalogues</th>
                        <th>État</th>
                        <th>Quantité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                        <tr>
                            <td>
                                @if($product->primaryImage)
                                    <img src="{{ route('media.variant', ['media' => $product->primaryImage, 'variant' => 'medium']) }}"
                                         alt="Image de {{ $product->name }}"
                                         loading="lazy"
                                         style="width:64px;height:64px;object-fit:cover;border-radius:8px">
                                @else
                                    <span class="muted">Aucune image</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $product->name }}</strong>
                                @if($product->unit && $product->reference_value !== null)
                                    <div class="muted">Référence : {{ mahline_quantity($product->reference_value, $product->unit->code) }} {{ $product->unit->code }}</div>
                                @elseif(($product->product_type ?? 'simple') === 'variant')
                                    <div class="muted">Produit avec variantes</div>
                                @endif
                                @if($product->description)
                                    <div class="muted">{{ $product->description }}</div>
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
                            <td>{{ $product->categories->pluck('name')->join(', ') ?: '—' }}</td>
                            <td>{{ $product->catalogs->pluck('name')->join(', ') ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $product->is_active ? '' : 'badge-inactive' }}">
                                    {{ $product->is_active ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td>{{ $stockQuantities[(string) $product->getKey()] ?? '0' }} pièce(s)</td>
                            <td>
                                <div class="actions">
                                    @can('view', $product)
                                        <a class="button button-secondary button-small"
                                           href="{{ route('backoffice.products.show', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
                                            Voir
                                        </a>
                                    @endcan

                                    @can('update', $product)
                                        <a class="button button-secondary button-small"
                                           href="{{ route('backoffice.products.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
                                            Modifier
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