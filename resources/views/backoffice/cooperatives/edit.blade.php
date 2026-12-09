@extends('layouts.admin')
@section('title', __('catalogue.coop_edit'))
@section('content')
<div class="page-header"><h1>{{ __('catalogue.coop_edit_named', ['name' => $cooperative->localized_name]) }}</h1></div>
<div class="card"><form method="POST" action="{{ route('backoffice.cooperatives.update', $cooperative) }}">@csrf @method('PUT')
@include('backoffice.cooperatives._form', ['submitLabel' => __('catalogue.coop_save')])
</form></div>
@include('backoffice.cooperatives._storefront-gallery', ['cooperative' => $cooperative])
@endsection
