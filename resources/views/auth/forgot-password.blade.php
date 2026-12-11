<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')<meta name="robots" content="noindex,nofollow"><title>{{ __('customer.forgot_title') }} — MAHLINE</title>@vite(['resources/css/app.css','resources/js/app.js'])@include('layouts.partials.responsive-ui')</head>
<body style="margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:#f3f7f3;font-family:Arial,sans-serif;color:#20332d"><main style="width:100%;max-width:500px;padding:32px;background:#fff;border:1px solid #dfe9e3;border-radius:18px">
<div style="margin-bottom:20px"><a class="mahline-brand-link" href="{{ url('/') }}" aria-label="MAHLINE — accueil"><x-branding.logo height="52" /></a></div>
<h1>{{ __('customer.forgot_title') }}</h1>
    @include('layouts.partials.language-select', ['id' => 'password-language', 'labelKey' => 'customer.language', 'options' => request()->routeIs('customer.password.*') ? [
        'fr' => route('customer.password.request', ['locale' => 'fr']),
        'ar' => route('customer.password.request', ['locale' => 'ar']),
        'en' => route('customer.password.request', ['locale' => 'en']),
    ] : [
        'fr' => route('password.request', ['locale' => 'fr']),
        'ar' => route('password.request', ['locale' => 'ar']),
        'en' => route('password.request', ['locale' => 'en']),
    ]])<p>{{ __('customer.forgot_intro') }}</p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<form method="POST" action="{{ request()->routeIs('customer.password.request') ? route('customer.password.email', ['locale' => app()->getLocale()]) : route('password.email', ['locale' => app()->getLocale()]) }}">@csrf<label for="email">{{ __('customer.email') }}</label><input id="email" style="display:block;box-sizing:border-box;width:100%;min-height:46px;padding:12px;margin:8px 0 18px" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus dir="ltr"><button style="width:100%;min-height:46px;background:#176b57;color:#fff;border:0;border-radius:8px" type="submit">{{ __('customer.send_link') }}</button></form>
<p><a href="{{ request()->routeIs('customer.password.request') ? route('customer.login', ['locale' => app()->getLocale()]) : route('authentication.localized.login', ['locale' => app()->getLocale()]) }}">{{ __('customer.back_login') }}</a></p></main>@include('identity.partials.password-enhancements')
</body></html>