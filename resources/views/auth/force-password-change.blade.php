<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('identity.force_password_title') }} — MAHLINE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.responsive-ui')
</head>
<body class="auth-page">
<main class="auth-shell">
    <section class="auth-form-panel">
        <div style="display:flex;justify-content:flex-end;margin-bottom:16px">
            @include('layouts.partials.language-select', ['id' => 'forced-password-language', 'labelKey' => 'navigation.language', 'preferenceAction' => route('preferences.locale.update')])
        </div>
        <h1>{{ __('identity.force_password_title') }}</h1>
        <p>{{ __('identity.force_password_intro') }}</p>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.force-change.update') }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="password">{{ __('identity.new_password') }}</label>
                <input id="password" name="password" type="password" required minlength="12" maxlength="128" autocomplete="new-password">
            </div>
            <div class="field">
                <label for="password_confirmation">{{ __('identity.confirm_new_password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="128" autocomplete="new-password">
            </div>
            <button class="button" type="submit">{{ __('identity.save_new_password') }}</button>
        </form>
        <form method="POST" action="{{ route('authentication.logout') }}" style="margin-top: 1rem;">
            @csrf
            <button class="button button-secondary" type="submit">{{ __('identity.logout') }}</button>
        </form>
    </section>
</main>
@include('identity.partials.password-enhancements')
</body>
</html>
