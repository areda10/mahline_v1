@extends('layouts.root')
@section('title', __('catalogue.catalog_edit'))
@section('content')
<div class="page-header"><h1>{{ __('catalogue.catalog_edit') }}</h1></div>
<div class="card">
<form method="POST" action="{{ route('root.backoffice.cooperatives.catalogs.update', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">
@csrf @method('PUT')
@include('super-admin-root.cooperatives.catalogs._form', ['submitLabel' => __('catalogue.coop_save')])
</form>
</div>
@endsection
