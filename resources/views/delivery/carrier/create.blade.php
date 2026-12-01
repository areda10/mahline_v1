@extends('layouts.root')

@section('title', 'Société de livraison')

@section('content')
<div class="page-header">
    <div>
        <h1>Société de livraison</h1>
        <p class="muted">Configuration de l’unique transporteur de la plateforme MAHLINE.</p>
    </div>
</div>

@if($carrier)
    <div class="card">
        <h2>Transporteur configuré</h2>
        <p><strong>Société :</strong> {{ $carrier->name }}</p>
        <p><strong>Compte de connexion :</strong> {{ $carrier->contact_email }}</p>
        <p><strong>État :</strong> {{ $carrier->is_active ? 'Actif' : 'Désactivé' }}</p>
        <p class="muted">Le compte transporteur se connecte depuis <a href="{{ route('authentication.login') }}">la page de connexion professionnelle</a>, avec son adresse e-mail dédiée.</p>
    </div>
@else
    <div class="card">
        <h2>Créer le transporteur V1</h2>
        <p>Cette opération crée la société de livraison globale et son compte Identity dédié. Le mot de passe initial devra être changé à la première connexion.</p>
        @if($errors->any())
            <div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('root.backoffice.delivery-carrier.store') }}">
            @csrf
            <div class="form-grid">
                <label>Nom de la société
                    <input type="text" name="name" maxlength="160" required value="{{ old('name') }}">
                </label>
                <label>Adresse e-mail de connexion
                    <input type="email" name="email" maxlength="255" required value="{{ old('email') }}">
                </label>
                <label>Téléphone
                    <input type="text" name="telephone" maxlength="40" required value="{{ old('telephone') }}">
                </label>
                <label>Mot de passe temporaire
                    <input type="password" name="password" minlength="12" maxlength="128" required autocomplete="new-password">
                </label>
            </div>
            <button class="button" type="submit">Créer la société et le compte transporteur</button>
        </form>
    </div>
@endif
@endsection
