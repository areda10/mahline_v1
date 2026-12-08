@extends('layouts.root')

@section('title', 'Suivi global des livraisons')

@section('content')
<div class="page-header">
    <div><h1>Suivi global des livraisons</h1><p class="muted">Toutes les missions de la plateforme, indépendamment de la coopérative.</p></div>
    <a class="button button-secondary" href="{{ route('root.backoffice.orders.cooperative.index') }}">Toutes les commandes</a>
</div>
<div class="dashboard-grid">
    @foreach(['awaiting_pickup' => 'À traiter', 'picking' => 'En cours', 'delivered' => 'Livrées', 'cancelled' => 'Annulées'] as $key => $label)
        <a class="card dashboard-card dashboard-card-link" href="{{ route('root.backoffice.delivery-missions.index', ['status' => $key]) }}">
            <span class="muted">{{ $label }}</span><strong>{{ $counts[$key] ?? 0 }}</strong>
        </a>
    @endforeach
</div>
<div class="card">
    <form method="GET" class="form-grid">
        <label>Recherche (commande / sous-commande)<input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
        <label>Statut<select name="status"><option value="">Tous</option>@foreach(['awaiting_pickup'=>'À traiter','picking'=>'En cours','delivered'=>'Livrées','cancelled'=>'Annulées'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <div class="actions"><button class="button" type="submit">Filtrer</button><a class="button button-secondary" href="{{ route('root.backoffice.delivery-missions.index') }}">Réinitialiser</a></div>
    </form>
</div>
<div class="card table-wrap">
<table><thead><tr><th>Mission</th><th>Commande</th><th>Client</th><th>Coopérative</th><th>Transporteur</th><th>Statut</th><th>COD attendu</th><th>COD encaissé</th><th>Dates</th><th>Historique</th><th>Action Root</th></tr></thead><tbody>
@forelse($missions as $mission)
    @php($suborder = $mission->cooperativeOrder)
    <tr>
        <td><code>{{ $mission->getKey() }}</code></td>
        <td>{{ $suborder?->order?->reference ?? '—' }}<div class="muted">{{ $suborder?->reference ?? '—' }}</div></td>
        <td>{{ $suborder?->order?->customer?->display_name ?: '—' }}<div class="muted">{{ $suborder?->order?->customer?->email ?? '' }}</div></td>
        <td>{{ $suborder?->cooperative?->name ?? '—' }}</td>
        <td>{{ $mission->carrier?->name ?? '—' }}</td>
        <td><span class="badge">{{ ucfirst(str_replace('_', ' ', $mission->status)) }}</span></td>
        <td>{{ mahline_money($mission->cod_expected_amount) }}</td>
        <td>{{ $mission->cod_collected_amount !== null ? mahline_money($mission->cod_collected_amount) : '—' }}</td>
        <td><small>Prise : {{ $mission->picked_at?->format('d/m/Y H:i') ?? '—' }}<br>Livrée : {{ $mission->delivered_at?->format('d/m/Y H:i') ?? '—' }}</small></td>
        <td>
            <details>
                <summary>{{ $mission->events->count() }} événement(s)</summary>
                @forelse($mission->events as $event)
                    <p><strong>{{ ucfirst(str_replace('_', ' ', $event->event_type)) }}</strong><br>
                        <small>{{ $event->occurred_at?->format('d/m/Y H:i') ?? '—' }}</small>
                    </p>
                    @if(!empty($event->metadata['reason']))
                        <p class="muted">{{ $event->metadata['reason'] }}</p>
                    @endif
                    @if(!empty($event->metadata['root_reason']))
                        <p class="muted">Motif Root : {{ $event->metadata['root_reason'] }}</p>
                    @endif
                @empty
                    <span class="muted">Aucun événement enregistré.</span>
                @endforelse
            </details>
        </td>
        <td>
            @if(in_array($mission->status, ['awaiting_pickup', 'picking'], true))
                <form method="POST" action="{{ route('root.backoffice.delivery-missions.delivered', $mission) }}" class="form-grid">
                    @csrf
                    <label>COD encaissé (MAD)
                        <input type="number" name="collected_amount" min="0" step="0.01" value="{{ $mission->cod_expected_amount }}" required>
                    </label>
                    <label>Motif de confirmation Root
                        <input type="text" name="reason" minlength="3" maxlength="500" required>
                    </label>
                    <button class="button button-secondary" type="submit">Confirmer livraison</button>
                </form>
            @else
                <span class="muted">Aucune action disponible</span>
            @endif
        </td>
    </tr>
@empty
    <tr><td colspan="11" class="empty">Aucune mission ne correspond aux filtres.</td></tr>
@endforelse
</tbody></table>
{{ $missions->links() }}
</div>
@endsection
