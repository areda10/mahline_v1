@extends('layouts.carrier')

@section('title', 'Missions de livraison')

@section('content')
<div class="page-header">
    <div>
        <h1>Missions de livraison</h1>
        <p class="muted">Suivez séparément les commandes à récupérer, celles en cours d’acheminement et les livraisons terminées.</p>
    </div>
</div>

<div class="mission-stats">
    <a class="mission-stat" href="{{ route('delivery.missions.index', ['status' => 'awaiting_pickup']) }}">
        <span class="mission-stat-label">À traiter</span>
        <strong>{{ (int) ($counts['awaiting_pickup'] ?? 0) }}</strong>
        <span class="muted">À récupérer auprès des coopératives</span>
    </a>
    <a class="mission-stat" href="{{ route('delivery.missions.index', ['status' => 'picking']) }}">
        <span class="mission-stat-label">En cours de livraison</span>
        <strong>{{ (int) ($counts['picking'] ?? 0) }}</strong>
        <span class="muted">Prises en charge par le transporteur</span>
    </a>
    <a class="mission-stat" href="{{ route('delivery.missions.index', ['status' => 'delivered']) }}">
        <span class="mission-stat-label">Déjà livrées</span>
        <strong>{{ (int) ($counts['delivered'] ?? 0) }}</strong>
        <span class="muted">Livraisons finalisées</span>
    </a>
</div>

<nav class="mission-tabs" aria-label="Catégories de commandes">
    @foreach($statusLabels as $key => $label)
        <a href="{{ route('delivery.missions.index', array_merge(request()->except('page'), ['status' => $key])) }}"
           class="mission-tab {{ $status === $key ? 'is-active' : '' }}"
           @if($status === $key) aria-current="page" @endif>
            {{ $label }}
            <span>{{ (int) ($counts[$key] ?? 0) }}</span>
        </a>
    @endforeach
</nav>

<div class="card">
    <div class="mission-section-heading">
        <div>
            <h2>{{ $statusLabels[$status] }}</h2>
            <p class="muted">
                @if($status === 'awaiting_pickup')
                    Filtrez les nouvelles missions avant de confirmer leur prise en charge.
                @elseif($status === 'picking')
                    Retrouvez les commandes récupérées et à remettre aux clients.
                @else
                    Consultez l’historique des livraisons et des montants COD encaissés.
                @endif
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('delivery.missions.index') }}" class="mission-filters">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="mission-search">
            <label for="mission-search">Recherche</label>
            <input id="mission-search" type="search" name="q" value="{{ $search }}"
                   placeholder="Référence, client, coopérative…">
        </div>
        <div>
            <label for="mission-from">Du</label>
            <input id="mission-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div>
            <label for="mission-to">Au</label>
            <input id="mission-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="mission-filter-actions">
            <button class="button" type="submit">Filtrer</button>
            <a class="button button-secondary" href="{{ route('delivery.missions.index', ['status' => $status]) }}">Réinitialiser</a>
        </div>
    </form>
    @error('q')<p class="error">{{ $message }}</p>@enderror
    @error('from')<p class="error">{{ $message }}</p>@enderror
    @error('to')<p class="error">{{ $message }}</p>@enderror

    @if($missions->isEmpty())
        <div class="empty">
            @if($status === 'awaiting_pickup')
                Aucune commande à traiter pour le moment.
            @elseif($status === 'picking')
                Aucune commande actuellement en cours de livraison.
            @else
                Aucune commande livrée ne correspond à ces filtres.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Sous-commande</th>
                        <th>Commande client</th>
                        <th>Client</th>
                        <th>Coopérative</th>
                        <th>État</th>
                        <th>{{ $status === 'delivered' ? 'COD encaissé' : 'COD à encaisser' }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($missions as $mission)
                    @php($suborder = $details[(string) $mission->cooperative_order_id] ?? null)
                    <tr>
                        <td><a href="{{ route('delivery.missions.show', $mission) }}"><strong>{{ $suborder?->cooperativeOrderReference }}</strong></a></td>
                        <td>{{ $suborder?->orderReference }}</td>
                        <td>{{ $suborder?->customerName }}<div class="muted">{{ $suborder?->customerTelephone }}</div></td>
                        <td>{{ $suborder?->cooperativeName }}</td>
                        <td><span class="badge">{{ match($mission->status) {'awaiting_pickup' => 'À récupérer', 'picking' => 'En cours de livraison', 'delivered' => 'Livrée', default => $mission->status} }}</span></td>
                        <td>
                            @if($status === 'delivered' && $mission->cod_collected_amount !== null)
                                {{ number_format((float) $mission->cod_collected_amount, 2, ',', ' ') }} MAD
                            @else
                                {{ number_format((float) $mission->cod_expected_amount, 2, ',', ' ') }} MAD
                            @endif
                        </td>
                        <td><a class="button button-small" href="{{ route('delivery.missions.show', $mission) }}">Ouvrir</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $missions->links() }}</div>
    @endif
</div>
@endsection
