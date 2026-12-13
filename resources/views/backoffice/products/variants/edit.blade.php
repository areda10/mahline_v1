@extends('layouts.admin')

@section('title', __('catalogue.variant_edit'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('catalogue.variant_edit') }}</h1>
        <p class="muted">{{ __('catalogue.prod_name') }} : {{ $product->name }}</p>
    </div>
</div>
<div class="card">
    <form method="POST" action="{{ route('backoffice.products.variants.update', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey(), 'variant' => $variant->getKey()]) }}">
        @csrf @method('PUT')
        @include('backoffice.products.variants._form', ['submitLabel' => __('catalogue.variant_save')])
    </form>
</div>
@endsection
