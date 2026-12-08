@extends('layouts.root')

@section('title', __('catalogue.global_cat_create'))

@section('content')
<div class="page-header"><h1>{{ __('catalogue.global_cat_create') }}</h1></div>
<div class="card">
    <p class="muted">{{ __('catalogue.global_cat_create_note') }}</p>
    <form method="POST" action="{{ route('root.backoffice.categories.store') }}">
        @csrf
        @include('super-admin-root.categories._form', ['submitLabel' => 'Créer la catégorie'])
    </form>
</div>
@endsection
