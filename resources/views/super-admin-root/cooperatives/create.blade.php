@extends('layouts.root')
@section('title', __('catalogue.coop_create'))
@section('content')
<div class="page-header"><h1>{{ __('catalogue.coop_create') }}</h1></div>
<div class="card"><form method="POST" action="{{ route('root.backoffice.cooperatives.store') }}">@csrf
@include('super-admin-root.cooperatives._form', ['submitLabel' => 'Créer la coopérative'])
</form></div>
@endsection
