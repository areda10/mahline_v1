@extends('layouts.admin')

@section('title', __('catalogue.catalog_edit_title'))

@section('content')
<div class="page-header">
    <h1>{{ __('catalogue.catalog_edit_title') }}</h1>
</div>

<div class="card">
    <form method="POST"
          action="{{ route('backoffice.catalogs.update', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">
        @csrf
        @method('PUT')
        @include('backoffice.catalogs._form', ['submitLabel' => __('catalogue.catalog_save_label')])
    </form>
</div>
@endsection