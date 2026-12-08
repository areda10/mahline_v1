@extends('layouts.admin')

@section('title', __('catalogue.prod_edit'))

@section('content')
<div class="page-header">
    <h1>{{ __('catalogue.prod_edit') }}</h1>
</div>

<div class="card">
    <form method="POST"
          action="{{ route('backoffice.products.update', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
        @csrf
        @method('PUT')
        @include('backoffice.products._form', ['submitLabel' => __('catalogue.prod_save')])
    </form>
    @can('delete', $product)
        <section style="margin-top:24px;padding:20px;border-top:1px solid var(--border-color, #ddd)">
            <h2>{{ __('catalogue.prod_delete_zone') }}</h2>
            <p class="muted">{{ __('catalogue.prod_delete_note') }}</p>
            <form method="POST"
                  action="{{ route('backoffice.products.destroy', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}"
                  onsubmit="return confirm(@json(__('catalogue.prod_delete_confirm')));">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">{{ __('catalogue.prod_delete_product_action') }}</button>
            </form>
        </section>
    @endcan
</div>
@endsection