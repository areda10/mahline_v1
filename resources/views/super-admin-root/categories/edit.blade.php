@extends('layouts.root')

@section('title', __('catalogue.global_cat_edit'))

@section('content')
<div class="page-header"><h1>{{ __('catalogue.global_cat_edit') }}</h1></div>
<div class="card">
    <form method="POST" action="{{ route('root.backoffice.categories.update', $category) }}">
        @csrf @method('PUT')
        @include('super-admin-root.categories._form', ['submitLabel' => __('catalogue.cat_save_submit')])
    </form>
</div>
@endsection
