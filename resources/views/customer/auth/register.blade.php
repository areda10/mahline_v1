<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')<meta name="robots" content="noindex,nofollow"><title>{{ __('customer.register_title') }} — MAHLINE</title>@vite(['resources/css/app.css','resources/js/app.js'])@include('layouts.partials.responsive-ui')
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:clamp(12px,3vw,32px);background:linear-gradient(145deg,#edf4ef,#f7faf8 55%,#e8f1ec);color:#20332d;font-family:Arial,sans-serif}main{width:100%;max-width:560px;padding:clamp(22px,5vw,40px);background:#fff;border:1px solid #dfe9e3;border-radius:20px;box-shadow:0 16px 44px rgba(21,61,48,.09)}.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px}.top>a{color:#176b57;font-weight:900;letter-spacing:.08em;text-decoration:none}.languages{display:flex;gap:8px}.languages a{padding:6px 9px;border:1px solid #d8e3dc;border-radius:8px;text-decoration:none}h1{margin:0 0 12px;color:#153d34;font-size:clamp(25px,5vw,32px);line-height:1.2}p{color:#65736e;line-height:1.6}label{display:block;margin:16px 0 7px;font-weight:650;color:#29483d}input{display:block;width:100%;min-height:46px;padding:12px;border:1px solid #cbd7d0;border-radius:9px;background:#fff;font:inherit;color:#20332d}button{width:100%;min-height:48px;margin-top:22px;padding:12px 16px;border:1px solid #176b57;border-radius:9px;background:#176b57;color:#fff;font:inherit;font-weight:700;cursor:pointer}.errors{padding:14px;background:#fff1ef;color:#982d35;border:1px solid #f0d2cd;border-radius:10px}a{color:#176b57}
</style></head><body><main>
<div class="top"><a class="mahline-brand-link" href="{{ route('storefront.home',['locale'=>app()->getLocale()]) }}" aria-label="MAHLINE — accueil"><x-branding.logo height="52" /></a>@include('layouts.partials.language-select', ['id' => 'customer-auth-language', 'labelKey' => 'customer.language', 'options' => [
    'fr' => route('customer.register', ['locale' => 'fr']),
    'ar' => route('customer.register', ['locale' => 'ar']),
    'en' => route('customer.register', ['locale' => 'en']),
]])</div>
<h1>{{ __('customer.register_title') }}</h1><p>{{ __('customer.register_intro') }}</p>
@if($errors->any())<div class="errors" role="alert"><strong>{{ __('customer.check_fields') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ route('customer.register.store', ['locale' => app()->getLocale()]) }}">@csrf
<label for="first_name">{{ __('customer.first_name') }}</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" maxlength="100" autocomplete="given-name" required>
<label for="last_name">{{ __('customer.last_name') }}</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" maxlength="100" autocomplete="family-name" required>
<label for="email">{{ __('customer.email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" required dir="ltr">
<label for="telephone">{{ __('customer.telephone') }}</label><input id="telephone" type="tel" name="telephone" value="{{ old('telephone') }}" maxlength="30" autocomplete="tel" placeholder="+212 6..." required dir="ltr">
<label for="password">{{ __('customer.password') }}</label><input id="password" type="password" name="password" minlength="12" maxlength="128" autocomplete="new-password" required dir="ltr"><p>{{ __('customer.password_rule') }}</p>
<label for="password_confirmation">{{ __('customer.password_confirmation') }}</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="12" maxlength="128" autocomplete="new-password" required dir="ltr">
<button type="submit">{{ __('customer.register') }}</button></form>
<p>{{ __('customer.has_account') }} <a href="{{ route('customer.login', ['locale' => app()->getLocale()]) }}">{{ __('customer.login') }}</a></p>
</main>@include('identity.partials.password-enhancements')
</body></html>