@extends('layouts.root')

@section('title', 'Modifier un produit')

@section('content')
<div class="page-header"><h1>Modifier le produit</h1></div>
<div class="card">
    <form method="POST" action="{{ route('root.backoffice.cooperatives.products.update', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
        @csrf @method('PUT')
        @include('super-admin-root.cooperatives.products._form', ['submitLabel' => 'Enregistrer'])
    </form>
    @can('delete', $product)
        <div style="margin-top:24px;padding-top:18px;border-top:1px solid #ddd">
            <h2>Zone de suppression</h2>
            <p class="muted">La suppression logique conserve l'historique du produit.</p>
            <form method="POST" action="{{ route('root.backoffice.cooperatives.products.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}" onsubmit="return confirm('Confirmer la suppression de ce produit ?');">
                @csrf @method('DELETE')
                <button class="button button-danger" type="submit">Supprimer le produit</button>
            </form>
        </div>
    @endcan
</div>
@endsection
