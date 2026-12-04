<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mon espace coopérative') — MAHLINE</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#20332d;background:#f4f7f5;font-synthesis:none}
        *{box-sizing:border-box}
        body{margin:0;min-width:320px}
        a{color:#176b57;text-decoration:none}
        a:hover{text-decoration:underline}
        .user-shell{min-height:100vh}
        .user-topbar{background:#153d34;color:#fff;padding:14px clamp(14px,3vw,32px);box-shadow:0 3px 14px rgba(13,45,36,.12)}
        .user-topbar-inner{max-width:1320px;margin:auto;display:flex;align-items:center;gap:22px;flex-wrap:wrap}
        .user-brand{font-size:22px;font-weight:800;letter-spacing:.04em;color:#fff;white-space:nowrap}
        .user-nav{display:flex;align-items:center;gap:6px;flex:1;flex-wrap:wrap}
        .user-nav a{color:#edf7f2;padding:9px 11px;border-radius:8px;font-size:14px}
        .user-nav a:hover,.user-nav a[aria-current=page]{background:rgba(255,255,255,.13);text-decoration:none}
        .user-account{display:flex;align-items:center;gap:10px;margin-left:auto}
        .user-account select{max-width:100px;min-height:38px;padding:6px 9px;background:#153d34;color:#fff;border:1px solid rgba(255,255,255,.55);border-radius:7px}
        html[dir=rtl] body{direction:rtl;text-align:start}
        html[dir=rtl] .role-menu-dropdown{left:auto;right:0}
        html[dir=rtl] .role-menu-group>summary:after{margin-left:0;margin-right:8px}
        .user-avatar{width:34px;height:34px;border-radius:50%;object-fit:cover;background:#e4eee8;color:#153d34;display:inline-flex;align-items:center;justify-content:center;font-weight:800}
        .user-profile{display:inline-flex;align-items:center;gap:8px;color:#fff}
        .user-logout{border:1px solid rgba(255,255,255,.5);border-radius:8px;padding:9px 12px;background:transparent;color:#fff;font:inherit;cursor:pointer;min-height:40px}
        .user-main{width:min(100% - 32px,1200px);margin:28px auto 48px}
        .user-main h1{font-size:clamp(23px,3vw,32px);line-height:1.2;margin:0 0 8px;color:#173d33}
        .user-main h2{font-size:19px;margin:0 0 12px;color:#20332d}
        .user-main p{line-height:1.55}
        .muted{color:#65736e}
        .card{background:#fff;border:1px solid #e1e9e4;border-radius:14px;padding:22px;margin:0 0 18px;min-width:0;box-shadow:0 3px 12px rgba(20,55,43,.035)}
        .page-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
        .actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin-top:14px}
        .button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:10px 15px;border:1px solid #176b57;border-radius:9px;background:#176b57;color:#fff;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none}
        .button:hover{background:#105342;text-decoration:none}
        .button-secondary{background:#fff;color:#176b57}
        .button-secondary:hover{background:#eef5f0}
        .button-danger{background:#a52c36;border-color:#a52c36;color:#fff}
        .dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:14px}
        .dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0}
        .dashboard-card strong{font-size:19px;color:#153d34;overflow-wrap:anywhere}
        .dashboard-card small{color:#65736e;line-height:1.45}
        .alert{padding:13px 16px;border-radius:9px;margin-bottom:16px}
        .alert-success{background:#e4f5eb;color:#14532d}
        .alert-error{background:#fff0f0;color:#982d35}
        .table-wrap{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
        table{width:100%;border-collapse:collapse;min-width:600px}
        th,td{text-align:left;padding:12px;border-bottom:1px solid #e8eeea;vertical-align:top}
        th{font-size:13px;color:#53645d;background:#f7faf8}
        .badge{display:inline-flex;align-items:center;padding:5px 9px;border-radius:20px;background:#edf3ef;color:#25483b;font-size:12px}
        .empty{text-align:center;padding:30px 14px;color:#65736e}
        .field{margin-bottom:15px}
        label{display:block;font-weight:650;margin-bottom:7px}
        input:not([type=checkbox]):not([type=radio]),select,textarea{display:block;width:100%;max-width:100%;min-width:0;min-height:44px;padding:10px 12px;border:1px solid #bdcbc3;border-radius:8px;background:#fff;font:inherit}
        textarea{min-height:110px;resize:vertical}
        input[type=checkbox],input[type=radio]{width:18px;height:18px;accent-color:#176b57}
        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .error{color:#a52c36;font-size:13px}
        .footer{text-align:center;color:#788780;font-size:13px;padding:0 16px 24px}
        .mahline-notification{color:#fff}
        @media(max-width:820px){.user-topbar-inner{gap:12px}.user-account{margin-left:0}.user-nav{order:3;flex-basis:100%;overflow-x:auto;flex-wrap:nowrap;padding-bottom:2px}.user-nav a{white-space:nowrap}.user-main{margin-top:20px}}
        @media(max-width:600px){.user-topbar{padding:12px}.user-topbar-inner{gap:10px}.user-brand{font-size:20px}.user-account{margin-left:auto}.user-account .user-profile span:last-child{display:none}.user-nav{gap:3px}.user-nav a{font-size:13px;padding:9px}.user-main{width:calc(100% - 20px);margin:16px auto 32px}.card{padding:15px;border-radius:11px}.form-grid{grid-template-columns:minmax(0,1fr);gap:10px}.button{min-height:44px}.actions>*{max-width:100%}.page-header{gap:9px}}
    </style>
    
    <style>
      /* Navigation role alignée sur le modèle Root : menus regroupés et actions de compte à droite. */
      .role-header{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
      .role-header-brand{font-size:22px;font-weight:800;white-space:nowrap}
      .role-header-actions{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-left:auto}
      .role-logout{min-height:42px;padding:8px 13px;border:1px solid rgba(255,255,255,.55);border-radius:8px;background:transparent;color:#fff;font:inherit;cursor:pointer}
      .role-logout:hover{background:rgba(255,255,255,.12)}
      .role-menu{display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap;margin-top:12px}
      .role-menu-home,.role-menu-group>summary{display:inline-flex;align-items:center;min-height:40px;padding:8px 11px;border-radius:7px;color:#fff;cursor:pointer;list-style:none;white-space:nowrap}
      .role-menu-group>summary::-webkit-details-marker{display:none}
      .role-menu-group>summary:after{content:'⌄';margin-left:8px;font-size:12px;opacity:.8}
      .role-menu-home:hover,.role-menu-group>summary:hover,.role-menu-group[open]>summary{background:rgba(255,255,255,.13);text-decoration:none}
      .role-menu-group{position:relative}
      .role-menu-dropdown{position:absolute;z-index:100;top:calc(100% + 5px);left:0;display:grid;min-width:210px;max-width:calc(100vw - 24px);padding:7px;background:#fff;border:1px solid #dce5e0;border-radius:9px;box-shadow:0 12px 28px rgba(0,0,0,.2)}
      .role-menu-dropdown a{display:flex;align-items:center;min-height:40px;padding:9px 11px;border-radius:6px;color:#173d34!important;white-space:normal}
      .role-menu-dropdown a:hover,.role-menu-dropdown a:focus-visible{background:#edf5f1;text-decoration:none}
      @media(max-width:768px){.role-header{align-items:flex-start}.role-header-actions{margin-left:auto}.role-menu{flex-wrap:nowrap;overflow-x:auto;overflow-y:visible;padding:3px 0 8px;scrollbar-width:thin;-webkit-overflow-scrolling:touch}.role-menu-group{flex:0 0 auto}.role-menu-dropdown{max-width:calc(100vw - 24px)}}
      @media(max-width:520px){.role-header-brand{font-size:20px}.role-header-actions{gap:7px}.role-logout{min-height:44px;padding:7px 10px;font-size:13px}.role-menu{gap:5px}.role-menu-home,.role-menu-group>summary{font-size:13px;padding:7px 9px}.role-menu-group[open] .role-menu-dropdown{position:static;margin:3px 0 8px;width:min(100%,320px);box-shadow:none}}
    </style>

    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body>
<div class="user-shell">
<header class="user-topbar"><div class="user-topbar-inner role-header">
    <a class="user-brand role-header-brand" href="{{ route('user.dashboard') }}">MAHLINE</a>
    @php($currentUser = auth()->user())
    <div class="user-account role-header-actions"><form method="POST" action="{{ route('preferences.locale.update') }}">@csrf @method('PATCH')<label class="sr-only" for="internal-locale">{{ __('navigation.language') }}</label><select id="internal-locale" name="locale" onchange="this.form.submit()" aria-label="{{ __('navigation.language') }}"><option value="fr" @selected(app()->getLocale() === 'fr')>FR</option><option value="ar" @selected(app()->getLocale() === 'ar')>العربية</option><option value="en" @selected(app()->getLocale() === 'en')>EN</option></select></form>@include('notifications._bell')<form method="POST" action="{{ route('authentication.logout') }}">@csrf<button class="user-logout role-logout" type="submit">{{ __('navigation.logout') }}</button></form></div>
    <nav class="user-nav role-menu" aria-label="{{ __('navigation.staff_space') }}"><a class="role-menu-home" href="{{ route('user.dashboard') }}">{{ __('navigation.dashboard') }}</a><details class="role-menu-group"><summary>{{ __('navigation.staff_activity') }}</summary><div class="role-menu-dropdown"><a href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('navigation.preparation_orders') }}</a><a href="{{ route('backoffice.inventory.index') }}">{{ __('navigation.stock') }}</a></div></details><details class="role-menu-group"><summary>{{ __('navigation.my_account') }}</summary><div class="role-menu-dropdown"><a href="{{ route('backoffice.profile.edit') }}">{{ __('navigation.staff_profile') }}</a><a href="{{ route('security.password.edit') }}">{{ __('navigation.carrier_security') }}</a></div></details></nav>
</div></header>
<main class="user-main">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif
    @yield('content')
</main>
<footer class="footer">{{ __('navigation.staff_footer') }}</footer>
</div>
@include('identity.security.session-warning')
@stack('scripts')
</body>
</html>
