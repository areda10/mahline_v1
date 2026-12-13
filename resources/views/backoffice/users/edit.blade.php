@extends('layouts.admin')

@section('title', __('user_management.edit_title').' — '.$user->display_name)

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('user_management.edit_title') }}</h1>
        <p class="muted">{{ __('user_management.edit_intro') }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('backoffice.users.show', $user) }}">{{ __('user_management.back_profile') }}</a>
</div>

<section class="card" aria-labelledby="user-edit-heading">
    <h2 id="user-edit-heading">{{ __('user_management.identity_contact') }}</h2>

    <form method="POST" action="{{ route('backoffice.users.update', $user) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            @unless(auth()->user()?->hasRole('cooperative_admin'))
                <label for="first_name">{{ __('user_management.first_name') }}
                    <input id="first_name" name="first_name" required maxlength="255" value="{{ old('first_name', $user->first_name) }}">
                </label>

                <label for="last_name">{{ __('user_management.last_name') }}
                    <input id="last_name" name="last_name" required maxlength="255" value="{{ old('last_name', $user->last_name) }}">
                </label>
            @endunless

            <label for="email">{{ __('user_management.email_address') }}
                <input id="email" type="email" name="email" required maxlength="255" value="{{ old('email', $user->email) }}">
            </label>

            <label for="telephone">{{ __('user_management.telephone') }}
                <input id="telephone" name="telephone" required maxlength="255" value="{{ old('telephone', $user->telephone) }}">
            </label>
        </div>

        <div class="actions">
            <button class="button" type="submit">{{ __('user_management.save_changes') }}</button>
            <a class="button button-secondary" href="{{ route('backoffice.users.show', $user) }}">{{ __('user_management.cancel') }}</a>
        </div>
    </form>
</section>
@endsection
