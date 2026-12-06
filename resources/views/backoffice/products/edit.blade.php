@extends('layouts.admin')

@section('title', 'Modifier un produit')

@section('content')
<div class="page-header">
    <h1>Modifier le produit</h1>
</div>

<div class="card">
    <form method="POST"
          action="{{ route('backoffice.products.update', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
        @csrf
        @method('PUT')
        @include('backoffice.products._form', ['submitLabel' => 'Enregistrer'])
    </form>
    @can('delete', $product)
        <section style="margin-top:24px;padding:20px;border-top:1px solid var(--border-color, #ddd)">
            <h2>Zone de suppression</h2>
            <p class="muted">La suppression logique du produit conserve son historique.</p>
            <form method="POST"
                  action="{{ route('backoffice.products.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}"
                  onsubmit="return confirm('Confirmer la suppression de ce produit ?');">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">Supprimer le produit</button>
            </form>
        </section>
    @endcan
</div>
@endsection