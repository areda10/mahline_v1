@extends(auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', 'Sécurité — appareils connectés')

@section('content')
<div class="page-header">
    <div>
        <h1>Mes appareils connectés</h1>
        <p class="muted">Consultez les appareils encore actifs selon le délai d’inactivité de votre rôle et révoquez individuellement ceux que vous ne reconnaissez plus. Révoquer cet appareil vous déconnecte immédiatement de ce navigateur.</p>
    </div>
    <a class="button button-secondary" href="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.devices.index' : 'backoffice.security.devices.index') }}">Gérer mes appareils</a>
    <a class="button button-secondary" href="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.api-tokens.index' : 'backoffice.security.api-tokens.index') }}">Gérer mes clés API</a>
</div>
<div class="page-actions">
    <form method="POST"
          action="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.sessions.logout-everywhere' : 'backoffice.security.sessions.logout-everywhere') }}"
          onsubmit="return confirm('Déconnecter tous les appareils et révoquer toutes les clés API de votre compte ? Vous devrez vous reconnecter sur chaque appareil.');">
        @csrf
        <button class="button button-danger" type="submit">Déconnecter tous les appareils</button>
    </form>
</div>
<section class="card" aria-labelledby="sessions-heading">
    <h2 id="sessions-heading">Sessions actives</h2>
    @if($sessions->isEmpty())
        <div class="empty">Aucun appareil connecté.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Appareil</th><th>Navigateur</th><th>Adresse IP</th><th>Connexion</th><th>Dernière activité</th><th>État</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($sessions as $session)
                        <tr>
                            <td>{{ $session->device ?: 'Appareil inconnu' }}</td>
                            <td>{{ $session->browser ?: '—' }}</td>
                            <td>{{ $session->ip_address ?: '—' }}</td>
                            <td>{{ $session->authenticated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $session->last_activity_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $session->is_current ? 'Cet appareil' : 'Connecté' }}</td>
                            <td>
                                <form method="POST" action="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.sessions.destroy' : 'backoffice.security.sessions.destroy', $session) }}" onsubmit="return confirm('Révoquer cette session ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button-danger button-small" type="submit">Révoquer</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
