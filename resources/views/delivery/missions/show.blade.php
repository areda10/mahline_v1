@extends('layouts.carrier')

@section('title', 'Mission '.$details->cooperativeOrderReference)

@section('content')

<div class="page-header">
    <div>
        <h1>Mission {{ $details->cooperativeOrderReference }}</h1>
        <p class="muted">Commande {{ $details->orderReference }} — {{ $details->cooperativeName }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('delivery.missions.index') }}">Retour aux missions</a>
</div>

<div class="card">
    <h2>Informations de livraison</h2>
    <p><strong>Client :</strong> {{ $details->customerName }}</p>
    <p><strong>Téléphone :</strong> {{ $details->customerTelephone }}</p>
    <p><strong>Adresse :</strong>
        {{ $details->address['number'] ?? '' }}
        {{ $details->address['street'] ?? '' }},
        {{ $details->address['postal_code'] ?? '' }}
        {{ $details->address['city'] ?? '' }},
        {{ $details->address['region'] ?? '' }}
    </p>
    <p><strong>Sous-total des articles :</strong> {{ number_format((float) $details->itemsSubtotal, 2, ',', ' ') }} MAD</p>
    <p><strong>Frais de livraison :</strong> {{ number_format((float) $details->deliveryFee, 2, ',', ' ') }} MAD</p>
    <p><strong>Montant COD à encaisser :</strong> {{ number_format((float) $mission->cod_expected_amount, 2, ',', ' ') }} MAD</p>
    <p><strong>Statut :</strong> {{ match($mission->status) {'awaiting_pickup' => 'À récupérer', 'picking' => 'En livraison', 'delivered' => 'Livrée', default => $mission->status} }}</p>
</div>

<div class="card">
    <h2>Articles de cette sous-commande</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Article</th><th>Quantité</th><th>Total</th></tr></thead>
        <tbody>
        @foreach($details->items as $item)
            <tr>
                <td>{{ $item['name'] }}
                    @if(!empty($item['variant']))<div class="muted">{{ $item['variant'] }}</div>@endif
                </td>
                <td>{{ $item['quantity'] }} {{ $item['unit'] }}</td>
                <td>{{ number_format((float) $item['line_total'], 2, ',', ' ') }} MAD</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>

@if($mission->status === 'awaiting_pickup')
<div class="card">
    <h2>Prise en charge</h2>
    <p>Confirmez uniquement après avoir physiquement récupéré les articles auprès de la coopérative.</p>
    <form method="POST" action="{{ route('delivery.missions.picking', $mission) }}">@csrf
        <button class="button" type="submit">Valider le picking</button>
    </form>
</div>
@elseif($mission->status === 'picking')
<div class="card">
    <h2>Remise au client et encaissement</h2>
    <p>Le montant doit être encaissé intégralement et exactement. Aucun écart n'est accepté pour valider la livraison COD.</p>
    <form method="POST" action="{{ route('delivery.missions.delivered', $mission) }}">
        @csrf
        <label for="collected_amount">Montant exact à encaisser (MAD)</label>
        <input id="collected_amount" type="number" name="collected_amount" min="0" step="0.01" required readonly value="{{ $mission->cod_expected_amount }}">
        @error('collected_amount')<p class="error">{{ $message }}</p>@enderror
        <button class="button" type="submit">Confirmer l'encaissement exact et la livraison</button>
    </form>
</div>
@elseif($mission->status === 'delivered')
<div class="card">
    <h2>Livraison déjà enregistrée</h2>
    <p>Montant COD encaissé : <strong>{{ number_format((float) $mission->cod_collected_amount, 2, ',', ' ') }} MAD</strong>.</p>
    <p class="muted">Si l'émission du reçu financier a échoué lors de la validation, vous pouvez relancer sa finalisation. Cette opération ne modifie pas la livraison ni son historique.</p>
    <form method="POST" action="{{ route('delivery.missions.delivered', $mission) }}">
        @csrf
        <input type="hidden" name="collected_amount" value="{{ $mission->cod_collected_amount }}">
        <button class="button button-secondary" type="submit">Relancer l'émission du reçu COD</button>
    </form>
</div>
@endif

<div class="card">
    <h2>Historique de la mission</h2>
    @forelse($mission->events as $event)
        <p><strong>{{ $event->event_type === 'picking' ? 'Picking validé' : 'Livraison validée' }}</strong>
            — {{ $event->occurred_at?->format('d/m/Y à H:i') }}
            — {{ 'Transporteur' }}</p>
        @if(isset($event->metadata['cod_collected_amount']))
            <p class="muted">Montant encaissé : {{ number_format((float) $event->metadata['cod_collected_amount'], 2, ',', ' ') }} MAD</p>
        @endif
    @empty
        <p class="muted">Aucun événement enregistré.</p>
    @endforelse
</div>
@endsection
