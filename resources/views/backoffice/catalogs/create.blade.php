@extends('layouts.admin')

@section('title', __('catalogue.catalog_create'))

@section('content')
<div class="page-header">
    <h1>{{ __('catalogue.catalog_create') }}</h1>
</div>

<div class="card">
    <form method="POST"
          action="{{ route('backoffice.catalogs.store', ['cooperative' => $cooperative->getKey()]) }}">
        @csrf
        @include('backoffice.catalogs._form', ['submitLabel' => __('catalogue.catalog_create_submit')])
    </form>
</div>
@endsection