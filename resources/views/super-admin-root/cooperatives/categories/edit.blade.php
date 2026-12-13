@extends('layouts.root')

@section('title', __('catalogue.cat_edit_title'))

@section('content')
<div class="page-header">
    <h1>{{ __('catalogue.cat_edit_title') }}</h1>
</div>

<div class="card">
    @if($category->isGlobal())
        <div class="alert alert-error">
            {{ __('catalogue.cat_global_warning') }}
             
        </div>
    @endif

    <form method="POST"
          action="{{ route('root.backoffice.cooperatives.categories.update', ['cooperative' => $cooperative->getKey(), 'category' => $category->getKey()]) }}">
        @csrf
        @method('PUT')
        @include('super-admin-root.cooperatives.categories._form', ['submitLabel' => __('catalogue.cat_save')])
    </form>
</div>
@endsection