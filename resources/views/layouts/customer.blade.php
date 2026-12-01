<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mon espace client') — MAHLINE</title>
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
    @stack('styles')
</head>
<body>
@php($customerAvatar = auth()->user()?->profileImage)
<header>
    <a class="brand" href="{{ route('customer.dashboard') }}">MAHLINE</a>
    <div class="customer-header-actions">
        @include('notifications._bell')
        <nav aria-label="Espace client">
        <a href="{{ route('storefront.products.index') }}">Boutique</a>
        <a href="{{ route('sales.cart.page') }}">Mon panier</a>
        <a href="{{ route('customer.orders.index') }}">Mes commandes</a>
        <a href="{{ route('customer.finance.invoices.index') }}">Mes factures</a>
        <a href="{{ route('customer.finance.receipts.index') }}">Mes reçus</a>
        <a href="{{ route('customer.dashboard') }}">Mon espace</a>
        <a class="customer-profile-link" href="{{ route('customer.profile.edit') }}">
            @if ($customerAvatar)
                <img class="customer-profile-avatar" src="{{ route('media.private', $customerAvatar) }}?variant=thumbnail" alt="" width="30" height="30">
            @else
                <span class="customer-profile-avatar" aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;background:#e4eee8;color:#153d34;font-weight:700">{{ mb_strtoupper(mb_substr(auth()->user()->first_name ?: 'C', 0, 1)) }}</span>
            @endif
            <span>Mon profil</span>
        </a>
        <a href="{{ route('customer.security.password.edit') }}">Sécurité</a>
        <a href="{{ route('customer.security.devices.index') }}">Mes appareils</a>
        <form method="POST" action="{{ route('customer.logout') }}">
            @csrf
            <button type="submit">Déconnexion</button>
        </form>
        </nav>
    </div>
</header>
<main>
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error" role="alert">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
