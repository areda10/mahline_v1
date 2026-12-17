<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.branding')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('delivery.carrier_workspace')) — MAHLINE</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#20332d;background:#f4f7f5;font-synthesis:none}
        *{box-sizing:border-box}
        html,body{margin:0;min-width:320px;max-width:100%;overflow-x:hidden}
        a{color:#176b57;text-decoration:none}
        a:hover{text-decoration:underline}
        .carrier-shell{min-height:100vh;display:flex;flex-direction:column}
        .carrier-topbar{background:#153d34;color:#fff;padding:14px clamp(14px,3vw,32px);box-shadow:0 3px 14px rgba(13,45,36,.12)}
        .carrier-topbar-inner{width:min(100%,1320px);margin:auto;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
        .carrier-brand{display:inline-flex;align-items:center;gap:10px;color:#fff;white-space:nowrap}.carrier-brand-context{font-size:12px;font-weight:800;letter-spacing:.12em;color:#f2e2b9}
        .carrier-nav{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .carrier-nav select{max-width:100px;min-height:38px;padding:6px 9px;background:#153d34;color:#fff;border:1px solid rgba(255,255,255,.55);border-radius:7px}
        html[dir=rtl] body{direction:rtl;text-align:start}
        html[dir=rtl] .carrier-nav{direction:rtl}
        .carrier-nav a{display:inline-flex;align-items:center;min-height:42px;padding:9px 12px;border-radius:8px;color:#edf7f2;font-size:14px}
        .carrier-nav a:hover,.carrier-nav a[aria-current=page]{background:rgba(255,255,255,.13);text-decoration:none}
        .carrier-logout{min-height:42px;padding:9px 13px;border:1px solid rgba(255,255,255,.55);border-radius:8px;background:transparent;color:#fff;font:inherit;cursor:pointer}
        .carrier-logout:hover{background:rgba(255,255,255,.12)}
        .carrier-main{width:min(100% - 32px,1200px);margin:28px auto 48px;flex:1;min-width:0}
        .carrier-main h1{font-size:clamp(23px,3vw,32px);line-height:1.2;margin:0 0 8px;color:#173d33}
        .carrier-main h2{font-size:19px;margin:0 0 12px;color:#20332d}
        .carrier-main p{line-height:1.55}
        .muted{color:#65736e}
        .card{background:#fff;border:1px solid #e1e9e4;border-radius:14px;padding:22px;margin:0 0 18px;min-width:0;box-shadow:0 3px 12px rgba(20,55,43,.035)}
        .page-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
        .actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin-top:14px}
        .button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 15px;border:1px solid #176b57;border-radius:9px;background:#176b57;color:#fff;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none}
        .button:hover{background:#105342;text-decoration:none}
        .button-secondary{background:#fff;color:#176b57}
        .button-danger{background:#a52c36;border-color:#a52c36;color:#fff}
        .table-wrap{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
        table{width:100%;min-width:680px;border-collapse:collapse}
        th,td{text-align:left;padding:12px;border-bottom:1px solid #e8eeea;vertical-align:top}
        th{font-size:13px;color:#53645d;background:#f7faf8}
        .badge{display:inline-flex;align-items:center;padding:5px 9px;border-radius:20px;background:#edf3ef;color:#25483b;font-size:12px}
        .empty{text-align:center;padding:30px 14px;color:#65736e}
        .field{margin-bottom:15px}
        label{display:block;font-weight:650;margin-bottom:7px}
        input:not([type=checkbox]):not([type=radio]),select,textarea{display:block;width:100%;max-width:100%;min-width:0;min-height:46px;padding:10px 12px;border:1px solid #bdcbc3;border-radius:8px;background:#fff;font:inherit}
        textarea{min-height:110px;resize:vertical}
        input[type=checkbox],input[type=radio]{width:19px;height:19px;accent-color:#176b57}
        .alert{padding:13px 16px;border-radius:9px;margin-bottom:16px}
        .alert-success{background:#e4f5eb;color:#14532d}
        .alert-error{background:#fff0f0;color:#982d35}
        .error{color:#a52c36;font-size:13px}
        .pagination{margin-top:18px}
        .mission-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:0 0 18px}
        .mission-stat{display:flex;flex-direction:column;gap:6px;padding:17px 18px;border:1px solid #dfe9e3;border-radius:13px;background:#fff;color:#20332d;min-width:0}
        .mission-stat:hover,.mission-stat:focus-visible{border-color:#176b57;text-decoration:none;outline:3px solid rgba(23,107,87,.16);outline-offset:2px;box-shadow:0 6px 16px rgba(23,107,87,.07)}
        .mission-stat-label{font-size:13px;font-weight:700;color:#53645d}
        .mission-stat strong{font-size:30px;line-height:1.1;color:#173d33}
        .mission-stat .muted{font-size:12px}
        .mission-tabs{display:flex;gap:8px;overflow-x:auto;padding:2px 0 12px;margin-bottom:4px}
        .mission-tab{display:inline-flex;align-items:center;gap:10px;white-space:nowrap;padding:10px 14px;border:1px solid #dce6e0;border-radius:9px;background:#fff;color:#355348;font-size:14px;font-weight:700}
        .mission-tab:hover,.mission-tab.is-active{background:#e8f3ed;border-color:#176b57;color:#145342;text-decoration:none}
        .mission-tab span{display:inline-flex;min-width:23px;height:23px;align-items:center;justify-content:center;padding:0 6px;border-radius:20px;background:#edf2ef;font-size:12px}
        .mission-tab.is-active span{background:#176b57;color:#fff}
        .mission-section-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:16px}
        .mission-section-heading h2{margin-bottom:4px}
        .mission-section-heading p{margin:0}
        .mission-filters{display:grid;grid-template-columns:minmax(220px,2fr) minmax(130px,1fr) minmax(130px,1fr) auto;align-items:end;gap:12px;padding:15px;margin:0 0 18px;border:1px solid #e4ece7;border-radius:11px;background:#f8fbf9}
        .mission-filters label{font-size:13px}
        .mission-filters input{background:#fff}
        .mission-filter-actions{display:flex;gap:8px;flex-wrap:wrap}
        .mission-filter-actions .button{min-height:46px}
        .footer{text-align:center;color:#788780;font-size:13px;padding:0 16px 24px}
        img,video{max-width:100%;height:auto}
        @media(max-width:900px){.mission-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.mission-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.mission-search{grid-column:1/-1}.mission-filter-actions{grid-column:1/-1}}
        @media(max-width:700px){.mission-stats{grid-template-columns:1fr}.mission-stat{display:grid;grid-template-columns:1fr auto;align-items:center}.mission-stat strong{grid-column:2;grid-row:1/3;font-size:27px}.mission-stat .muted{grid-column:1}}
        @media(max-width:820px){.carrier-topbar-inner{align-items:flex-start;gap:10px}.carrier-nav{width:100%;flex-wrap:nowrap;overflow-x:auto;padding:2px 0 7px;scrollbar-width:thin;-webkit-overflow-scrolling:touch}.carrier-nav a,.carrier-nav button{white-space:nowrap;flex:0 0 auto}.carrier-main{margin-top:20px}}
        @media(max-width:600px){.mission-filters{grid-template-columns:1fr}.mission-search,.mission-filter-actions{grid-column:auto}.mission-filter-actions>*{flex:1}.carrier-topbar{padding:12px}.carrier-brand{font-size:20px}.carrier-main{width:calc(100% - 20px);margin:16px auto 32px}.card{padding:15px;border-radius:11px}.page-header{gap:9px}.actions>*{max-width:100%}.button{min-height:46px}.table-wrap{margin-inline:-2px}.pagination nav{flex-wrap:wrap}}
    </style>
    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body>
<div class="carrier-shell">
    <header class="carrier-topbar">
        <div class="carrier-topbar-inner">
            <a class="carrier-brand mahline-brand-link" href="{{ route('delivery.missions.index') }}" aria-label="{{ __('delivery.carrier_workspace_aria') }}"><x-branding.logo height="42" /><span class="carrier-brand-context">{{ __('delivery.carrier_brand_context') }}</span></a>
            <nav class="carrier-nav" aria-label="{{ __('navigation.carrier_space') }}">
                @include('layouts.partials.language-select', ['id' => 'internal-locale', 'labelKey' => 'navigation.language', 'preferenceAction' => route('preferences.locale.update'), 'dark' => true])@include('notifications._bell')
                <a href="{{ route('delivery.missions.index') }}" @if(request()->routeIs('delivery.missions.index')) aria-current="page" @endif>{{ __('navigation.missions') }}</a>
                <a href="{{ route('delivery.cod-remittances.index') }}" @if(request()->routeIs('delivery.cod-remittances.*')) aria-current="page" @endif>{{ __('delivery.cod_remittances') }}</a>
                <a href="{{ route('security.password.edit') }}">{{ __('navigation.carrier_security') }}</a>
                <form method="POST" action="{{ route('authentication.logout') }}">
                    @csrf
                    <button class="carrier-logout" type="submit">{{ __('navigation.logout') }}</button>
                </form>
            </nav>
        </div>
    </header>
    <main class="carrier-main">
        @include('layouts.partials.breadcrumb')
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif
        @yield('content')
    </main>
    <footer class="footer">{{ __('navigation.carrier_footer') }}</footer>
</div>
@include('identity.security.session-warning')
@stack('scripts')
</body>
</html>
