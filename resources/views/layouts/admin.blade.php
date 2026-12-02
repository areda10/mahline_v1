<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'MAHLINE') — MAHLINE</title>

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
            position: relative;
            background: #153d34;
            color: #fff;
            padding: 16px 24px;
        }

        .topbar a { color: #fff; }
        .topbar-notification { position:absolute; top:12px; right:24px; margin:0; }
        @media(max-width:600px){.topbar-notification{top:10px;right:12px}.topbar .brand{padding-right:54px}}
        .brand { font-size: 22px; font-weight: bold; }
        .container { max-width: 1200px; margin: 28px auto; padding: 0 20px; }
        .nav { display: flex; flex-wrap: wrap; gap: 18px; margin-top: 12px; }
        .card { background: #fff; border: 1px solid #e0e6e9; border-radius: 10px; padding: 22px; margin-bottom: 20px; }
        .page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 27px; }
        h2 { font-size: 19px; }
        .muted { color: #65737e; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .button { display: inline-block; border: 0; border-radius: 6px; padding: 10px 14px; background: #176b57; color: white; cursor: pointer; font-size: 14px; }
        .button:hover { background: #105342; text-decoration: none; }
        .button-secondary { background: #e8efec; color: #153d34; }
        .button-danger { background: #a52c36; color: #fff; }
        .button-small { padding: 7px 10px; }
        .field { margin-bottom: 17px; }
        label { display: block; font-weight: 600; margin-bottom: 7px; }
        input[type=text], input[type=number], textarea, select {
            display: block; width: 100%; padding: 10px;
            border: 1px solid #bdc8ce; border-radius: 6px;
            background: white; font: inherit;
        }
        textarea { min-height: 100px; resize: vertical; }
        select[multiple] { min-height: 150px; }
        .check { display: flex; gap: 8px; align-items: center; }
        .check label { margin: 0; }
        .error { color: #a52c36; margin-top: 5px; font-size: 14px; }
        .alert { border-radius: 6px; padding: 12px 16px; margin-bottom: 16px; }
        .alert-success { background: #e4f5eb; color: #14532d; }
        .alert-error { background: #fff0f0; color: #9b1c1c; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #e5eaed; vertical-align: top; }
        th { background: #f7f9fa; font-size: 13px; }
        .badge { display: inline-block; border-radius: 20px; padding: 4px 9px; background: #e8efec; font-size: 12px; }
        .badge-inactive { background: #fbe8e8; color: #8b2020; }
        .empty { text-align: center; padding: 28px; color: #65737e; }
        .pagination { margin-top: 18px; }
        .inline-form { display: inline; }
        .footer { padding: 24px; color: #65737e; text-align: center; font-size: 13px; }
        .profile-nav-link { display: inline-flex; align-items: center; gap: 7px; }
        .profile-nav-avatar { width: 28px; height: 28px; border-radius: 50%; object-fit: cover; vertical-align: middle; }
        .profile-nav-placeholder { display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center; border-radius: 50%; background: #e4eee8; color: #153d34; font-weight: 700; }

        @media (max-width: 650px) {
            .container { padding: 0 12px; margin-top: 18px; }
            .card { padding: 15px; }
            th, td { padding: 9px; }
        }
    </style>
    <style>

        html { overflow-x: hidden; }
        body { min-width: 320px; }
        .topbar { padding: 16px clamp(12px, 3vw, 24px); }
        .container { width: min(100%, 1200px); }
        .nav { align-items: center; row-gap: 10px; }
        .nav a, .nav button { min-height: 38px; display: inline-flex; align-items: center; }
        .table-wrap { max-width: 100%; -webkit-overflow-scrolling: touch; }
        .table-wrap table { min-width: 620px; }
        img, video { max-width: 100%; }
        input, select, textarea, button { max-width: 100%; }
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
            .brand { font-size: 20px; }
            .nav { gap: 8px 12px; }
            .container { width: 100%; margin: 18px auto; padding: 0 12px; }
            .page-header { align-items: flex-start; }
            .page-header h1, h1 { font-size: clamp(21px, 5vw, 26px); }
            .card { padding: 15px; overflow-wrap: anywhere; }
            .actions { gap: 8px; }
            .button { min-height: 42px; padding: 10px 12px; }
            .table-wrap { margin-inline: -2px; }
            th, td { padding: 9px; }
        }
        @media (max-width: 480px) {
            .topbar .nav { display: flex; flex-wrap: wrap; }
            .nav a { font-size: 13px; }
            .container { padding-inline: 10px; }
            .card { padding: 12px; border-radius: 8px; }
            .page-header { gap: 10px; }
            .actions > * { max-width: 100%; }
            .pagination nav { flex-wrap: wrap; gap: 8px; }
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
        /* Keep the role navigation usable on narrow screens without hiding destinations. */
        @media (max-width: 768px) {
            .topbar .nav {
                display: flex;
                flex-wrap: nowrap;
                width: 100%;
                max-width: 100%;
                overflow-x: auto;
                overflow-y: hidden;
                gap: 8px 12px;
                padding: 4px 0 8px;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
            }
            .topbar .nav > a,
            .topbar .nav > form,
            .topbar .nav > form button {
                flex: 0 0 auto;
                white-space: nowrap;
            }
            .topbar .nav > a,
            .topbar .nav > form button {
                min-height: 42px;
            }
        }
        @media (max-width: 420px) {
            .topbar .nav { gap: 6px 9px; }
            .topbar .nav > a { font-size: 13px; }
        }
    </style>
    @stack('styles')
    @include('layouts.partials.responsive-ui')
</head>
<body>
<header class="topbar">
    <div class="brand">
        <a href="@auth{{ auth()->user()->hasRole('delivery_carrier') ? route('delivery.missions.index') : (auth()->user()->hasRole('super_admin_root') ? route('root.backoffice.dashboard') : (auth()->user()->hasRole('user') ? route('user.dashboard') : route('backoffice.dashboard'))) }}@else{{ url('/') }}@endauth">MAHLINE</a>
    </div>

    @auth
        @if(!auth()->user()->hasRole('delivery_carrier'))
            <div class="topbar-notification">@include('notifications._bell')</div>
        @endif
        @php($currentUser = auth()->user())

        <nav class="nav" aria-label="Navigation du compte">
            @if($currentUser->hasRole('delivery_carrier'))
                <a href="{{ route('delivery.missions.index') }}">Missions de livraison</a>
                <a href="{{ route('security.password.edit') }}">Changer le mot de passe</a>
                <form method="POST" action="{{ route('authentication.logout') }}" style="display:inline">@csrf<button class="button button-secondary" type="submit">Déconnexion</button></form>
            @elseif($currentUser->hasRole('super_admin_root'))
                <a href="{{ route('root.backoffice.dashboard') }}">Tableau de bord</a>
                <a href="{{ route('backoffice.inventory.index') }}">Inventaire</a>
            @elseif($currentUser->hasRole('super_admin'))
                <a href="{{ route('backoffice.dashboard') }}">Tableau de bord</a>
                <a href="{{ route('backoffice.cooperatives.index') }}">Coopératives</a>
                <a href="{{ route('backoffice.users.index') }}">Utilisateurs</a>
                <a href="{{ route('backoffice.inventory.index') }}">Inventaire</a>
                <a href="{{ route('backoffice.orders.cooperative.index') }}">Commandes à préparer</a>
            @elseif($currentUser->hasRole('cooperative_admin'))
                <a href="{{ route('backoffice.dashboard') }}">Tableau de bord</a>
                <a href="{{ route('backoffice.cooperatives.index') }}">Ma coopérative</a>
                <a href="{{ route('backoffice.users.index') }}">Utilisateurs</a>
                <a href="{{ route('backoffice.inventory.index') }}">Inventaire</a>
                <a href="{{ route('backoffice.orders.cooperative.index') }}">Commandes à préparer</a>
            @elseif($currentUser->hasRole('user'))
                <a href="{{ route('user.dashboard') }}">Mon tableau de bord</a>
                <a href="{{ route('backoffice.orders.cooperative.index') }}">Commandes à préparer</a>
                <a href="{{ route('backoffice.inventory.index') }}">Disponibilité du stock</a>
            @endif

            @can('finance.invoices.view')
                <a href="{{ route('backoffice.finance.invoices.index') }}">Factures</a>
            @endcan

            @if(!$currentUser->hasRole('delivery_carrier'))
            
            @if($currentUser->hasAnyRole(['cooperative_admin', 'user']))
                <a class="profile-nav-link" href="{{ route('backoffice.profile.edit') }}">
                    @if($currentUser->profileImage)
                        <img class="profile-nav-avatar" src="{{ route('media.private', $currentUser->profileImage) }}?variant=thumbnail" alt="" width="28" height="28">
                    @else
                        <span class="profile-nav-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser->first_name ?: 'U', 0, 1)) }}</span>
                    @endif
                    <span>Mon profil</span>
                </a>
            @else
                <a href="{{ route('backoffice.profile.address.edit') }}">Mon adresse</a>
            @endif
            <a href="{{ route('security.password.edit') }}">Mot de passe</a>
            <a href="{{ route('backoffice.security.sessions.index') }}">Sessions</a>
            <a href="{{ route('backoffice.security.devices.index') }}">Appareils de confiance</a>
            <a href="{{ route('backoffice.security.api-tokens.index') }}">Jetons API</a>
            <form method="POST" action="{{ route('authentication.logout') }}" style="display:inline">
                @csrf
                <button class="button button-secondary" type="submit">Déconnexion</button>
            </form>
            @endif
        </nav>
    @endauth

    @if(isset($cooperative) && auth()->user()?->hasAnyRole(['super_admin', 'cooperative_admin']))
        <div class="muted" style="color:#d9e9e2; margin-top:6px">
            Coopérative : {{ $cooperative->name }}
        </div>

        <nav class="nav" aria-label="Gestion de la coopérative">
            @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)
                <a href="{{ route('backoffice.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">Catalogues</a>
            @endcan
            @can('viewAny', \App\Domains\Categories\Models\Category::class)
                <a href="{{ route('backoffice.categories.index', ['cooperative' => $cooperative->getKey()]) }}">Catégories</a>
            @endcan
            @can('viewAny', \App\Domains\Products\Models\Product::class)
                <a href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]) }}">Produits</a>
            @endcan
        </nav>
    @endif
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
    MAHLINE — Gestion des coopératives
</footer>
@include('identity.security.session-warning')
@stack('scripts')
</body>
</html>