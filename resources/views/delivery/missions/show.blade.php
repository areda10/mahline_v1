@extends('layouts.admin')

@section('title', 'Mission '.$mission->cooperativeOrder?->reference)

@section('content')
@php($suborder = $mission->cooperativeOrder)
@php($order = $suborder?->order)
<div class="page-header">
    <div>
        <h1>Mission {{ $suborder?->reference }}</h1>
        <p class="muted">Commande {{ $order?->reference }} — {{ $suborder?->cooperative?->name }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('delivery.missions.index') }}">Retour aux missions</a>
</div>

<div class="card">
    <h2>Informations de livraison</h2>
    <p><strong>Client :</strong> {{ $order?->customer?->display_name }}</p>
    <p><strong>Téléphone :</strong> {{ $order?->customer?->telephone }}</p>
    <p><strong>Adresse :</strong>
        {{ $order?->delivery_address_snapshot['number'] ?? '' }}
        {{ $order?->delivery_address_snapshot['street'] ?? '' }},
        {{ $order?->delivery_address_snapshot['postal_code'] ?? '' }}
        {{ $order?->delivery_address_snapshot['city'] ?? '' }},
        {{ $order?->delivery_address_snapshot['region'] ?? '' }}
    </p>
    <p><strong>Sous-total des articles :</strong> {{ number_format((float) $suborder?->items_subtotal, 2, ',', ' ') }} MAD</p>
    <p><strong>Frais de livraison :</strong> {{ number_format((float) $suborder?->delivery_fee, 2, ',', ' ') }} MAD</p>
    <p><strong>Montant COD à encaisser :</strong> {{ number_format((float) $mission->cod_expected_amount, 2, ',', ' ') }} MAD</p>
    <p><strong>Statut :</strong> {{ match($mission->status) {'awaiting_pickup' => 'À récupérer', 'picking' => 'En livraison', 'delivered' => 'Livrée', default => $mission->status} }}</p>
</div>

<div class="card">
    <h2>Articles de cette sous-commande</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Article</th><th>Quantité</th><th>Total</th></tr></thead>
        <tbody>
        @foreach($suborder?->items ?? [] as $item)
            <tr>
                <td>{{ $item->product_snapshot['product_name'] ?? $item->product_snapshot['name'] ?? 'Article' }}
                    @if(!empty($item->product_snapshot['variant_label']))<div class="muted">{{ $item->product_snapshot['variant_label'] }}</div>@endif
                </td>
                <td>{{ $item->quantity }} {{ $item->product_snapshot['unit_label'] ?? $item->unit }}</td>
                <td>{{ number_format((float) $item->line_total, 2, ',', ' ') }} MAD</td>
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
    <p>Confirmez après remise effective des articles au client. Le montant encaissé doit correspondre au montant COD indiqué.</p>
    <form method="POST" action="{{ route('delivery.missions.delivered', $mission) }}">
        @csrf
        <label for="collected_amount">Montant réellement encaissé (MAD)</label>
        <input id="collected_amount" type="number" name="collected_amount" min="0" step="0.01" required value="{{ old('collected_amount', $mission->cod_expected_amount) }}">
        @error('collected_amount')<p class="error">{{ $message }}</p>@enderror
        <button class="button" type="submit">Valider la livraison et l’encaissement</button>
    </form>
</div>
@endif

<div class="card">
    <h2>Historique de la mission</h2>
    @forelse($mission->events as $event)
        <p><strong>{{ $event->event_type === 'picking' ? 'Picking validé' : 'Livraison validée' }}</strong>
            — {{ $event->occurred_at?->format('d/m/Y à H:i') }}
            — {{ $event->actor?->display_name ?? 'Transporteur' }}</p>
        @if(isset($event->metadata['cod_collected_amount']))
            <p class="muted">Montant encaissé : {{ number_format((float) $event->metadata['cod_collected_amount'], 2, ',', ' ') }} MAD</p>
        @endif
    @empty
        <p class="muted">Aucun événement enregistré.</p>
    @endforelse
</div>
@endsection
