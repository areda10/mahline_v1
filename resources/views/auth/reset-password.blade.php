<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')<meta name="robots" content="noindex,nofollow"><title>{{ __('customer.reset_title') }} — MAHLINE</title>@vite(['resources/css/app.css','resources/js/app.js'])@include('layouts.partials.responsive-ui')</head>
<body style="margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:#f3f7f3;font-family:Arial,sans-serif;color:#20332d"><main style="width:100%;max-width:500px;padding:32px;background:#fff;border:1px solid #dfe9e3;border-radius:18px">
<div style="margin-bottom:20px"><a class="mahline-brand-link" href="{{ url('/') }}" aria-label="MAHLINE — accueil"><x-branding.logo height="52" /></a></div>
<h1>{{ __('customer.reset_title') }}</h1>
    @include('layouts.partials.language-select', ['id' => 'password-language', 'labelKey' => 'customer.language', 'options' => request()->routeIs('customer.password.*') ? [
        'fr' => route('customer.password.reset', array_merge(request()->only(['token', 'email']), ['locale' => 'fr'])),
        'ar' => route('customer.password.reset', array_merge(request()->only(['token', 'email']), ['locale' => 'ar'])),
        'en' => route('customer.password.reset', array_merge(request()->only(['token', 'email']), ['locale' => 'en'])),
    ] : [
        'fr' => route('password.reset', array_merge(request()->only(['token', 'email']), ['locale' => 'fr'])),
        'ar' => route('password.reset', array_merge(request()->only(['token', 'email']), ['locale' => 'ar'])),
        'en' => route('password.reset', array_merge(request()->only(['token', 'email']), ['locale' => 'en'])),
    ]])

    @if ($errors->any())
        <div role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
<form method="POST" action="{{ request()->routeIs('customer.password.reset') ? route('customer.password.update', ['locale' => app()->getLocale()]) : route('password.update', ['locale' => app()->getLocale()]) }}">@csrf<input type="hidden" name="token" value="{{ old('token',$token) }}">
<label for="email">{{ __('customer.email') }}</label><input id="email" style="display:block;box-sizing:border-box;width:100%;min-height:46px;padding:12px;margin:8px 0 16px" type="email" name="email" value="{{ old('email',$email) }}" autocomplete="email" required dir="ltr">
<label for="password">{{ __('customer.new_password') }}</label><input id="password" style="display:block;box-sizing:border-box;width:100%;min-height:46px;padding:12px;margin:8px 0 16px" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="128" required dir="ltr">
<label for="password_confirmation">{{ __('customer.password_confirmation') }}</label><input id="password_confirmation" style="display:block;box-sizing:border-box;width:100%;min-height:46px;padding:12px;margin:8px 0 18px" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="128" required dir="ltr">
<button style="width:100%;min-height:46px;background:#176b57;color:#fff;border:0;border-radius:8px" type="submit">{{ __('customer.reset') }}</button></form></main>@include('identity.partials.password-enhancements')
</body></html>