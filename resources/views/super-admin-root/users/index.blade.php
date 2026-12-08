@extends('layouts.root')

@section('title', 'Utilisateurs')

@section('content')
@push('styles')
<style>
.root-users-filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px;align-items:end}
.root-users-filter-grid .field{min-width:0}
.root-users-filter-grid .actions{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:8px}
.root-users-table{width:100%;border-collapse:collapse}
.root-users-table th,.root-users-table td{padding:12px;vertical-align:top;text-align:start;overflow-wrap:anywhere}
.root-users-table td:last-child form,.root-users-table td:last-child .actions{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0}
@media(max-width:680px){
 .root-users-table-wrap{overflow:visible}
 .root-users-table{display:block;width:100%;min-width:0!important}
 .root-users-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
 .root-users-table tbody{display:grid;gap:12px}
 .root-users-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;padding:14px;border:1px solid #e2eae5;border-radius:12px;background:#fff}
 .root-users-table tbody td{display:grid;grid-template-columns:minmax(0,34%) minmax(0,1fr);gap:8px;padding:4px 0;border:0;min-width:0}
 .root-users-table tbody td:before{content:attr(data-label);font-size:12px;font-weight:700;color:#65776d}
 .root-users-table tbody td:last-child{display:flex;flex-direction:column;align-items:stretch;border-top:1px solid #e2eae5;padding-top:10px}
 .root-users-table tbody td:last-child:before{margin-bottom:4px}
 .root-users-table tbody td:last-child form,.root-users-table tbody td:last-child .actions{display:flex;flex-direction:column;width:100%;margin:0}
 .root-users-table tbody td:last-child button,.root-users-table tbody td:last-child a.button{width:100%;min-height:44px}
 .root-users-filter-grid .actions{display:grid;grid-template-columns:1fr}
 .root-users-filter-grid .actions>*{width:100%}
}
</style>
@endpush


<div class="page-header">
    <div>
        <h1>Utilisateurs</h1>
        <p class="muted">Tous les comptes MAHLINE : clients, comptes internes et Root, y compris les comptes inactifs ou suspendus.</p>
    </div>
    <a class="button" href="{{ route('root.backoffice.users.create') }}">Créer un utilisateur</a>
</div>

<section class="card" aria-labelledby="users-filters-heading">
    <h2 id="users-filters-heading">Recherche et filtres</h2>

    <form method="GET" action="{{ route('root.backoffice.users.index') }}" class="root-users-filter-grid">
        <div class="field">
            <label for="search">Recherche</label>
            <input
                id="search"
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                placeholder="Nom, prénom, email ou téléphone"
            >
        </div>

        <div class="field">
            <label for="role">Rôle</label>
            <select id="role" name="role">
                <option value="">Tous les rôles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->slug }}" @selected($filters['role'] === $role->slug)>
                        {{ $role->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="deleted">Type de comptes</label>
            <select id="deleted" name="deleted">
                <option value="0" @selected($filters['deleted'] === '0')>Comptes non supprimés</option>
                <option value="1" @selected($filters['deleted'] === '1')>Comptes supprimés logiquement</option>
            </select>
        </div>

        <div class="field">
            <label for="status">Statut</label>
            <select id="status" name="status">
                <option value="">Tous les statuts</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="actions">
            <button class="button" type="submit">Filtrer</button>
            <a class="button button-secondary" href="{{ route('root.backoffice.users.index') }}">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="card" aria-labelledby="users-list-heading">
    <div class="page-header">
        <h2 id="users-list-heading">{{ $filters['deleted'] === '1' ? 'Comptes supprimés logiquement' : 'Utilisateurs accessibles' }}</h2>
        <span class="muted">{{ $users->total() }} résultat(s)</span>
    </div>

    @if($users->isEmpty())
        <div class="empty">Aucun utilisateur ne correspond à votre recherche.</div>
    @else
        <div class="table-wrap root-users-table-wrap">
            <table class="root-users-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Email</th>
                        <th>Vérification email</th>
                        <th>Téléphone</th>
                        <th>Rôle(s)</th>
                        <th>Coopérative</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td data-label="Utilisateur">
                                @if($user->trashed())
                                    <strong>{{ $user->display_name }}</strong>
                                    <div class="muted">{{ $user->first_name }} {{ $user->last_name }}</div>
                                    <div class="muted">Supprimé le {{ $user->deleted_at?->format('d/m/Y H:i') }}</div>
                                @else
                                    <a href="{{ route('root.backoffice.users.show', $user) }}">
                                        <strong>{{ $user->display_name }}</strong>
                                    </a>
                                    <div class="muted">{{ $user->first_name }} {{ $user->last_name }}</div>
                                @endif
                            </td>
                            <td data-label="Email">{{ $user->email }}</td>
                            <td data-label="Vérification email">
                                @if($user->email_verified_at !== null)
                                    <span class="badge">Vérifié</span>
                                @else
                                    <span class="badge">À vérifier</span>
                                @endif
                            </td>
                            <td data-label="Téléphone">{{ $user->telephone }}</td>
                            <td data-label="Rôle(s)">
                                @forelse($user->roles as $role)
                                    <span class="badge">{{ $role->name }}</span>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td data-label="Coopérative">{{ $user->cooperative?->name ?? 'Aucune coopérative' }}</td>
                            <td data-label="Statut"><span class="badge">{{ $user->status->label() }}</span></td>
                            <td data-label="Actions">
                                @can('activateAndVerify', $user)
                                    <form method="POST" action="{{ route('root.backoffice.users.activate-and-verify', $user) }}"
                                          onsubmit="return confirm('Activer ce compte, valider son adresse email et lui attribuer le mot de passe temporaire MAHLINE ? Le changement du mot de passe sera obligatoire à sa première connexion.');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button" type="submit">Activer + valider email</button>
                                    </form>
                                @endcan
                                @if($user->roles->contains('slug', 'customer'))
                                    @can('activate', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.activate', $user) }}"
                                              onsubmit="return confirm('Réactiver ce compte client ? Les anciennes sessions et les anciens jetons resteront révoqués.');">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button" type="submit">Réactiver le client</button>
                                        </form>
                                    @endcan
                                @endif
                                @if($user->roles->contains('slug', 'customer'))
                                    @can('archive', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.archive', $user) }}"
                                              onsubmit="return confirm('Archiver ce compte client ? Ses sessions et ses jetons seront révoqués.');">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button button-secondary" type="submit">Archiver</button>
                                        </form>
                                    @endcan
                                    @can('restore', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.restore', $user) }}"
                                              onsubmit="return confirm('Restaurer ce compte client en attente ? Une nouvelle activation sera nécessaire.');">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button" type="submit">Restaurer en attente</button>
                                        </form>
                                    @endcan
                                @endif
                                @can('deactivate', $user)
                                    <form method="POST" action="{{ route('root.backoffice.users.deactivate', $user) }}"
                                          onsubmit="return confirm('Désactiver ce compte ? Ses sessions Web et ses jetons API seront révoqués.');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-secondary" type="submit">Désactiver</button>
                                    </form>
                                @endcan
                                @can('suspend', $user)
                                    <form method="POST" action="{{ route('root.backoffice.users.suspend', $user) }}"
                                          onsubmit="return confirm('Suspendre ce compte ? Ses sessions Web et ses jetons API seront révoqués.');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-secondary" type="submit">Suspendre</button>
                                    </form>
                                @endcan
                                @if($user->trashed())
                                    @can('restoreDeleted', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.restore-deleted', $user->getKey()) }}"
                                              onsubmit="return confirm('Restaurer ce compte supprimé en attente ? Une nouvelle activation sera nécessaire. Les anciennes sessions et les anciens jetons resteront révoqués.');">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button" type="submit">Restaurer</button>
                                        </form>
                                    @endcan
                                @elseif($user->roles->contains('slug', 'super_admin_root'))
                                    <span class="muted">Compte Root protégé</span>
                                @elseif($user->roles->contains('slug', 'customer'))
                                    <span class="muted">Consultation limitée</span>
                                @else
                                    <div class="actions">
                                        <a class="button button-secondary" href="{{ route('root.backoffice.users.show', $user) }}">Consulter</a>
                                        @if($user->roles->contains('slug', 'super_admin'))
                                            @can('viewAssignments', $user)
                                                <a class="button" href="{{ route('root.backoffice.users.cooperatives.index', ['superAdmin' => $user]) }}">Affecter des coopératives</a>
                                            @endcan
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $users->links() }}
        </div>
    @endif
</section>
@endsection
