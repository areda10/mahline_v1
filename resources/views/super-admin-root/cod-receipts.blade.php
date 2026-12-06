@extends('layouts.root')

@section('title', 'Encaissements COD')

@section('content')
<div class="page-header">
    <div><h1>Encaissements COD</h1><p class="muted">Consultation globale et en lecture seule des reçus émis par Finance.</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.finance.invoices.index') }}">Factures</a>
</div>
<div class="card">
    <form method="GET" class="form-grid">
        <label>Recherche (client / identifiant reçu)<input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
        <label>Du<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label>Au<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
        <div class="actions"><button class="button" type="submit">Filtrer</button><a class="button button-secondary" href="{{ route('root.backoffice.cod-receipts.index') }}">Réinitialiser</a></div>
    </form>
</div>
<div class="card table-wrap">
<table><thead><tr><th>Reçu</th><th>Client</th><th>Montant encaissé</th><th>Ventilations</th><th>Date d'émission</th></tr></thead><tbody>
@forelse($receipts as $receipt)
    @php($customer = $customers->get((string) $receipt->customer_id))
    <tr>
        <td><code>{{ $receipt->getKey() }}</code></td>
        <td>{{ $customer?->display_name ?? 'Client' }}<div class="muted">{{ $customer?->email ?? '' }}</div></td>
        <td><strong>{{ mahline_money($receipt->amount) }}</strong></td>
        <td>{{ $receipt->allocations->count() }}<details><summary>Détail</summary>@foreach($receipt->allocations as $allocation)<div>{{ mahline_money($allocation->amount) }} <small class="muted">{{ $allocation->snapshot['order_reference'] ?? $allocation->snapshot['cooperative_order_reference'] ?? '' }}</small></div>@endforeach</details></td>
        <td>{{ $receipt->issued_at?->format('d/m/Y H:i') ?? '—' }}</td>
    </tr>
@empty
    <tr><td colspan="5" class="empty">Aucun encaissement enregistré.</td></tr>
@endforelse
</tbody></table>
{{ $receipts->links() }}
</div>
@endsection
