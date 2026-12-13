@extends('layouts.root')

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
          action="{{ route('root.backoffice.cooperatives.categories.store', ['cooperative' => $cooperative->getKey()]) }}">
        @csrf
        @include('super-admin-root.cooperatives.categories._form', ['submitLabel' => __('catalogue.cat_create_submit')])
    </form>
</div>
@endsection