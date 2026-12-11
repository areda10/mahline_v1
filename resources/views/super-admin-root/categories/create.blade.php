@extends('layouts.root')

@section('title', __('catalogue.global_cat_title_mahline'))

@section('content')
<div class="page-header"><h1>{{ __('catalogue.global_cat_title_mahline') }}</h1></div>
<div class="card">
    <p class="muted">{{ __('catalogue.global_cat_create_note') }}</p>
    <form method="POST" action="{{ route('root.backoffice.categories.store') }}">
        @csrf
        @include('super-admin-root.categories._form', ['submitLabel' => __('catalogue.cat_create_submit')])
    </form>
</div>
@endsection
