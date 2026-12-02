@extends('layouts.customer')

@section('title', 'Mon espace client')

@section('content')
    <section class="card customer-welcome">
        <div>
            <h1>Bonjour {{ $user->first_name ?: 'et bienvenue' }} 👋</h1>
            <p>Bienvenue dans votre espace client MAHLINE. Retrouvez vos achats, vos commandes et vos documents au même endroit.</p>
        </div>
        <a class="button" href="{{ route('storefront.products.index') }}">Découvrir la boutique</a>
    </section>

    <section class="card">
        <div class="customer-section-title">
            <div>
                <h2>Mes achats</h2>
                <p class="muted">Tout ce qu’il faut pour commander et suivre vos achats.</p>
            </div>
        </div>
        <div class="customer-quick-grid">
            <a class="customer-quick-card" href="{{ route('storefront.products.index') }}">
                <strong>Explorer la boutique</strong>
                <p>Découvrez les produits et les coopératives.</p>
            </a>
            <a class="customer-quick-card" href="{{ route('sales.cart.page') }}">
                <strong>Mon panier</strong>
                <p>Retrouvez les articles ajoutés avant de commander.</p>
            </a>
            <a class="customer-quick-card" href="{{ route('customer.orders.index') }}">
                <strong>Mes commandes</strong>
                <p>Consultez chaque commande et son suivi par coopérative.</p>
            </a>
        </div>
    </section>

    <section class="card">
        <h2>Mes documents</h2>
        <p class="muted">Consultez les factures et les reçus associés à vos commandes.</p>
        <div class="actions">
            <a class="button" href="{{ route('customer.finance.invoices.index') }}">Consulter mes factures</a>
            <a class="button button-secondary" href="{{ route('customer.finance.receipts.index') }}">Consulter mes reçus</a>
        </div>
    </section>

    <section class="card">
        <h2>Mon compte</h2>
        <div class="customer-profile-summary">
            <p><strong>Nom</strong><br>{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</p>
            <p><strong>E-mail</strong><br>{{ $user->email }}</p>
            <p><strong>Téléphone</strong><br>{{ $user->telephone ?: 'Non renseigné' }}</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('customer.profile.edit') }}">Modifier mes informations et mes adresses</a>
            <a class="button button-secondary" href="{{ route('customer.security.password.edit') }}">Sécurité du compte</a>
            <a class="button button-secondary" href="{{ route('customer.security.devices.index') }}">Mes appareils</a>
            <a class="button button-secondary" href="{{ route('notifications.index') }}">Toutes mes notifications</a>
        </div>
    </section>
@endsection
