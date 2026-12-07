<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'MAHLINE Root') — MAHLINE</title>

    <style>
        :root {
            font-family: Arial, sans-serif;
            color: #202b36;
            background: #f4f6f8;
        }

        * { box-sizing: border-box; }
        body { margin: 0; }
        a { color: #176b57; text-decoration: none; }
        a:hover { text-decoration: underline; }

        .topbar {
            background: #153d34;
            color: #fff;
            padding: 16px 24px;
        }

        .topbar a { color: #fff; }.root-brand-context{margin-left:8px;font-size:11px;font-weight:800;letter-spacing:.12em;color:#f2dfb0}
        .topbar-inner { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .logout-form { margin: 0; }
        .logout-button { border: 1px solid rgba(255,255,255,.55); border-radius: 6px; padding: 8px 12px; background: transparent; color: #fff; cursor: pointer; font: inherit; }
        .logout-button:hover { background: rgba(255,255,255,.12); }
        .locale-preference-form{margin:0;display:inline-flex;align-items:center}
        .locale-preference-form select{min-height:38px;max-width:100px;padding:6px 9px;background:#153d34;color:#fff;border:1px solid rgba(255,255,255,.55);border-radius:7px}
        html[dir=rtl] body{direction:rtl;text-align:start}
        html[dir=rtl] .root-nav-menu{left:auto;right:0}
        html[dir=rtl] .root-nav-group>summary::after{margin-left:0;margin-right:8px}
        .brand { font-size: 22px; font-weight: bold; }
        .nav { display: flex; flex-wrap: wrap; gap: 18px; margin-top: 12px; }
        .container { max-width: 1200px; margin: 28px auto; padding: 0 20px; }
        .card { background: #fff; border: 1px solid #e0e6e9; border-radius: 10px; padding: 22px; margin-bottom: 20px; }
        .page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 27px; }
        h2 { font-size: 19px; }
        .muted { color: #65737e; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .button { display: inline-block; border: 0; border-radius: 6px; padding: 10px 14px; background: #176b57; color: white; cursor: pointer; font-size: 14px; }
        .button:hover { background: #105342; text-decoration: none; }
        .button-secondary { background: #e8efec; color: #153d34; }
        .button-secondary:hover { background: #dbe7e2; }
        .button-danger { background: #a83232; color: #fff; }
        .button-danger:hover { background: #872626; }
        .button-small { padding: 7px 10px; font-size: 13px; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .field, .form-grid label { display: flex; flex-direction: column; gap: 7px; font-weight: 600; }
        input, select, textarea { width: 100%; min-width: 0; border: 1px solid #cbd5da; border-radius: 6px; padding: 10px 11px; background: #fff; color: #202b36; font: inherit; font-weight: 400; }
        input:focus, select:focus, textarea:focus { outline: 2px solid #176b57; outline-offset: 1px; border-color: #176b57; }
        .error { color: #9b1c1c; margin: 8px 0; }
        .pagination { margin-top: 18px; }
        .pagination nav { display: flex; justify-content: space-between; gap: 12px; }
        .inline-form { display: inline-flex; }
        dl { display: grid; grid-template-columns: minmax(120px, 180px) 1fr; gap: 10px 18px; margin: 0 0 20px; }
        dt { font-weight: 700; }
        dd { margin: 0; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #e5eaed; vertical-align: top; }
        th { background: #f7f9fa; font-size: 13px; }
        .badge { display: inline-block; border-radius: 20px; padding: 4px 9px; background: #e8efec; font-size: 12px; }
        .badge-inactive { background: #fbe8e8; color: #8b2020; }
        .empty { text-align: center; padding: 28px; color: #65737e; }
        .alert { border-radius: 6px; padding: 12px 16px; margin-bottom: 16px; }
        .alert-success { background: #e4f5eb; color: #14532d; }
        .alert-error { background: #fff0f0; color: #9b1c1c; }
        .footer { padding: 24px; color: #65737e; text-align: center; font-size: 13px; }

        @media (max-width: 650px) {
            .container { padding: 0 12px; margin-top: 18px; }
            .card { padding: 15px; }
            .form-grid { grid-template-columns: 1fr; }
            dl { grid-template-columns: 1fr; gap: 5px; }
            dd { margin-bottom: 10px; }
            th, td { padding: 9px; }
        }
    </style>

    <style>

        html { overflow-x: hidden; }
        body { min-width: 320px; }
        .container { width: min(100%, 1200px); }
        .topbar { padding: 16px clamp(12px, 3vw, 24px); }
        .nav { align-items: center; row-gap: 10px; }
        .nav a, .logout-button { min-height: 38px; display: inline-flex; align-items: center; }
        .table-wrap { max-width: 100%; -webkit-overflow-scrolling: touch; }
        .table-wrap table { min-width: 640px; }
        img, video { max-width: 100%; }
        @media (max-width: 768px) {
            .card > table {
                display: block;
                width: 100%;
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .card > table th, .card > table td { white-space: normal; }

            .topbar { padding: 14px 12px; }
            .topbar-inner { align-items: center; }
            .brand { font-size: 20px; }
            .nav { gap: 8px 12px; }
            .container { width: 100%; margin: 18px auto; padding: 0 12px; }
            .page-header { align-items: flex-start; }
            h1 { font-size: clamp(21px, 5vw, 26px); }
            .card { padding: 15px; overflow-wrap: anywhere; }
            .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .actions { gap: 8px; }
            .button { min-height: 42px; }
            th, td { padding: 9px; }
            dl { grid-template-columns: minmax(100px, 130px) minmax(0, 1fr); }
        }
        @media (max-width: 520px) {
            .topbar-inner { align-items: flex-start; }
            .topbar-inner > * { max-width: 100%; }
            .nav { gap: 7px 10px; }
            .nav a { font-size: 13px; }
            .container { padding-inline: 10px; }
            .card { padding: 12px; border-radius: 8px; }
            .form-grid { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            dl { grid-template-columns: minmax(0, 1fr); gap: 4px; }
            dd { margin-bottom: 9px; overflow-wrap: anywhere; }
            .page-header { gap: 10px; }
            .actions > * { max-width: 100%; }
            .pagination nav { flex-wrap: wrap; }
            .footer { padding: 18px 12px; }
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
        /* Navigation et contenus administrateur Root : adaptation tactile sans retirer de liens. */
        .topbar-inner,.nav,.container,.card,.page-header,.actions,.form-grid,.table-wrap{min-width:0;max-width:100%}
        .topbar-inner{gap:12px}
        .nav{align-items:center;scrollbar-width:thin;-webkit-overflow-scrolling:touch}
        .nav a,.logout-button{min-height:42px}
        .button,.logout-button{max-width:100%;overflow-wrap:anywhere}
        input,select,textarea,button{max-width:100%}
        table{max-width:100%}
        @media(max-width:768px){
            .topbar-inner{align-items:flex-start;flex-direction:column}
            .topbar-inner>.brand{max-width:100%}
            .nav{width:100%;flex-wrap:nowrap;overflow-x:auto;overflow-y:hidden;padding:3px 0 8px;gap:7px 10px}
            .nav a{flex:0 0 auto;white-space:nowrap;padding:8px 10px}
            .topbar-inner .mahline-notification{align-self:flex-end}
            .page-header{align-items:flex-start}
            .actions{gap:8px}
            .actions>*{flex:0 1 auto}
            .table-wrap{margin-inline:-2px}
        }
        @media(max-width:520px){
            .topbar{padding:12px}
            .container{padding-inline:10px}
            .card{padding:13px}
            h1{font-size:clamp(21px,6vw,26px);line-height:1.25}
            h2{font-size:18px}
            .button,.logout-button{min-height:44px}
            .pagination nav{flex-wrap:wrap}
        }
    </style>
    <style>
        /* Menus Root regroupés : navigation courte, dropdown clavier/tactile. */
        .root-nav{display:flex;align-items:center;gap:10px 14px}
        .root-nav-home,.root-nav-group>summary{min-height:40px;display:inline-flex;align-items:center;padding:8px 11px;border-radius:7px;font-size:15px;cursor:pointer;white-space:nowrap;list-style:none}
        .root-nav-group>summary::-webkit-details-marker{display:none}
        .root-nav-group>summary::after{content:'⌄';margin-left:8px;font-size:13px;opacity:.8}
        .root-nav-home:hover,.root-nav-group>summary:hover,.root-nav-group[open]>summary{background:rgba(255,255,255,.12);text-decoration:none}
        .root-nav-group{position:relative}
        .root-nav-menu{position:absolute;z-index:100;top:calc(100% + 5px);left:0;display:grid;min-width:205px;padding:7px;background:#fff;border:1px solid #dce5e0;border-radius:9px;box-shadow:0 12px 28px rgba(0,0,0,.2)}
        .root-nav-menu a{display:flex;align-items:center;min-height:40px;padding:9px 11px;border-radius:6px;color:#173d34!important;white-space:normal}
        .root-nav-menu a:hover,.root-nav-menu a:focus-visible{background:#edf5f1;text-decoration:none}
        @media(max-width:768px){
            .root-nav{flex-wrap:wrap;overflow:visible}
            .root-nav-group{position:relative}
            .root-nav-menu{left:0;max-width:calc(100vw - 24px)}
        }
        @media(max-width:520px){
            .root-nav{gap:5px}
            .root-nav-home,.root-nav-group>summary{font-size:14px;padding:7px 9px}
            .root-nav-group[open] .root-nav-menu{position:static;margin:3px 0 8px;width:min(100%,320px);box-shadow:none}
        }
    </style>
    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <a class="mahline-brand-link" href="{{ route('root.backoffice.dashboard') }}" aria-label="MAHLINE Root"><x-branding.logo height="42" /><span class="root-brand-context">ROOT</span></a>
        </div>
        @auth
            @include('layouts.partials.language-select', ['id' => 'internal-locale', 'labelKey' => 'navigation.language', 'preferenceAction' => route('preferences.locale.update'), 'dark' => true])
            @include('notifications._bell')
            <form class="logout-form" method="POST" action="{{ route('authentication.logout') }}">
                @csrf
                <button class="logout-button" type="submit">{{ __('navigation.logout') }}</button>
            </form>
        @endauth
    </div>

    @auth
        @if(auth()->user()->hasRole('super_admin_root'))
            <nav class="nav root-nav" aria-label="{{ __('navigation.root_navigation') }}">
                <a class="root-nav-home" href="{{ route('root.backoffice.dashboard') }}">{{ __('navigation.dashboard') }}</a>

                <details class="root-nav-group">
                    <summary>{{ __('navigation.management') }}</summary>
                    <div class="root-nav-menu">
                        <a href="{{ route('root.backoffice.categories.index') }}">{{ __('navigation.global_categories') }}</a>
                        <a href="{{ route('root.backoffice.cooperatives.index') }}">Coopératives</a>
                        <a href="{{ route('root.backoffice.cooperative-publications.index') }}">{{ __('navigation.cooperative_publications') }}</a>
                        <a href="{{ route('root.backoffice.users.index') }}">Utilisateurs</a>
                        <a href="{{ route('root.backoffice.users.index', ['role' => 'super_admin']) }}">Affectations des super administrateurs</a>
                    </div>
                </details>

                <details class="root-nav-group">
                    <summary>{{ __('navigation.activity') }}</summary>
                    <div class="root-nav-menu">
                        <a href="{{ route('backoffice.inventory.index') }}">{{ __('navigation.inventory') }}</a>
                        <a href="{{ route('root.backoffice.orders.cooperative.index') }}">{{ __('navigation.all_orders') }}</a>
                        <a href="{{ route('root.backoffice.orders.cooperative.index', ['status' => 'awaiting_cooperative']) }}">{{ __('navigation.orders_to_validate') }}</a>
                    </div>
                </details>

                <details class="root-nav-group">
                    <summary>{{ __('navigation.finance_delivery') }}</summary>
                    <div class="root-nav-menu">
                        <a href="{{ route('backoffice.finance.invoices.index') }}">{{ __('navigation.invoices') }}</a>
                        <a href="{{ route('root.backoffice.cod-receipts.index') }}">{{ __('navigation.cod_collections') }}</a>
                        <a href="{{ route('root.backoffice.delivery-missions.index') }}">{{ __('navigation.delivery_tracking') }}</a>
                        <a href="{{ route('root.backoffice.delivery-carrier.create') }}">{{ __('navigation.delivery_company') }}</a>
                    </div>
                </details>

                <details class="root-nav-group">
                    <summary>Sécurité des accès</summary>
                    <div class="root-nav-menu">
                        <a href="{{ route('root.backoffice.security.sessions.index') }}">{{ __('navigation.sessions') }}</a>
                        <a href="{{ route('root.backoffice.security.devices.index') }}">{{ __('navigation.trusted_devices') }}</a>
                        <a href="{{ route('root.backoffice.security.api-tokens.index') }}">{{ __('navigation.api_tokens') }}</a>
                        <a href="{{ route('root.backoffice.security.authentication-lockouts.index') }}">{{ __('navigation.unlock_access') }}</a>
                    </div>
                </details>

                <details class="root-nav-group">
                    <summary>{{ __('navigation.my_account') }}</summary>
                    <div class="root-nav-menu">
                        <a href="{{ route('root.backoffice.profile.address.edit') }}">{{ __('navigation.my_address') }}</a>
                        <a href="{{ route('security.password.edit') }}">{{ __('navigation.password') }}</a>
                    </div>
                </details>
            </nav>
        @endif
    @endauth
</header>

<main class="container">
    @if(session('success'))
        <div class="alert alert-success" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    {{ __('navigation.central_admin_footer') }}
</footer>
@include('identity.security.session-warning')
@stack('scripts')
</body>
</html>