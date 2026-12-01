@extends('layouts.customer')

@section('title', 'Reçu '.$receipt->number)

@section('content')
<div class="page-header"><div><h1>Reçu {{ $receipt->number }}</h1><p class="muted">{{ $receipt->receipt_type === 'final' ? 'Reçu final consolidé' : 'Reçu partiel de livraison' }}</p></div></div>
<div class="card"><p><strong>Commande :</strong> {{ $receipt->snapshot['order_reference'] ?? '—' }}</p><p><strong>Date :</strong> {{ $receipt->issued_at?->format('d/m/Y H:i') }}</p><p><strong>Total encaissé :</strong> {{ number_format((float) $receipt->amount, 2, ',', ' ') }} {{ $receipt->currency }}</p></div>
<div class="card"><h2>Ventilation par sous-commande</h2><div class="table-wrap"><table><thead><tr><th>Sous-commande</th><th>Détail des articles</th><th>Montant articles</th><th>Livraison</th><th>Total dû</th><th>Encaissé</th></tr></thead><tbody>
@foreach($receipt->allocations as $allocation)
<tr>
    <td>{{ $allocation->snapshot['cooperative_order_reference'] ?? $allocation->cooperative_order_id }}</td>
    <td><ul>@foreach(($allocation->snapshot['items'] ?? []) as $item)<li>{{ $item['name'] ?? 'Article' }} — {{ $item['quantity'] ?? '' }} {{ $item['unit'] ?? '' }}</li>@endforeach</ul></td>
    <td>{{ number_format((float) ($allocation->snapshot['items_subtotal'] ?? 0), 2, ',', ' ') }} {{ $receipt->currency }}</td>
    <td>{{ number_format((float) ($allocation->snapshot['delivery_fee'] ?? 0), 2, ',', ' ') }} {{ $receipt->currency }}</td>
    <td>{{ number_format((float) ($allocation->snapshot['grand_total'] ?? $allocation->amount), 2, ',', ' ') }} {{ $receipt->currency }}</td>
    <td>{{ number_format((float) $allocation->amount, 2, ',', ' ') }} {{ $receipt->currency }}</td>
</tr>
@endforeach
</tbody></table></div></div>
@endsection