<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('root.layout_title')) — MAHLINE</title>
    <style>
        :root{--root-green:#075b3e;--root-green-dark:#064832;--root-gold:#c6a45c;--root-sidebar:#303943;--root-sidebar-2:#252d36;--root-canvas:#f4f6f9;--root-ink:#263238;--root-muted:#74808b;--root-border:#e4e8ed;--root-shadow:0 2px 8px rgba(30,45,55,.07);font-family:Inter,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;color:var(--root-ink);background:var(--root-canvas)}
        *{box-sizing:border-box}html,body{margin:0;min-height:100%;width:100%;overflow-x:hidden}body{min-width:320px;background:var(--root-canvas)}a{color:var(--root-green);text-decoration:none}a:hover{text-decoration:none}
        .root-shell{min-height:100vh}.root-sidebar{position:fixed;inset:0 auto 0 0;z-index:100;width:252px;display:flex;flex-direction:column;background:var(--root-sidebar);color:#d9e0e6;box-shadow:2px 0 12px rgba(0,0,0,.08);transition:transform .22s ease}
        .root-sidebar-brand{height:66px;flex:none;display:flex;align-items:center;padding:10px 20px;background:var(--root-sidebar-2);border-bottom:1px solid rgba(255,255,255,.09)}
        .root-sidebar-brand a{display:flex;align-items:center;min-width:0;overflow:hidden;padding:3px 8px;border-radius:6px;background:#fff}.root-sidebar-brand img{width:190px!important;height:46px!important;max-width:100%;object-fit:cover;object-position:center;filter:none}
        .root-sidebar-caption{padding:17px 17px 7px;color:#9eabb7;font-size:10px;font-weight:800;letter-spacing:.13em;text-transform:uppercase}
        .root-sidebar-scroll{flex:1;overflow-y:auto;overflow-x:hidden;padding:7px 9px 24px;scrollbar-width:thin;scrollbar-color:#56616c transparent}
        .root-nav-link,.root-nav-summary{position:relative;display:flex;align-items:center;gap:12px;width:100%;min-height:42px;padding:9px 12px;border:0;border-radius:6px;background:transparent;color:#dce2e8;font:inherit;font-size:13px;text-align:start;cursor:pointer}
        .root-nav-link:hover,.root-nav-summary:hover,.root-nav-group[open]>.root-nav-summary{background:rgba(255,255,255,.08);color:#fff}
        .root-nav-link.is-active{background:var(--root-green);color:#fff;font-weight:650;box-shadow:0 3px 8px rgba(0,0,0,.13)}
        .root-nav-icon{width:19px;flex:none;text-align:center;color:#b9c5cf;font-size:16px}.root-nav-link.is-active .root-nav-icon{color:#fff}
        .root-nav-chevron{margin-inline-start:auto;color:#9ba8b4;font-size:12px;transition:transform .15s}.root-nav-group[open] .root-nav-chevron{transform:rotate(90deg)}
        .root-nav-group{margin:2px 0}.root-nav-submenu{display:grid;gap:2px;padding:4px 0 7px 25px}.root-nav-submenu .root-nav-link{min-height:36px;padding:7px 10px;font-size:12px}.root-nav-submenu .root-nav-icon{font-size:13px;width:16px}.root-nav-link-copy{display:grid;gap:2px;min-width:0}.root-nav-link-copy>span{line-height:1.3}.root-nav-link-copy small{color:#aebbc5;font-size:10px;line-height:1.3;white-space:normal}.root-nav-link.is-active .root-nav-link-copy small{color:#e4eee8}
        .root-sidebar-footer{flex:none;padding:12px 16px;border-top:1px solid rgba(255,255,255,.1);color:#aeb9c3;font-size:11px}
        .root-main{min-height:100vh;margin-left:252px;display:flex;flex-direction:column;min-width:0}.root-topbar{height:66px;position:sticky;top:0;z-index:80;display:flex;align-items:center;gap:15px;padding:0 24px;background:#fff;border-bottom:1px solid var(--root-border);box-shadow:0 1px 4px rgba(0,0,0,.025)}
        .root-toggle{width:38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:7px;background:transparent;color:#697681;font-size:21px;cursor:pointer}.root-toggle:hover{background:#f0f3f5}
        .root-top-links{display:flex;align-items:center;gap:20px}.root-top-links a{color:#596672;font-size:13px}.root-top-spacer{flex:1}
        .root-search{position:relative;width:min(280px,25vw)}.root-search input{width:100%;height:38px;padding:8px 12px 8px 36px;border:1px solid #e0e5e9;border-radius:7px;background:#f8fafb;color:#25313a;font:inherit;font-size:12px}.root-search input:focus{outline:2px solid rgba(7,91,62,.18);border-color:#7ca997}.root-search-icon{position:absolute;left:12px;top:10px;color:#84909a}
        .root-top-user{display:flex;align-items:center;gap:10px;color:#45515b;font-size:12px;font-weight:650}.root-user-avatar{width:34px;height:34px;display:grid;place-items:center;border-radius:50%;background:#e8f1ec;color:var(--root-green);font-weight:800}
        .root-content{width:100%;max-width:1680px;margin:0 auto;padding:25px 26px 35px;flex:1;min-width:0}.root-content .container{width:100%;max-width:none;margin:0;padding:0}
        .root-breadcrumb{display:flex;align-items:center;gap:8px;margin-bottom:17px;color:#8a949e;font-size:12px}.root-breadcrumb a{color:#2673b8}
        .root-content h1{font-size:26px;line-height:1.25;font-weight:650;color:#26323a}.root-content h2{font-size:18px;font-weight:650;color:#303c45}.root-content .muted{color:var(--root-muted)}
        .root-content .card{margin-bottom:18px;padding:19px;background:#fff;border:1px solid var(--root-border);border-radius:8px;box-shadow:var(--root-shadow)}
        .root-content .button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:38px;padding:9px 14px;border-radius:6px;background:var(--root-green);color:#fff;font-size:13px;font-weight:600}
        .root-content .button:hover{background:var(--root-green-dark)}.root-content .button-secondary{background:#edf2ef;color:#244b3d}.root-content .button-danger{background:#b83d48;color:#fff}
        .root-content input,.root-content select,.root-content textarea{border:1px solid #d5dce1;border-radius:6px;background:#fff}.root-content input:focus,.root-content select:focus,.root-content textarea:focus{outline:2px solid rgba(7,91,62,.18);border-color:#6e9f89}
        .root-content table{width:100%;border-collapse:collapse}.root-content th,.root-content td{padding:11px 12px;border-bottom:1px solid #edf0f2;text-align:start;vertical-align:top}.root-content th{background:#f8fafb;color:#56636e;font-size:12px}
        .root-content .alert{border-radius:7px;padding:12px 15px;margin-bottom:16px}.root-content .alert-success{background:#e8f5ed;color:#155b37}.root-content .alert-error{background:#fff0f0;color:#9b1c1c}
        .root-footer{padding:16px 25px;color:#8a949e;font-size:11px;text-align:center;border-top:1px solid var(--root-border);background:#fff}
        .root-topbar .mahline-notification-trigger{color:#596672!important;border-color:#dce3e8!important}.root-topbar .mahline-notification-trigger:hover,.root-topbar .mahline-notification-trigger:focus-visible{background:#f1f5f3!important;outline-color:#9bb9aa!important}.root-topbar .mahline-notification-count{border-color:#fff!important}
        .root-overlay{display:none}
        html[dir=rtl] .root-sidebar{inset:0 0 0 auto}html[dir=rtl] .root-main{margin-left:0;margin-right:252px}html[dir=rtl] .root-search-icon{left:auto;right:12px}html[dir=rtl] .root-search input{padding:8px 36px 8px 12px}
        @media(max-width:1050px){.root-sidebar{width:230px}.root-main{margin-left:230px}html[dir=rtl] .root-main{margin-right:230px}.root-content{padding:22px 18px}}
        @media(max-width:760px){.root-sidebar{transform:translateX(-102%);width:260px}.root-main{margin-left:0}html[dir=rtl] .root-sidebar{transform:translateX(102%)}html[dir=rtl] .root-main{margin-right:0}.root-shell.sidebar-open .root-sidebar{transform:translateX(0)}.root-shell.sidebar-open .root-overlay{display:block;position:fixed;inset:0;z-index:90;background:rgba(16,25,32,.48)}.root-topbar{height:60px;padding:0 12px;gap:8px}.root-top-links{display:none}.root-search{width:min(220px,38vw)}.root-top-user-name{display:none}.root-content{padding:18px 12px 26px}.root-content h1{font-size:22px}}
        @media(max-width:480px){.root-search{width:min(160px,36vw)}.root-topbar{gap:5px}.root-content .card{padding:14px}.root-content table{min-width:620px}.root-content .table-wrap{overflow-x:auto}.root-footer{padding:14px 10px}}
    </style>
    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body>
<div class="root-shell" id="root-shell">
    <aside class="root-sidebar" id="root-sidebar" aria-label="{{ __('root.nav_aria') }}">
        <div class="root-sidebar-brand"><a href="{{ route('root.backoffice.dashboard') }}" aria-label="{{ __('root.home_aria') }}"><x-branding.logo height="43" /></a></div>
        <div class="root-sidebar-scroll">
            <div class="root-sidebar-caption">{{ __('root.workspace_caption') }}</div>
            <a class="root-nav-link {{ request()->routeIs('root.backoffice.dashboard') || request()->routeIs('root.backoffice.dashboard.orders') ? 'is-active' : '' }}" href="{{ route('root.backoffice.dashboard') }}"><span class="root-nav-icon">▦</span><span>{{ __('root.dashboard') }}</span></a>
            <div class="root-sidebar-caption">{{ __('root.platform_management') }}</div>
            <details class="root-nav-group" open>
                <summary class="root-nav-summary"><span class="root-nav-icon">▤</span><span>{{ __('root.cooperatives') }}</span><span class="root-nav-chevron">›</span></summary>
                <div class="root-nav-submenu">
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.cooperatives.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.cooperatives.index') }}"><span class="root-nav-icon">◈</span>{{ __('root.cooperative_list') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.cooperative-publications.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.cooperative-publications.index') }}"><span class="root-nav-icon">◉</span>{{ __('root.marketplace_publications') }}</a>
                    <a class="root-nav-link" href="{{ route('root.backoffice.categories.index') }}"><span class="root-nav-icon">▧</span>{{ __('root.global_categories') }}</a>
                    <a class="root-nav-link" href="{{ route('root.backoffice.cooperatives.index') }}"><span class="root-nav-icon">▣</span>{{ __('root.catalogs_products') }}</a>
                </div>
            </details>
            <details class="root-nav-group" open>
                <summary class="root-nav-summary"><span class="root-nav-icon">♙</span><span>{{ __('root.identities_users') }}</span><span class="root-nav-chevron">›</span></summary>
                <div class="root-nav-submenu">
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.users.*') && !request()->routeIs('root.backoffice.users.cooperatives.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.users.index') }}"><span class="root-nav-icon">♧</span>{{ __('root.user_accounts') }}</a>
                    <a class="root-nav-link" href="{{ route('root.backoffice.users.index', ['role' => 'super_admin']) }}"><span class="root-nav-icon">♙</span><span class="root-nav-link-copy"><span>{{ __('root.super_admin_assignments') }}</span><small>{{ __('root.manage_super_admins') }}</small></span></a>
                    <a class="root-nav-link" href="{{ route('root.backoffice.users.index', ['status' => 'pending']) }}"><span class="root-nav-icon">◷</span>{{ __('root.pending_accounts') }}</a>
                </div>
            </details>
            <div class="root-sidebar-caption">{{ __('root.operations') }}</div>
            <details class="root-nav-group" open>
                <summary class="root-nav-summary"><span class="root-nav-icon">▣</span><span>{{ __('root.orders_sales') }}</span><span class="root-nav-chevron">›</span></summary>
                <div class="root-nav-submenu">
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.dashboard.orders') ? 'is-active' : '' }}" href="{{ route('root.backoffice.dashboard.orders') }}"><span class="root-nav-icon">▤</span>{{ __('root.orders_view') }}</a>
                    <a class="root-nav-link" href="{{ route('root.backoffice.orders.cooperative.index') }}"><span class="root-nav-icon">☷</span>{{ __('root.orders_management') }}</a>
                </div>
            </details>
            <a class="root-nav-link {{ request()->routeIs('backoffice.inventory.*') ? 'is-active' : '' }}" href="{{ route('backoffice.inventory.index') }}"><span class="root-nav-icon">▦</span><span>{{ __('root.inventory') }}</span></a>
            <a class="root-nav-link {{ request()->routeIs('inventory.security-reports.*') ? 'is-active' : '' }}" href="{{ route('inventory.security-reports.index') }}"><span class="root-nav-icon">⚑</span><span>{{ __('root.stock_security_reports') }}</span></a>
            <details class="root-nav-group" open>
                <summary class="root-nav-summary"><span class="root-nav-icon">▤</span><span>{{ __('root.finance_delivery') }}</span><span class="root-nav-chevron">›</span></summary>
                <div class="root-nav-submenu">
                    <a class="root-nav-link {{ request()->routeIs('backoffice.finance.invoices.*') ? 'is-active' : '' }}" href="{{ route('backoffice.finance.invoices.index') }}"><span class="root-nav-icon">▧</span>{{ __('root.invoices') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.cod-receipts.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.cod-receipts.index') }}"><span class="root-nav-icon">◉</span>{{ __('root.cod_receipts') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.carrier-cod-remittances.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.carrier-cod-remittances.index') }}"><span class="root-nav-icon">⇄</span>{{ __('finance.carrier_remittances') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.delivery-missions.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.delivery-missions.index') }}"><span class="root-nav-icon">➤</span>{{ __('root.delivery_missions') }}</a>
                    <a class="root-nav-link" href="{{ route('root.backoffice.delivery-carrier.create') }}"><span class="root-nav-icon">＋</span>{{ __('root.create_carrier_account') }}</a>
                </div>
            </details>
            <div class="root-sidebar-caption">{{ __('root.quality_incidents') }}</div>
            <a class="root-nav-link {{ request()->routeIs('media.incidents.*') ? 'is-active' : '' }}" href="{{ route('media.incidents.index') }}"><span class="root-nav-icon">▧</span><span>{{ __('root.media_incidents') }}</span></a>
            <div class="root-sidebar-caption">{{ __('root.security_settings') }}</div>
            <details class="root-nav-group">
                <summary class="root-nav-summary"><span class="root-nav-icon">♙</span><span>{{ __('root.access_security') }}</span><span class="root-nav-chevron">›</span></summary>
                <div class="root-nav-submenu">
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.security.sessions.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.security.sessions.index') }}"><span class="root-nav-icon">◷</span>{{ __('root.active_sessions') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.security.devices.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.security.devices.index') }}"><span class="root-nav-icon">▣</span>{{ __('root.trusted_devices') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.security.api-tokens.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.security.api-tokens.index') }}"><span class="root-nav-icon">⌘</span>{{ __('root.api_tokens') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.security.authentication-lockouts.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.security.authentication-lockouts.index') }}"><span class="root-nav-icon">⊘</span>{{ __('root.authentication_lockouts') }}</a>
                </div>
            </details>
            <details class="root-nav-group">
                <summary class="root-nav-summary"><span class="root-nav-icon">⚙</span><span>{{ __('root.my_account') }}</span><span class="root-nav-chevron">›</span></summary>
                <div class="root-nav-submenu">
                    <a class="root-nav-link {{ request()->routeIs('root.backoffice.profile.address.*') ? 'is-active' : '' }}" href="{{ route('root.backoffice.profile.address.edit') }}"><span class="root-nav-icon">⌖</span>{{ __('root.my_address') }}</a>
                    <a class="root-nav-link {{ request()->routeIs('security.password.*') ? 'is-active' : '' }}" href="{{ route('security.password.edit') }}"><span class="root-nav-icon">⚿</span>{{ __('root.password') }}</a>
                    <a class="root-nav-link" href="{{ route('notifications.index') }}"><span class="root-nav-icon">♢</span>{{ __('root.notifications') }}</a>
                </div>
            </details>
        </div>
        <div class="root-sidebar-footer">{{ __('root.footer_admin') }}</div>
    </aside>
    <button class="root-overlay" id="root-overlay" type="button" aria-label="{{ __('root.close_menu') }}"></button>
    <div class="root-main">
        <header class="root-topbar">
            <button class="root-toggle" id="root-toggle" type="button" aria-label="{{ __('root.toggle_menu') }}" aria-controls="root-sidebar" aria-expanded="false">☰</button>
            <nav class="root-top-links" aria-label="{{ __('root.quick_links') }}"><a href="{{ route('root.backoffice.dashboard') }}">{{ __('root.home') }}</a><a href="{{ route('notifications.index') }}">{{ __('root.notifications_center') }}</a></nav>
            <div class="root-top-spacer"></div>
            <form class="root-search" role="search" onsubmit="return false"><span class="root-search-icon" aria-hidden="true">⌕</span><input id="root-menu-search" type="search" placeholder="{{ __('root.search_placeholder') }}" aria-label="{{ __('root.search_label') }}"></form>
            @include('layouts.partials.language-select', ['id' => 'root-locale', 'labelKey' => 'navigation.language', 'preferenceAction' => route('preferences.locale.update')])
            @include('notifications._bell')
            <div class="root-top-user"><span class="root-user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->email ?? 'R', 0, 1)) }}</span><span class="root-top-user-name">{{ auth()->user()->email }}</span></div>
            <form method="POST" action="{{ route('authentication.logout') }}" style="margin:0">@csrf<button class="root-toggle" type="submit" aria-label="{{ __('navigation.logout') }}" title="{{ __('navigation.logout') }}">↪</button></form>
        </header>
        <main class="root-content">
            @include('layouts.partials.breadcrumb')
            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif
            @yield('content')
        </main>
        <footer class="root-footer">© {{ date('Y') }} MAHLINE — {{ __('root.footer_system') }}</footer>
    </div>
</div>
@include('identity.security.session-warning')
@stack('scripts')
<script>
(function(){
 const shell=document.getElementById('root-shell'),toggle=document.getElementById('root-toggle'),overlay=document.getElementById('root-overlay'),search=document.getElementById('root-menu-search');
 const close=()=>{shell.classList.remove('sidebar-open');toggle?.setAttribute('aria-expanded','false')};
 toggle?.addEventListener('click',()=>{const open=shell.classList.toggle('sidebar-open');toggle.setAttribute('aria-expanded',String(open))});
 overlay?.addEventListener('click',close);
 document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
 search?.addEventListener('input',()=>{const q=search.value.trim().toLocaleLowerCase();document.querySelectorAll('.root-sidebar .root-nav-link').forEach(a=>{a.hidden=!!q&&!a.textContent.toLocaleLowerCase().includes(q)});document.querySelectorAll('.root-nav-group').forEach(g=>{const links=[...g.querySelectorAll('.root-nav-link')];const visible=links.some(a=>!a.hidden);g.hidden=!!q&&!visible;if(q&&visible)g.open=true;if(!q)g.hidden=false})});
 search?.addEventListener('keydown',e=>{if(e.key==='Enter'){const first=[...document.querySelectorAll('.root-sidebar .root-nav-link')].find(a=>!a.hidden);if(first)window.location.assign(first.href)}});
})();
</script>
@include('identity.partials.password-enhancements')
</body>
</html>