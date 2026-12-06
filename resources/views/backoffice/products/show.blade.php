@extends(auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin')

@section('title', $product->name)
@section('breadcrumb', $product->name)

@section('content')
@php
    $isReadOnlyStaff = auth()->user()?->hasRole('user') ?? false;
    $isVariantProduct = ($product->product_type ?? 'simple') === 'variant';
    $primaryImage = $product->primaryImage;
    $simpleStock = $stockBalances->get('product|'.$product->getKey());
    $formatReference = fn ($value, $unit) => $value !== null
        ? mahline_quantity($value, $unit?->code).' '.($unit?->label ?? $unit?->code ?? '')
        : 'Non renseignée';
@endphp

<div class="page-header">
    <div>
        <p class="muted" style="margin:0 0 6px">{{ $cooperative->name }}</p>
        <h1>{{ $product->name }}</h1>
        <p class="muted">{{ $product->description ?: 'Aucune description renseignée.' }}</p>
    </div>
    <div class="actions">
        <a class="button button-secondary" href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]) }}">Retour aux produits</a>
        @can('update', $product)
            <a class="button" href="{{ route('backoffice.products.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">Modifier le produit</a>
        @endcan
    </div>
</div>

<section class="card" style="display:grid;grid-template-columns:minmax(180px,300px) minmax(0,1fr);gap:24px;align-items:start">
    <div>
        @if($primaryImage)
            <img src="{{ route('media.variant', ['media' => $primaryImage, 'variant' => 'large']) }}" alt="Photo principale de {{ $product->name }}" style="display:block;width:100%;max-height:320px;object-fit:contain;background:#f5f7f8;border:1px solid #e2e8ec;border-radius:12px">
        @else
            <div style="display:grid;place-items:center;min-height:220px;background:#f5f7f8;border:1px dashed #cbd5dc;border-radius:12px;color:#65737e">Photo principale non renseignée</div>
        @endif
    </div>
    <div style="min-width:0">
        <div class="actions" style="margin:0 0 12px">
            <span class="badge {{ $product->is_active ? '' : 'badge-inactive' }}">{{ $product->is_active ? 'Actif' : 'Inactif' }}</span>
            <span class="badge">{{ $isVariantProduct ? 'Produit avec variantes' : 'Produit simple' }}</span>
        </div>
        <h2 style="margin-top:0">Informations du produit</h2>
        <div class="table-wrap">
            <table class="data-table">
                <tbody>
                    <tr><th>Nom du produit</th><td>{{ $product->name }}</td></tr>
                    <tr><th>Référence interne</th><td>{{ $product->slug }}</td></tr>
                    <tr><th>Coopérative</th><td>{{ $cooperative->name }}</td></tr>
                    <tr><th>Catégories</th><td>@forelse($product->categories as $category)<span class="badge">{{ $category->name }}</span> @empty Aucun @endforelse</td></tr>
                    <tr><th>Catalogues</th><td>@forelse($product->catalogs as $catalog)<a href="{{ route('backoffice.catalogs.show', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">{{ $catalog->name }}</a>@if(!$loop->last), @endif @empty Aucun @endforelse</td></tr>
                </tbody>
            </table>
        </div>
        @unless($isVariantProduct)
            <div class="table-wrap" style="margin-top:14px">
                <table class="data-table">
                    <tbody>
                        <tr><th>Prix de vente</th><td>{{ $product->price !== null ? mahline_money($product->price) : 'Non défini' }}</td></tr>
                        <tr><th>Contenance / poids par pièce</th><td>{{ $formatReference($product->reference_value, $product->unit) }}</td></tr>
                        <tr><th>Unité de stock</th><td>Pièce (u)</td></tr>
                        <tr><th>Stock disponible</th><td>
                            @if(!$simpleStock)
                                Non initialisé
                            @elseif($simpleStock['has_fractional_legacy_value'])
                                <span class="badge badge-inactive">Quantité historique à vérifier</span>
                            @else
                                <strong>{{ $simpleStock['available_pieces'] }} pièces</strong>
                                @if($simpleStock['requires_normalization'])
                                    <div class="muted">Code unité historique à normaliser : {{ $simpleStock['unit_code'] }}</div>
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
        <div><h2>Variantes et conditionnements</h2><p class="muted">Chaque variante est un article commercial distinct ; son stock est compté en pièces.</p></div>
        @can('update', $product)
            @if($product->is_active)
                <a class="button" href="{{ route('backoffice.products.variants.create', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">Ajouter une variante</a>
            @endif
        @endcan
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Variante</th><th>Contenance / poids par pièce</th><th>Prix</th><th>Stock disponible</th><th>État</th><th>Opérations</th></tr></thead>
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
                            Non initialisé
                        @elseif($variantStock['has_fractional_legacy_value'])
                            <span class="badge badge-inactive">À vérifier</span>
                        @else
                            <strong>{{ $variantStock['available_pieces'] }} pièces</strong>
                            @if($variantStock['requires_normalization'])
                                <div class="muted">Code historique : {{ $variantStock['unit_code'] }}</div>
                            @endif
                        @endif
                    </td>
                    <td><span class="badge {{ $variant->trashed() || !$variant->is_active ? 'badge-inactive' : '' }}">{{ $variant->trashed() ? 'Supprimée' : ($variant->is_active ? 'Active' : 'Inactive') }}</span></td>
                    <td>
                        @can('update', $product)
                            @unless($variant->trashed())
                                <a class="button button-secondary button-small" href="{{ route('backoffice.products.variants.edit', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">Modifier</a>
                                @if($variant->is_active)
                                    <form class="inline-form" method="POST" action="{{ route('backoffice.products.variants.deactivate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">@csrf @method('PATCH')<button class="button button-secondary button-small" type="submit">Désactiver</button></form>
                                @else
                                    <form class="inline-form" method="POST" action="{{ route('backoffice.products.variants.activate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">@csrf @method('PATCH')<button class="button button-secondary button-small" type="submit">Activer</button></form>
                                @endif
                                <form class="inline-form" method="POST" action="{{ route('backoffice.products.variants.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}" onsubmit="return confirm('Supprimer cette variante ?');">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Supprimer</button></form>
                            @else
                                @can('restore', $product)
                                    <form method="POST" action="{{ route('backoffice.products.variants.restore', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">@csrf @method('PATCH')<button class="button button-secondary button-small" type="submit">Restaurer</button></form>
                                @endcan
                            @endunless
                        @else
                            <span class="muted">Consultation uniquement</span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Aucune variante enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endif

@include('backoffice.products._images', ['product' => $product])

@if(!$isReadOnlyStaff)
<section class="card">
    <h2>Actions du produit</h2>
    @can('update', $product)
        @if(!$product->is_active)
            <form method="POST" action="{{ route('backoffice.products.reactivate', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">@csrf @method('PATCH')<button class="button" type="submit">Réactiver le produit</button></form>
        @endif
    @endcan
    @can('delete', $product)
        <form method="POST" style="margin-top:12px" action="{{ route('backoffice.products.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}" onsubmit="return confirm('Supprimer ce produit ?');">@csrf @method('DELETE')<button class="button button-danger" type="submit">Supprimer le produit</button></form>
    @endcan
</section>
@endif

<style>
@media(max-width:700px){.card[style*="grid-template-columns"]{grid-template-columns:minmax(0,1fr)!important}.card[style*="grid-template-columns"]>div:first-child{max-width:260px}}
</style>
@endsection
