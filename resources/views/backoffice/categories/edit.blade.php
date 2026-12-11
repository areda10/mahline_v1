@extends('layouts.admin')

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
          action="{{ route('backoffice.categories.update', ['cooperative' => $cooperative->getKey(), 'category' => $category->getKey()]) }}">
        @csrf
        @method('PUT')
        @include('backoffice.categories._form', ['submitLabel' => __('catalogue.cat_save')])
    </form>
</div>
@endsection