@extends(request()->routeIs('customer.*') ? 'layouts.customer' : 'layouts.admin')

@section('title', 'Factures')

@section('content')
<div class="page-header">
    <div>
        <h1>Mes factures</h1>
        <p class="muted">Retrouvez vos factures et consultez leur détail.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">N° facture</th>
                    <th scope="col">Commande</th>
                    <th scope="col">Coopérative</th>
                    <th scope="col">Date d’émission</th>
                    <th scope="col">Montant TTC</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Document</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td>
                            <strong>{{ $invoice->number }}</strong>
                        </td>
                        <td>
                            {{ $invoice->snapshot['cooperative_order_reference'] ?? ($invoice->snapshot['order_reference'] ?? 'Commande') }}
                        </td>
                        <td>{{ $invoice->snapshot['cooperative_name'] ?? '—' }}</td>
                        <td>{{ $invoice->issued_at?->format('d/m/Y à H:i') ?? '—' }}</td>
                        <td>
                            <strong>{{ number_format((float) $invoice->grand_total, 2, ',', ' ') }} {{ $invoice->currency }}</strong>
                        </td>
                        <td>
                            @if($invoice->status === 'issued')
                                <span class="status-badge status-success">Émise</span>
                            @else
                                <span class="status-badge">{{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route(request()->routeIs('customer.*') ? 'customer.finance.invoices.show' : 'backoffice.finance.invoices.show', $invoice) }}"
                               class="btn btn-sm btn-outline">
                                Consulter
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">
                            <div class="empty-state">
                                <strong>Aucune facture disponible</strong>
                                <p class="muted">Vos factures apparaîtront ici après la confirmation de vos commandes par les coopératives.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($invoices->hasPages())
        <div class="pagination-wrap">
            {{ $invoices->links() }}
        </div>
    @endif
</div>
@endsection
