@extends(request()->routeIs('customer.*') ? 'layouts.customer' : (auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin'))

@section('title', 'Factures')

@section('content')
<div class="page-header">
    <div>
        <h1>{{ request()->routeIs('customer.*') ? 'Mes factures' : 'Factures' }}</h1>
        <p class="muted">Retrouvez les factures, leurs commandes et les montants correspondants.</p>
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
                        <td><strong>{{ $invoice->number }}</strong></td>
                        <td>{{ $invoice->snapshot['cooperative_order_reference'] ?? ($invoice->snapshot['order_reference'] ?? 'Commande') }}</td>
                        <td>{{ $invoice->snapshot['cooperative_name'] ?? '—' }}</td>
                        <td>{{ $invoice->issued_at?->format('d/m/Y à H:i') ?? '—' }}</td>
                        <td><strong>{{ number_format((float) $invoice->grand_total, 2, ',', ' ') }} {{ $invoice->currency }}</strong></td>
                        <td>{{ $invoice->status === 'issued' ? 'Émise' : ucfirst(str_replace('_', ' ', $invoice->status)) }}</td>
                        <td>
                            <a href="{{ route(request()->routeIs('customer.*') ? 'customer.finance.invoices.show' : 'backoffice.finance.invoices.show', $invoice) }}">
                                Consulter la facture
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <strong>Aucune facture disponible</strong>
                            <p class="muted">Les factures apparaîtront ici après la confirmation des commandes par les coopératives.</p>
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
