@extends(request()->routeIs('customer.*') ? 'layouts.customer' : 'layouts.admin')

@section('title', 'Facture '.$invoice->number)

@section('content')
<div class="page-header"><div><h1>Facture {{ $invoice->number }}</h1><p class="muted">Commande {{ $invoice->snapshot['order_reference'] ?? '—' }} — {{ $invoice->snapshot['cooperative_name'] ?? 'Coopérative' }}</p></div></div>
<div class="card">
    <p><a class="btn btn-primary" href="{{ route(request()->routeIs('customer.*') ? 'customer.finance.invoices.pdf' : 'backoffice.finance.invoices.pdf', $invoice->getKey()) }}">Télécharger la facture PDF</a></p>
    <p><strong>Date d'émission :</strong> {{ $invoice->issued_at?->format('d/m/Y H:i') }}</p>
    <p><strong>Montant des articles :</strong> {{ number_format((float) $invoice->items_subtotal, 2, ',', ' ') }} {{ $invoice->currency }}</p>
    <p><strong>Livraison :</strong> {{ number_format((float) $invoice->delivery_fee, 2, ',', ' ') }} {{ $invoice->currency }}</p>
    <p><strong>Total :</strong> {{ number_format((float) $invoice->grand_total, 2, ',', ' ') }} {{ $invoice->currency }}</p>
</div>
<div class="card"><h2>Détail des articles</h2><div class="table-wrap"><table>
<thead><tr><th>Article</th><th>Quantité</th><th>Prix unitaire</th><th>Total</th></tr></thead><tbody>
@foreach($invoice->lines as $line)
<tr><td>{{ $line->snapshot['product']['product_name'] ?? $line->snapshot['product']['name'] ?? 'Article' }}</td><td>{{ $line->quantity }} {{ $line->unit }}</td><td>{{ number_format((float) $line->unit_price, 2, ',', ' ') }}</td><td>{{ number_format((float) $line->line_total, 2, ',', ' ') }}</td></tr>
@endforeach
</tbody></table></div></div>
@endsection