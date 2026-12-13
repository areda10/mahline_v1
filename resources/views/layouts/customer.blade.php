<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('customer.dashboard')) — MAHLINE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body{margin:0;background:#f4f7f5;color:#20332d;font-family:Arial,sans-serif}
        header{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;padding:18px 24px;background:#153d34;color:#fff}
        header a{color:#fff;text-decoration:none}
        .brand{font-size:22px;font-weight:700;letter-spacing:.04em}
        nav{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
        nav form{margin:0}
        .customer-header-actions{display:flex;align-items:center;justify-content:flex-end;gap:18px;flex:1;min-width:0}
        .customer-profile-link{display:inline-flex;align-items:center;gap:8px}
        .customer-profile-avatar{width:30px;height:30px;border-radius:50%;object-fit:cover;vertical-align:middle}
        nav button{border:1px solid #d9e9e2;border-radius:6px;padding:8px 12px;background:transparent;color:#fff;cursor:pointer}
        main{max-width:1100px;margin:28px auto;padding:0 20px}
        .card{padding:22px;margin-bottom:18px;background:#fff;border:1px solid #e0e8e3;border-radius:10px}
        .muted{color:#65736e}
        .actions{display:flex;align-items:center;flex-wrap:wrap;gap:9px;margin-top:14px}
        .button{display:inline-block;padding:10px 14px;border:1px solid #176b57;border-radius:7px;background:#176b57;color:#fff;font-weight:700;text-decoration:none}
        .button:hover{background:#105342;text-decoration:none}
        .button-secondary{background:#fff;color:#176b57}
        .button-secondary:hover{background:#eef5f0}
        .alert{padding:12px 16px;border-radius:7px;margin-bottom:16px}
        .alert-success{background:#e4f5eb;color:#14532d}
        .alert-error{background:#fff0f0;color:#982d35}
        @media(max-width:650px){header{padding:14px}main{padding:0 12px;margin-top:18px}}
    </style>
    <style>

        html { overflow-x: hidden; }
        body { min-width: 320px; }
        header { min-width: 0; }
        .customer-header-actions { flex-wrap: wrap; }
        nav { min-width: 0; }
        main { width: min(100%, 1100px); }
        .card { min-width: 0; overflow-wrap: anywhere; }
        .table-wrap { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .table-wrap table { min-width: 600px; }
        img, video { max-width: 100%; }
        input, select, textarea { max-width: 100%; }
        @media (max-width: 768px) {
            header { align-items: flex-start; padding: 14px 16px; gap: 12px; }
            .customer-header-actions { justify-content: flex-start; gap: 12px; width: 100%; }
            nav { width: 100%; gap: 9px 13px; }
            nav a, nav button { min-height: 40px; display: inline-flex; align-items: center; }
            main { width: 100%; margin: 18px auto; padding: 0 14px; }
            .card { padding: 16px; }
            .actions { flex-wrap: wrap; }
            .button { min-height: 42px; }
        }
        @media (max-width: 480px) {
            header { padding: 12px; }
            .brand { font-size: 20px; }
            .customer-header-actions { gap: 8px; }
            nav { gap: 7px 10px; }
            nav a { font-size: 13px; }
            main { padding-inline: 10px; }
            .card { padding: 12px; border-radius: 8px; }
            h1 { font-size: 23px; line-height: 1.25; }
            h2 { font-size: 19px; }
            .actions > * { max-width: 100%; }
            .table-wrap { margin-inline: -2px; }
        }

    </style>

    <style>
        /* Responsive form controls for layouts without the global Vite stylesheet. */
        form, fieldset, .field, .form-field, .form-grid, .form-row { min-width: 0; max-width: 100%; }
        input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
        select, textarea { box-sizing: border-box; width: 100%; max-width: 100%; min-width: 0; }
        input:not([type="checkbox"]):not([type="radio"]), select, textarea { min-height: 42px; }
        textarea { min-height: 110px; resize: vertical; }
        input[type="checkbox"], input[type="radio"] { width: 18px; height: 18px; flex: 0 0 auto; accent-color: #176b57; }
        input[type="file"] { display: block; max-width: 100%; min-height: auto; padding: 8px; }
        .form-grid, .form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        @media (max-width: 640px) {
            .form-grid, .form-row { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
            select, textarea { min-height: 46px; font-size: 16px; }
            input[type="checkbox"], input[type="radio"] { width: 20px; height: 20px; }
            .form-actions, .form-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
            .form-actions button, .form-buttons button { min-height: 44px; }
        }
        @media (max-width: 380px) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
            select, textarea { padding-inline: 10px; }
        }
    </style>

    <style>
        /* Customer workspace: clearer hierarchy and touch-friendly mobile navigation. */
        :root{color-scheme:light}
        *{box-sizing:border-box}
        body{background:#f4f7f5;color:#20332d}
        header{box-shadow:0 3px 14px rgba(13,45,36,.12);gap:12px}
        .customer-header-actions{align-items:center;gap:14px}
        .customer-locale-select{min-height:38px;max-width:105px;padding:6px 9px;border:1px solid #d9e9e2;border-radius:8px;background:#153d34;color:#fff;font:inherit}
        html[dir=rtl] body{direction:rtl;text-align:start}
        html[dir=rtl] .customer-header-inner{direction:rtl}
        html[dir=rtl] .role-menu-dropdown{left:auto;right:0}
        .customer-header-actions nav{gap:5px 8px}
        .customer-header-actions nav>a{padding:9px 10px;border-radius:8px;font-size:14px}
        .customer-header-actions nav>a:hover{background:rgba(255,255,255,.12);text-decoration:none}
        main{width:min(calc(100% - 32px),1120px);margin:28px auto 48px}
        .card{border-radius:14px;box-shadow:0 3px 12px rgba(20,55,43,.035)}
        .customer-welcome{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;background:linear-gradient(120deg,#153d34,#23634f);color:#fff;border:0}
        .customer-welcome h1{color:#fff;margin:0 0 8px}
        .customer-welcome p{color:#e0eee7;margin:0}
        .customer-welcome .button{background:#fff;color:#15513f;border-color:#fff}
        .customer-section-title{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
        .customer-quick-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px}
        .customer-quick-card{display:flex;flex-direction:column;gap:8px;padding:17px;border:1px solid #e1e9e4;border-radius:11px;background:#fff}
        .customer-quick-card strong{color:#153d34}
        .customer-quick-card p{margin:0;color:#65736e;font-size:14px;line-height:1.45}
        .customer-profile-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px}
        .customer-profile-summary p{margin:0;padding:12px;border-radius:9px;background:#f7faf8;overflow-wrap:anywhere}
        .customer-header-actions nav form{display:inline-flex}
        .customer-header-actions nav button{min-height:40px}
        @media(max-width:768px){
            header{align-items:center}
            .customer-header-actions{display:flex;flex:0 0 auto;flex-wrap:nowrap;justify-content:flex-end;width:auto;max-width:100%;gap:8px;margin-left:auto}
            .customer-header-actions nav{display:flex;flex-wrap:nowrap;overflow-x:auto;width:100%;padding:3px 0 7px;gap:5px;-webkit-overflow-scrolling:touch}
            .customer-header-actions nav>a,.customer-header-actions nav button{white-space:nowrap;font-size:13px}
            main{width:calc(100% - 24px);margin:18px auto 32px;padding:0}
        }
        @media(max-width:480px){
            header{padding:12px}
            .customer-header-actions{gap:7px}
            .customer-header-actions nav{margin-inline:-2px}
            .customer-header-actions nav>a{padding:9px 8px}
            main{width:calc(100% - 20px)}
            .customer-welcome{padding:17px}
            .card{padding:15px}
            .customer-quick-grid{grid-template-columns:minmax(0,1fr)}
        }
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

    <style>
        /* Customer UI system: consistent spacing, hierarchy and responsive controls. */
        .customer-header-inner{width:min(calc(100% - 36px),1320px);margin-inline:auto}
        .customer-header-actions{flex:0 0 auto;margin-left:auto;white-space:nowrap}
        .customer-header-actions form{margin:0}
        .customer-nav{flex:1 1 100%;margin-top:2px}
        main{width:min(calc(100% - 36px),1120px);margin:26px auto 48px}
        main> :first-child{margin-top:0}
        main h1{font-size:clamp(24px,3vw,32px);line-height:1.2;letter-spacing:-.025em;color:#173f34;margin:0 0 10px}
        main h2{font-size:clamp(19px,2.2vw,24px);line-height:1.3;color:#173f34;margin:0 0 10px}
        main h3{font-size:17px;line-height:1.35;color:#214b3e}
        main p{line-height:1.6}
        main .card{padding:clamp(16px,2.4vw,26px);margin-bottom:18px;border:1px solid #e1e9e4;border-radius:15px;background:#fff;box-shadow:0 4px 16px rgba(22,60,47,.045)}
        main .card>h1,main .card>h2{margin-bottom:10px}
        main .muted{color:#687970}
        main :where(button,.button,input[type=submit]){display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:10px 15px;border-radius:9px;font-weight:650;line-height:1.35;text-align:center;cursor:pointer;transition:background .15s,border-color .15s,transform .15s}
        main button:not(.button-secondary):not(.button-danger),main .button:not(.button-secondary):not(.button-danger),main input[type=submit]{background:#176b57;border:1px solid #176b57;color:#fff}
        main :where(button,.button):hover{filter:brightness(.96);text-decoration:none}
        main .button-secondary{background:#fff;border:1px solid #cbdcd3;color:#176b57}
        main .button-danger{background:#fff4f2;border:1px solid #e9c5bf;color:#a33a30}
        main .actions{gap:10px;margin-top:16px}
        main .form-field,main .field,main label{min-width:0}
        main .form-field>label,main form>label{display:block;margin:0 0 7px;font-size:14px;font-weight:650;color:#29483d}
        main :where(input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=submit]),select,textarea){width:100%;min-height:44px;padding:10px 12px;border:1px solid #cbd8d1;border-radius:9px;background:#fff;color:#20332d;font:inherit}
        main textarea{min-height:110px;resize:vertical}
        main :where(input,select,textarea):focus{border-color:#43856d;outline:3px solid rgba(67,133,109,.14)}
        main .form-grid,main .form-row{gap:16px}
        main .alert{border-radius:10px;padding:14px 16px;margin-bottom:16px}
        main .status-pill{font-weight:650}
        main .empty-state{padding:clamp(24px,5vw,44px) 14px;border:1px dashed #d5e2da;border-radius:12px;background:#f9fbfa}
        main .customer-quick-card{min-height:130px;border-radius:13px;text-decoration:none;transition:transform .15s,box-shadow .15s,border-color .15s}
        main .customer-quick-card:hover,.customer-quick-card:focus-visible{transform:translateY(-2px);border-color:#b7d0c3;box-shadow:0 8px 22px rgba(20,65,48,.08);outline:3px solid rgba(23,107,87,.14);outline-offset:2px;text-decoration:none}
        main .customer-profile-summary{grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr))}
        main .customer-profile-summary p{border:1px solid #e7eee9;background:#f8fbf9;border-radius:11px}
        main .orders-toolbar{display:grid;grid-template-columns:minmax(180px,1.5fr) minmax(160px,1fr) auto auto;align-items:center;gap:10px}
        main .order-row{padding:18px 0}
        main .order-row .order-link{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 15px;border-radius:9px}
        main .suborder{border-color:#e2ebe5;border-radius:13px;background:#fcfdfc}
        main .profile-photo{padding:18px;margin:18px 0;border:1px solid #e4ece7;border-radius:13px;background:#fafcfb}
        main .profile-photo-preview img,main .profile-photo-placeholder{width:112px;height:112px;border-radius:50%;object-fit:cover;border:3px solid #e1ece5}
        main .address-card{padding:16px;margin:12px 0;border:1px solid #e1e9e4;border-radius:12px;background:#fff}
        main details>summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 0;color:#176b57;font-weight:650;cursor:pointer}
        main details[open]>summary{margin-bottom:12px}
        main .pagination-wrap,main .pagination{margin-top:18px}
        main .total-row{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:11px 0;border-bottom:1px solid #edf2ee}
        main .total-row:last-child{border-bottom:0}
        main .total-row>*{min-width:0}
        main .order-heading{align-items:center}
        main .order-heading>div{min-width:0}
        main .order-progress{max-width:100%}
        main form:has(> .form-field){display:grid;gap:12px}
        main form:has(> .form-field) .form-field{display:grid;gap:6px}
        main form:has(> .form-field) button{justify-self:start}
        main .address-card form{margin-top:10px}
        main .address-card form button{max-width:100%}
        main .customer-profile-summary strong{display:inline-block;margin-bottom:3px;color:#63776c;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
        main .customer-welcome{padding:clamp(20px,3vw,32px)}
        main .customer-welcome h1{margin-bottom:9px}
        main .customer-welcome .button{flex:0 0 auto}
        @media(max-width:520px){
          main .total-row{align-items:flex-start;gap:8px}
          main .order-heading{align-items:flex-start}
          main form:has(> .form-field) button{justify-self:stretch;width:100%}
          main .customer-welcome{align-items:stretch}
          main .customer-welcome .button{width:100%}
        }

        @media(min-width:1024px){.customer-header-inner{display:flex;align-items:center;flex-wrap:wrap}.customer-header-actions{order:2}.customer-nav{order:3}}
        @media(max-width:768px){
          .customer-header-inner{width:calc(100% - 28px);display:flex;align-items:center;flex-wrap:wrap}
          .customer-header-actions{order:2;flex:0 0 auto;justify-content:flex-end;margin-left:auto}
          .customer-nav{order:3;flex:1 1 100%;margin-top:0}
          main{width:calc(100% - 28px);margin:18px auto 32px}
          main .orders-toolbar{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
          main .orders-toolbar input{grid-column:1/-1}
          main .orders-toolbar button,main .orders-toolbar>a{width:100%;min-width:0}
          main .order-row{align-items:flex-start}
        }
        @media(max-width:520px){
          .customer-header-inner{width:calc(100% - 24px)}
          .customer-header-actions{gap:7px}
          main{width:calc(100% - 20px)}
          main .card{padding:15px;border-radius:12px}
          main .actions{display:grid;grid-template-columns:minmax(0,1fr);gap:9px}
          main .actions>*{width:100%;max-width:100%}
          main .orders-toolbar{grid-template-columns:minmax(0,1fr)}
          main .orders-toolbar input{grid-column:auto}
          main .order-row{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}
          main .order-meta{gap:7px 12px}
          main .order-link{width:100%}
          main .suborder-head,main .item-row,main .total-row{align-items:flex-start}
          main .profile-photo{padding:14px}
          main .address-card{padding:13px}
          main .form-actions,main .form-buttons{display:grid;grid-template-columns:minmax(0,1fr)}
        }
    </style>
    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body>
@php($customerAvatar = auth()->user()?->profileImage)
<header class="customer-header"><div class="customer-header-inner role-header">
    <a class="brand role-header-brand mahline-brand-link" href="{{ route('customer.dashboard') }}" aria-label="MAHLINE — espace client"><x-branding.logo height="42" /></a>
    <div class="customer-header-actions role-header-actions">@include('layouts.partials.language-select', ['id' => 'customer-locale', 'labelKey' => 'customer.language', 'preferenceAction' => route('customer.profile.locale.update'), 'dark' => true])@include('notifications._bell')<form method="POST" action="{{ route('customer.logout') }}">@csrf<button class="role-logout" type="submit">{{ __('customer.logout') }}</button></form></div>
    <nav class="customer-nav role-menu" aria-label="{{ __('customer.dashboard') }}"><a class="role-menu-home" href="{{ route('customer.dashboard') }}">{{ __('customer.dashboard') }}</a><details class="role-menu-group"><summary>{{ __('customer.purchases') }}</summary><div class="role-menu-dropdown"><a href="{{ route('storefront.products.index', ['locale' => app()->getLocale()]) }}">{{ __('storefront.shop') }}</a><a href="{{ route('sales.cart.page', ['locale' => app()->getLocale()]) }}">{{ __('customer.my_cart') }}</a><a href="{{ route('customer.orders.index') }}">{{ __('customer.my_orders') }}</a></div></details><details class="role-menu-group"><summary>{{ __('customer.finance') }}</summary><div class="role-menu-dropdown"><a href="{{ route('customer.finance.invoices.index') }}">{{ __('customer.invoices') }}</a><a href="{{ route('customer.finance.receipts.index') }}">{{ __('customer.receipts') }}</a></div></details><details class="role-menu-group"><summary>{{ __('customer.my_account') }}</summary><div class="role-menu-dropdown"><a href="{{ route('customer.profile.edit') }}">{{ __('customer.profile_addresses') }}</a><a href="{{ route('customer.security.password.edit') }}">{{ __('customer.security_label') }}</a><a href="{{ route('customer.security.devices.index') }}">{{ __('customer.devices') }}</a></div></details></nav>
</div></header>
<main>
    @include('layouts.partials.breadcrumb')
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error" role="alert">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
@include('identity.security.session-warning')
@include('identity.partials.password-enhancements')
</body>
</html>
