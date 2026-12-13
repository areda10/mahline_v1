@extends('layouts.root')

@section('title', __('catalogue.prod_edit'))

@section('content')
<div class="page-header"><h1>{{ __('catalogue.prod_edit') }}</h1></div>
<div class="card">
    <form method="POST" action="{{ route('root.backoffice.cooperatives.products.update', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
        @csrf @method('PUT')
        @include('super-admin-root.cooperatives.products._form', ['submitLabel' => __('catalogue.prod_save')])
    </form>
    @can('delete', $product)
        <div style="margin-top:24px;padding-top:18px;border-top:1px solid #ddd">
            <h2>{{ __('catalogue.prod_delete_zone') }}</h2>
            <p class="muted">{{ __('catalogue.prod_delete_note') }}</p>
            <form method="POST" action="{{ route('root.backoffice.cooperatives.products.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}" onsubmit="return confirm(@json(__('catalogue.prod_delete_confirm')));">
                @csrf @method('DELETE')
                <button class="button button-danger" type="submit">{{ __('catalogue.prod_delete_product_action') }}</button>
            </form>
        </div>
    @endcan
</div>
@endsection
