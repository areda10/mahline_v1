@extends('layouts.admin')

@section('title', __('catalogue.prod_create'))

@section('content')
<div class="page-header">
    <h1>{{ __('catalogue.prod_create') }}</h1>
</div>

<div class="card">
    <form method="POST"
          action="{{ route('backoffice.products.store', ['cooperative' => $cooperative->getKey()]) }}">
        @csrf
        @include('backoffice.products._form', ['submitLabel' => __('catalogue.prod_create_submit')])
    </form>
</div>
@endsection