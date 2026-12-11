@extends('layouts.admin')
@section('title', __('catalogue.coop_create'))
@section('content')
<div class="page-header"><h1>{{ __('catalogue.coop_create') }}</h1></div>
<div class="card"><form method="POST" action="{{ route('backoffice.cooperatives.store') }}">@csrf
@include('backoffice.cooperatives._form', ['submitLabel' => __('catalogue.coop_create')])
</form></div>
@endsection
