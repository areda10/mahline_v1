<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('user.layout_title')) — MAHLINE</title>
    <style>
        :root {
            color-scheme: light;
            --user-ink: #172b45;
            --user-muted: #718096;
            --user-blue: #245b9e;
            --user-blue-dark: #17477f;
            --user-bg: #f4f6f9;
            --user-line: #e5eaf0;
            --user-sidebar: #fff;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--user-ink);
            background: var(--user-bg);
            font-synthesis: none;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-width: 320px; background: var(--user-bg); }
        a { color: var(--user-blue); text-decoration: none; }
        a:hover { text-decoration: none; }
        button, input, select { font: inherit; }
        .user-shell { min-height: 100vh; }
        .user-sidebar {
            position: fixed; inset: 0 auto 0 0; z-index: 30; display: flex; flex-direction: column;
            width: 248px; padding: 20px 14px; overflow-y: auto; background: var(--user-sidebar);
            border-right: 1px solid var(--user-line);
        }
        .user-brand { display: flex; flex-direction: column; align-items: flex-start; gap: 5px; min-height: 48px; padding: 0 8px 18px; color: var(--user-ink); }
        .user-brand-logo { width: 190px; max-width: 100%; height: auto; }
        .user-brand-name { display: none; }
        .user-brand-caption { display: block; margin-top: 4px; color: var(--user-muted); font-size: 10px; font-weight: 650; letter-spacing: .09em; text-transform: uppercase; }
        .user-sidebar-label { margin: 17px 10px 8px; color: #9aa5b4; font-size: 10px; font-weight: 800; letter-spacing: .11em; text-transform: uppercase; }
        .user-side-nav { display: grid; gap: 4px; }
        .user-side-nav a { display: flex; align-items: center; gap: 11px; min-height: 43px; padding: 10px 12px; border-radius: 9px; color: #526176; font-size: 13px; font-weight: 620; transition: background .15s ease,color .15s ease; }
        .user-side-nav a:hover { color: var(--user-blue); background: #f1f5fa; }
        .user-side-nav a[aria-current="page"] { color: #fff; background: var(--user-blue); box-shadow: 0 4px 10px rgba(36,91,158,.18); }
        .user-side-icon { display: inline-grid; place-items: center; width: 20px; flex: 0 0 20px; font-size: 16px; }
        .user-sidebar-bottom { margin-top: auto; padding-top: 18px; }
        .user-account-card { display: flex; align-items: center; gap: 10px; padding: 12px 9px; border-top: 1px solid var(--user-line); }
        .user-avatar { display: grid; place-items: center; width: 36px; height: 36px; flex: 0 0 36px; overflow: hidden; border-radius: 50%; color: #fff; background: #7189a8; font-size: 13px; font-weight: 800; object-fit: cover; }
        .user-account-name { overflow: hidden; color: var(--user-ink); font-size: 12px; font-weight: 750; text-overflow: ellipsis; white-space: nowrap; }
        .user-account-role { margin-top: 3px; color: var(--user-muted); font-size: 11px; }
        .user-main-shell { min-height: 100vh; margin-left: 248px; }
        .user-topbar { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 62px; padding: 10px 28px; background: rgba(255,255,255,.96); border-bottom: 1px solid var(--user-line); backdrop-filter: blur(10px); }
        .user-topbar-left { display: flex; align-items: center; gap: 12px; color: var(--user-muted); font-size: 12px; }
        .user-topbar-left strong { color: var(--user-ink); font-size: 13px; }
        .user-topbar-actions { display: flex; align-items: center; gap: 12px; }
        .user-topbar-actions select { min-height: 36px; padding: 6px 9px; border: 1px solid var(--user-line); border-radius: 8px; background: #fff; color: var(--user-ink); font-size: 12px; }
        .user-topbar-actions .mahline-notification { color: var(--user-ink); }
        .user-logout { min-height: 36px; padding: 7px 11px; border: 1px solid var(--user-line); border-radius: 8px; background: #fff; color: #526176; font-size: 12px; font-weight: 650; cursor: pointer; }
        .user-logout:hover { border-color: #c7d4e3; background: #f7f9fc; }
        .user-main { width: min(100% - 56px, 1500px); margin: 28px auto 44px; }
        .user-main h1 { margin: 0; color: var(--user-ink); font-size: clamp(23px,2.4vw,30px); line-height: 1.2; letter-spacing: -.035em; }
        .user-main h2 { margin: 0 0 13px; color: var(--user-ink); font-size: 16px; letter-spacing: -.015em; }
        .user-main p { line-height: 1.55; }
        .muted { color: var(--user-muted); }
        .page-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
        .page-header p { margin: 7px 0 0; color: var(--user-muted); font-size: 13px; }
        .button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 40px; padding: 9px 14px; border: 1px solid var(--user-blue); border-radius: 8px; background: var(--user-blue); color: #fff; font-size: 13px; font-weight: 700; cursor: pointer; }
        .button:hover { background: var(--user-blue-dark); border-color: var(--user-blue-dark); }
        .button-secondary { border-color: var(--user-line); background: #fff; color: #40536c; }
        .button-secondary:hover { background: #f5f8fb; border-color: #cbd6e3; }
        .button-danger { border-color: #b83d4a; background: #b83d4a; color: #fff; }
        .dashboard-grid { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 14px; margin-bottom: 20px; }
        .dashboard-card { position: relative; min-width: 0; padding: 17px 18px; overflow: hidden; border: 1px solid var(--user-line); border-radius: 11px; background: #fff; box-shadow: 0 2px 6px rgba(25,45,70,.045); }
        .dashboard-card-label { display: flex; align-items: center; gap: 7px; color: #7b8797; font-size: 10px; font-weight: 800; letter-spacing: .075em; text-transform: uppercase; }
        .dashboard-card-value { display: block; margin-top: 12px; overflow-wrap: anywhere; color: var(--user-ink); font-size: clamp(17px,1.7vw,23px); font-weight: 800; letter-spacing: -.035em; }
        .dashboard-card-note { display: block; margin-top: 7px; color: var(--user-muted); font-size: 11px; line-height: 1.4; }
        .dashboard-card-primary { border-color: var(--user-blue); background: var(--user-blue); }
        .dashboard-card-primary .dashboard-card-label,.dashboard-card-primary .dashboard-card-value,.dashboard-card-primary .dashboard-card-note { color: #fff; }
        .user-content-grid { display: grid; grid-template-columns: minmax(0,1.7fr) minmax(260px,1fr); gap: 18px; align-items: start; }
        .user-panel { min-width: 0; margin-bottom: 18px; overflow: hidden; border: 1px solid var(--user-line); border-radius: 11px; background: #fff; box-shadow: 0 2px 6px rgba(25,45,70,.035); }
        .user-panel-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 18px; border-bottom: 1px solid var(--user-line); }
        .user-panel-heading h2 { margin: 0; }
        .user-panel-body { padding: 17px 18px; }
        .user-quick-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 11px; }
        .user-quick-link { display: flex; align-items: center; gap: 12px; min-height: 72px; padding: 13px; border: 1px solid var(--user-line); border-radius: 9px; color: var(--user-ink); background: #fff; }
        .user-quick-link:hover { border-color: #b7cbe1; background: #f8fbff; }
        .user-quick-icon { display: grid; place-items: center; width: 38px; height: 38px; flex: 0 0 38px; border-radius: 9px; background: #edf4fc; color: var(--user-blue); font-size: 17px; }
        .user-quick-title { display: block; font-size: 12px; font-weight: 750; }
        .user-quick-note { display: block; margin-top: 4px; color: var(--user-muted); font-size: 10px; line-height: 1.35; }
        .user-info-row { display: flex; justify-content: space-between; gap: 12px; padding: 11px 0; border-bottom: 1px solid #edf0f4; font-size: 12px; }
        .user-info-row:last-child { border-bottom: 0; }
        .user-info-row span:first-child { color: var(--user-muted); }
        .user-info-row strong { text-align: right; overflow-wrap: anywhere; }
        .badge { display: inline-flex; align-items: center; padding: 5px 9px; border-radius: 20px; background: #edf4fc; color: var(--user-blue-dark); font-size: 11px; font-weight: 700; }
        .alert { margin-bottom: 16px; padding: 12px 15px; border-radius: 8px; font-size: 13px; }
        .alert-success { background: #eaf7ef; color: #17633a; }
        .alert-error { background: #fff0f0; color: #982d35; }
        .card { padding: 20px; margin: 0 0 18px; border: 1px solid var(--user-line); border-radius: 11px; background: #fff; box-shadow: 0 2px 6px rgba(25,45,70,.035); }
        .actions { display: flex; align-items: center; gap: 9px; flex-wrap: wrap; margin-top: 14px; }
        .table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        th,td { padding: 12px; border-bottom: 1px solid var(--user-line); text-align: left; vertical-align: top; }
        th { background: #f7f9fc; color: #68778a; font-size: 11px; }
        td { font-size: 12px; }
        .empty { padding: 28px 14px; color: var(--user-muted); text-align: center; }
        .field { margin-bottom: 15px; }
        label { display: block; margin-bottom: 7px; font-weight: 650; }
        input:not([type=checkbox]):not([type=radio]),select,textarea { display: block; width: 100%; max-width: 100%; min-width: 0; min-height: 43px; padding: 10px 12px; border: 1px solid #cbd4df; border-radius: 8px; background: #fff; font: inherit; }
        textarea { min-height: 110px; resize: vertical; }
        input[type=checkbox],input[type=radio] { width: 18px; height: 18px; accent-color: var(--user-blue); }
        .form-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 14px; }
        .error { color: #a52c36; font-size: 13px; }
        .footer { padding: 0 16px 22px; color: #98a2b1; font-size: 11px; text-align: center; }
        html[dir=rtl] body { direction: rtl; text-align: right; }
        html[dir=rtl] .user-sidebar { inset: 0 0 0 auto; border-right: 0; border-left: 1px solid var(--user-line); }
        html[dir=rtl] .user-main-shell { margin-left: 0; margin-right: 248px; }
        html[dir=rtl] th,html[dir=rtl] td { text-align: right; }
        @media(max-width:1100px) { .dashboard-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } .user-content-grid { grid-template-columns: minmax(0,1fr); } }
        @media(max-width:760px) {
            .user-sidebar { position: relative; width: auto; inset: auto; padding: 10px 12px; border-right: 0; border-bottom: 1px solid var(--user-line); }
            .user-brand { min-height: 40px; padding: 0 5px 8px; }
            .user-sidebar-label,.user-sidebar-bottom { display: none; }
            .user-side-nav { display: flex; gap: 5px; overflow-x: auto; padding: 5px 0 3px; }
            .user-side-nav a { flex: 0 0 auto; min-height: 38px; padding: 8px 10px; font-size: 12px; }
            .user-side-icon { width: auto; flex-basis: auto; }
            .user-main-shell,html[dir=rtl] .user-main-shell { margin: 0; }
            .user-topbar { min-height: 54px; padding: 8px 14px; }
            .user-main { width: calc(100% - 28px); margin: 20px auto 32px; }
        }
        @media(max-width:520px) {
            .user-topbar { gap: 8px; }
            .user-topbar-left { font-size: 11px; }
            .user-topbar-actions { gap: 7px; }
            .user-topbar-actions select { max-width: 74px; }
            .user-logout { min-height: 38px; padding: 6px 8px; font-size: 11px; }
            .dashboard-grid { grid-template-columns: minmax(0,1fr) minmax(0,1fr); gap: 9px; }
            .dashboard-card { padding: 13px; }
            .dashboard-card-value { font-size: 16px; }
            .user-quick-grid { grid-template-columns: minmax(0,1fr); }
            .card { padding: 15px; }
            .form-grid { grid-template-columns: minmax(0,1fr); gap: 10px; }
            .page-header { align-items: flex-start; }
        }
    </style>
    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body>
<div class="user-shell">
    @php($currentUser = auth()->user())
    @php($profileImage = $currentUser?->profileImage)
    <aside class="user-sidebar" aria-label="{{ __('navigation.staff_space') }}">
        <a class="user-brand" href="{{ route('user.dashboard') }}" aria-label="{{ __('user.dashboard_home') }}">
            <x-branding.logo height="50" class="user-brand-logo" />
            <span class="user-brand-caption">{{ __('navigation.staff_space') }}</span>
        </a>

        <div class="user-sidebar-label">{{ __('user.workspace') }}</div>
        <nav class="user-side-nav" aria-label="{{ __('user.primary_navigation') }}">
            <a href="{{ route('user.dashboard') }}" @if(request()->routeIs('user.dashboard')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">▦</span>{{ __('navigation.dashboard') }}</a>
        </nav>

        <div class="user-sidebar-label">{{ __('user.operations') }}</div>
        <nav class="user-side-nav" aria-label="{{ __('user.operations') }}">
            <a href="{{ route('backoffice.orders.cooperative.index') }}" @if(request()->routeIs('backoffice.orders.cooperative.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">▤</span>{{ __('navigation.preparation_orders') }}</a>
            @if($currentUser?->cooperative_id && $currentUser->hasPermission('products.view'))
                <a href="{{ route('backoffice.products.index', ['cooperative' => $currentUser->cooperative_id]) }}" @if(request()->routeIs('backoffice.products.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">▧</span>{{ __('navigation.products') }}</a>
            @endif
            @if($currentUser?->hasPermission('inventory.stock.view'))
                <a href="{{ route('backoffice.inventory.index') }}" @if(request()->routeIs('backoffice.inventory.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">▣</span>{{ __('navigation.stock') }}</a>
            @endif
            @if($currentUser?->hasPermission('inventory.security_reports.view_own'))
                <a href="{{ route('inventory.security-reports.index') }}" @if(request()->routeIs('inventory.security-reports.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">⌕</span>{{ __('dashboard.stock_security_reports') }}</a>
            @endif
        </nav>

        <div class="user-sidebar-label">{{ __('user.account') }}</div>
        <nav class="user-side-nav" aria-label="{{ __('user.account') }}">
            <a href="{{ route('backoffice.profile.edit') }}" @if(request()->routeIs('backoffice.profile.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">◉</span>{{ __('navigation.staff_profile') }}</a>
            <a href="{{ route('security.password.edit') }}" @if(request()->routeIs('security.password.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">⌑</span>{{ __('dashboard.change_password') }}</a>
            <a href="{{ route('backoffice.security.sessions.index') }}" @if(request()->routeIs('backoffice.security.sessions.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">◷</span>{{ __('dashboard.my_sessions') }}</a>
            <a href="{{ route('backoffice.security.devices.index') }}" @if(request()->routeIs('backoffice.security.devices.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">▤</span>{{ __('dashboard.my_devices') }}</a>
            <a href="{{ route('notifications.index') }}" @if(request()->routeIs('notifications.*')) aria-current="page" @endif><span class="user-side-icon" aria-hidden="true">♧</span>{{ __('dashboard.my_notifications') }}</a>
        </nav>

        <div class="user-sidebar-bottom">
            <div class="user-account-card">
                @if($profileImage)
                    <img class="user-avatar" src="{{ route('media.private', $profileImage) }}" alt="">
                @else
                    <span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser?->first_name ?: 'U', 0, 1)) }}</span>
                @endif
                <div style="min-width:0">
                    <div class="user-account-name">{{ $currentUser?->display_name ?: trim(($currentUser?->first_name ?? '').' '.($currentUser?->last_name ?? '')) }}</div>
                    <div class="user-account-role">{{ __('user.cooperative_member') }}</div>
                </div>
            </div>
        </div>
    </aside>

    <div class="user-main-shell">
        <header class="user-topbar">
            <div class="user-topbar-left"><x-branding.logo variant="symbol" height="28" /><span aria-hidden="true">/</span><strong>@yield('breadcrumb', __('navigation.dashboard'))</strong></div>
            <div class="user-topbar-actions">
                @include('layouts.partials.language-select', ['id' => 'internal-locale', 'labelKey' => 'navigation.language', 'preferenceAction' => route('preferences.locale.update')])
                @include('notifications._bell')
                <form method="POST" action="{{ route('authentication.logout') }}">@csrf<button class="user-logout" type="submit">{{ __('navigation.logout') }}</button></form>
            </div>
        </header>
        <main class="user-main">
            @include('layouts.partials.breadcrumb')
            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif
            @yield('content')
        </main>
        <footer class="footer">{{ __('navigation.staff_footer') }}</footer>
    </div>
</div>
@include('identity.security.session-warning')
@stack('scripts')
@include('identity.partials.password-enhancements')
</body>
</html>
