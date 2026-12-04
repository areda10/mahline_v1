@extends('layouts.root')

@section('title', 'Publications des coopératives')

@section('content')
    <div class="page-header">
        <div>
            <h1>Publications des coopératives</h1>
            <p class="muted">Seul le super administrateur Root peut autoriser ou retirer la visibilité publique d’une coopérative.</p>
        </div>
        <a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.index') }}">Gérer les coopératives</a>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('root.backoffice.cooperative-publications.index') }}" class="form-grid">
            <label>
                Visibilité marketplace
                <select name="visibility">
                    <option value="all" @selected(($filter['visibility'] ?? 'all') === 'all')>Toutes</option>
                    <option value="published" @selected(($filter['visibility'] ?? '') === 'published')>Publiées</option>
                    <option value="unpublished" @selected(($filter['visibility'] ?? '') === 'unpublished')>Non publiées</option>
                </select>
            </label>
            <label>
                Statut coopérative
                <select name="status">
                    <option value="">Tous les statuts</option>
                    @foreach (['pending' => 'En attente', 'active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspendue', 'archived' => 'Archivée'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filter['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="button" type="submit">Filtrer</button>
                <a class="button button-secondary" href="{{ route('root.backoffice.cooperative-publications.index') }}">Réinitialiser</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Coopérative</th>
                        <th>Statut</th>
                        <th>Visibilité publique</th>
                        <th>Adresse</th>
                        <th>Approbation Root</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cooperatives as $cooperative)
                        <tr>
                            <td>
                                <strong>{{ $cooperative->name }}</strong>
                                <div class="muted">{{ $cooperative->email }}</div>
                                <div class="muted">{{ $cooperative->phone }}</div>
                            </td>
                            <td><span class="badge">{{ $cooperative->status->value }}</span></td>
                            <td>
                                @if ($cooperative->marketplace_published_at)
                                    <span class="badge">Publiée</span>
                                @else
                                    <span class="badge badge-inactive">Non publiée</span>
                                @endif
                            </td>
                            <td>
                                @if ($cooperative->address)
                                    {{ $cooperative->address->street }}, {{ $cooperative->address->city }}
                                @else
                                    <span class="muted">Non renseignée</span>
                                @endif
                            </td>
                            <td>
                                @if ($cooperative->marketplace_published_at)
                                    {{ $cooperative->marketplace_published_at->format('d/m/Y H:i') }}
                                    <div class="muted">{{ $cooperative->publisher?->display_name ?? $cooperative->publisher?->email ?? 'Compte Root' }}</div>
                                @else
                                    <span class="muted">Aucune approbation</span>
                                @endif
                            </td>
                            <td>
                                @if ($cooperative->marketplace_published_at)
                                    <form method="POST" action="{{ route('root.backoffice.cooperative-publications.unpublish', $cooperative) }}" onsubmit="return confirm('Retirer cette coopérative de la marketplace ?');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-danger button-small" type="submit">Retirer</button>
                                    </form>
                                @elseif ($cooperative->status === \App\Domains\Cooperatives\Enums\CooperativeStatus::ACTIVE)
                                    <form method="POST" action="{{ route('root.backoffice.cooperative-publications.publish', $cooperative) }}" onsubmit="return confirm('Autoriser cette coopérative à être visible sur la marketplace ?');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-small" type="submit">Autoriser la publication</button>
                                    </form>
                                @else
                                    <span class="muted">Activation requise avant publication</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune coopérative ne correspond aux filtres.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $cooperatives->links() }}</div>
    </section>
@endsection
