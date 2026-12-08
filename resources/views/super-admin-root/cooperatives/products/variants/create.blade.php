@extends('layouts.root')

@section('title', __('catalogue.variant_create'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('catalogue.variant_create') }}</h1>
        <p class="muted">{{ __('catalogue.prod_name') }} : {{ $product->name }}</p>
    </div>
</div>
<div class="card">
    <form method="POST" action="{{ route('root.backoffice.cooperatives.products.variants.store', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
        @csrf
        @include('super-admin-root.cooperatives.products.variants._form', ['submitLabel' => __('catalogue.variant_create_submit')])
    </form>
</div>
@endsection
