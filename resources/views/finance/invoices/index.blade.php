@extends(request()->routeIs('customer.*') ? 'layouts.customer' : 'layouts.admin')

@section('title', 'Factures')

@section('content')
<div class="page-header"><div><h1>Factures</h1><p class="muted">Factures commerciales par sous-commande coopérative</p></div></div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Numéro</th><th>Commande</th><th>Émise le</th><th>Total</th><th>État</th><th></th></tr></thead>
        <tbody>
        @forelse($invoicesByOrder as $orderInvoices)
            <tr><th colspan="6">Commande {{ $orderInvoices->first()->snapshot['order_reference'] ?? $orderInvoices->first()->order_id }}</th></tr>
            @foreach($orderInvoices as $invoice)
                <tr>
                    <td>{{ $invoice->number }}</td>
                    <td>{{ $invoice->snapshot['cooperative_order_reference'] ?? 'Sous-commande' }} — {{ $invoice->snapshot['cooperative_name'] ?? 'Coopérative' }}</td>
                    <td>{{ $invoice->issued_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ number_format((float) $invoice->grand_total, 2, ',', ' ') }} {{ $invoice->currency }}</td>
                    <td>{{ $invoice->status }}</td>
                    <td><a href="{{ route(request()->routeIs('customer.*') ? 'customer.finance.invoices.show' : 'backoffice.finance.invoices.show', $invoice) }}">Consulter</a></td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="6">Aucune facture disponible.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $invoices->links() }}
</div>
@endsection