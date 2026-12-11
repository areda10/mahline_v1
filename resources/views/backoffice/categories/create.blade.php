@extends('layouts.admin')

@section('title', __('catalogue.cat_create_title'))

@section('content')
<div class="page-header">
    <h1>{{ __('catalogue.cat_create_title') }}</h1>
</div>

<div class="card">
    <p class="muted">
        {{ __('catalogue.cat_create_note') }}
        
    </p>

    <form method="POST"
          action="{{ route('backoffice.categories.store', ['cooperative' => $cooperative->getKey()]) }}">
        @csrf
        @include('backoffice.categories._form', ['submitLabel' => __('catalogue.cat_create_submit')])
    </form>
</div>
@endsection