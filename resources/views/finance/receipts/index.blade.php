@extends('layouts.customer')

@section('title', 'Reçus COD')

@section('content')
<div class="page-header"><div><h1>Reçus de paiement</h1><p class="muted">Justificatifs des encaissements à la livraison</p></div></div>
<div class="card"><div class="table-wrap"><table>
<thead><tr><th>Référence</th><th>Type</th><th>Date</th><th>Montant encaissé</th><th></th></tr></thead><tbody>
@forelse($receipts as $receipt)
<tr><td>{{ $receipt->number }}</td><td>{{ $receipt->receipt_type === 'final' ? 'Final consolidé' : 'Partiel' }}</td><td>{{ $receipt->issued_at?->format('d/m/Y H:i') }}</td><td>{{ number_format((float) $receipt->amount, 2, ',', ' ') }} {{ $receipt->currency }}</td><td><a href="{{ route('customer.finance.receipts.show', $receipt) }}">Consulter</a></td></tr>
@empty<tr><td colspan="5">Aucun reçu disponible.</td></tr>@endforelse
</tbody></table></div>{{ $receipts->links() }}</div>
@endsection