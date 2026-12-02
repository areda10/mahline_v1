@extends('layouts.carrier')

@section('title', 'Missions de livraison')

@section('content')
<div class="page-header">
    <div>
        <h1>Missions de livraison</h1>
        <p class="muted">Commandes confiées à votre société de livraison.</p>
    </div>
</div>

<div class="card">
    @if($missions->isEmpty())
        <div class="empty">Aucune mission de livraison disponible.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Sous-commande</th><th>Commande client</th><th>Client</th><th>Coopérative</th><th>État</th><th>COD à encaisser</th><th></th></tr></thead>
                <tbody>
                @foreach($missions as $mission)
                    @php($suborder = $details[(string) $mission->cooperative_order_id] ?? null)
                    <tr>
                        <td><a href="{{ route('delivery.missions.show', $mission) }}"><strong>{{ $suborder?->cooperativeOrderReference }}</strong></a></td>
                        <td>{{ $suborder?->orderReference }}</td>
                        <td>{{ $suborder?->customerName }}<div class="muted">{{ $suborder?->customerTelephone }}</div></td>
                        <td>{{ $suborder?->cooperativeName }}</td>
                        <td><span class="badge">{{ match($mission->status) {'awaiting_pickup' => 'À récupérer', 'picking' => 'En livraison', 'delivered' => 'Livrée', default => $mission->status} }}</span></td>
                        <td>{{ number_format((float) $mission->cod_expected_amount, 2, ',', ' ') }} MAD</td>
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
