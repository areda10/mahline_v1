@extends('layouts.user')

@section('title', 'Mon espace de travail')

@section('content')
    <div class="page-header">
        <div>
            <h1>Bonjour {{ $user->first_name ?: 'et bienvenue' }} 👋</h1>
            <p class="muted">Votre espace personnel MAHLINE</p>
            <p class="muted">Retrouvez ici les tâches de votre coopérative et les outils nécessaires à votre journée.</p>
        </div>
        <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">Voir les commandes</a>
    </div>

    <section class="dashboard-grid" aria-label="Mon compte">
        <article class="card dashboard-card">
            <span class="muted">Mon compte</span>
            <strong>{{ $user->display_name ?: trim($user->first_name.' '.$user->last_name) }}</strong>
            <small>{{ $user->email }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">Ma coopérative</span>
            <strong>{{ $user->cooperative?->name ?? 'Aucune coopérative associée' }}</strong>
            <small>Votre espace de travail est limité à votre périmètre autorisé.</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">État du compte</span>
            <strong>{{ $user->status->value }}</strong>
            <small>Accès MAHLINE</small>
        </article>
    </section>

    <section class="card">
        <h2>Mon travail</h2>
        <p class="muted">Consultez les commandes confirmées, démarrez leur préparation puis signalez-les prêtes à être remises au transporteur.</p>
        <div class="actions">
            <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">Ouvrir les commandes à préparer</a>
            <a class="button button-secondary" href="{{ route('backoffice.inventory.index') }}">Consulter le stock</a>
            <a class="button button-secondary" href="{{ route('inventory.security-reports.index') }}">Rapports de sécurité du stock</a>
        </div>
    </section>

    <section class="card">
        <h2>Mon compte et ma sécurité</h2>
        <p class="muted">Gardez vos informations personnelles et vos moyens d’accès à jour.</p>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('backoffice.profile.edit') }}">Modifier mon profil et mon adresse</a>
            <a class="button button-secondary" href="{{ route('security.password.edit') }}">Changer mon mot de passe</a>
            <a class="button button-secondary" href="{{ route('backoffice.security.sessions.index') }}">Mes sessions</a>
            <a class="button button-secondary" href="{{ route('backoffice.security.devices.index') }}">Mes appareils</a>
            <a class="button button-secondary" href="{{ route('notifications.index') }}">Mes notifications</a>
        </div>
    </section>
@endsection
