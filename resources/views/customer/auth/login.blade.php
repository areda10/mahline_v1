<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#173f35">
    <title>{{ __('customer.login_title') }} — MAHLINE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.responsive-ui')
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(145deg,#edf4ef,#f7faf8 55%,#e8f1ec);color:#20332d;font-family:Arial,sans-serif}
        main{width:100%;max-width:480px;padding:clamp(24px,5vw,40px);background:#fff;border:1px solid #dfe9e3;border-radius:20px;box-shadow:0 16px 44px rgba(21,61,48,.09)}
        .brand{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:28px}.brand a{color:#176b57;font-weight:900;letter-spacing:.1em;text-decoration:none}
        .languages{display:flex;gap:8px;flex-wrap:wrap}.languages a{padding:6px 9px;border:1px solid #d8e3dc;border-radius:8px;color:#315b4b;text-decoration:none;font-size:13px}
        h1{margin:0 0 10px;color:#153d34;font-size:clamp(25px,5vw,32px);line-height:1.2}p{color:#65736e;line-height:1.6}
        label{display:block;margin:17px 0 7px;font-weight:650;color:#29483d}input{display:block;width:100%;min-height:46px;padding:12px;border:1px solid #cbd7d0;border-radius:9px;background:#fff;font:inherit;color:#20332d}
        button{width:100%;min-height:48px;margin-top:22px;padding:12px 16px;border:1px solid #176b57;border-radius:9px;background:#176b57;color:#fff;font:inherit;font-weight:700;cursor:pointer}
        a{color:#176b57}.notice,.errors{padding:13px;border-radius:9px;background:#fff1ef;color:#982d35;border:1px solid #f0d2cd}.notice{background:#eaf5ee;color:#18583a;border-color:#d3e9db}
        @media(max-width:480px){body{padding:12px}main{padding:23px 17px;border-radius:15px}}
    </style>
</head>
<body>
<main>
    <div class="brand">
        <a class="mahline-brand-link" href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}" aria-label="MAHLINE — accueil"><x-branding.logo height="52" /></a>
        @include('layouts.partials.language-select', ['id' => 'customer-auth-language', 'labelKey' => 'customer.language', 'options' => [
            'fr' => route('customer.login', ['locale' => 'fr']),
            'ar' => route('customer.login', ['locale' => 'ar']),
            'en' => route('customer.login', ['locale' => 'en']),
        ]])
    </div>
    <h1>{{ __('customer.login_title') }}</h1>
    <p>{{ __('customer.login_intro') }}</p>
    @if (session('status')) <p class="notice" role="status">{{ session('status') }}</p> @endif
    @if ($errors->any())
        <div class="errors" role="alert"><strong>{{ __('customer.check_fields') }}</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route('customer.login.store', ['locale' => app()->getLocale()]) }}">
        @csrf
        <label for="email">{{ __('customer.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="username" required autofocus dir="ltr">
        <label for="password">{{ __('customer.password') }}</label>
        <div class="mahline-password-control">\n            <input id="password" type="password" name="password" autocomplete="current-password" required dir="ltr">\n            <button type="button" data-password-toggle aria-controls="password" aria-pressed="false">\n                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/></svg>\n            </button>\n        </div>
        <p><a href="{{ route('customer.password.request', ['locale' => app()->getLocale()]) }}">{{ __('customer.forgot_password') }}</a></p>
        <button type="submit">{{ __('customer.login') }}</button>
    </form>
    <p>{{ __('customer.no_account') }} <a href="{{ route('customer.register', ['locale' => app()->getLocale()]) }}">{{ __('customer.create_account') }}</a></p>
    <p><a href="{{ route('storefront.products.index', ['locale' => app()->getLocale()]) }}">{{ __('customer.home') }}</a></p>
</main>
@include('identity.partials.password-enhancements')
</body>
</html>
