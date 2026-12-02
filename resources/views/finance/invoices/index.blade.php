@extends(request()->routeIs('customer.*') ? 'layouts.customer' : (auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin'))

@section('title', 'Factures')

@section('content')
@push('styles')
<style>
.invoice-filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:14px}
.invoice-filter-grid label{display:flex;flex-direction:column;gap:6px;min-width:0}
.invoice-filter-actions{display:flex;align-items:flex-end;gap:8px;flex-wrap:wrap}
.invoice-filter-actions .button{min-height:42px}
@media(max-width:680px){.invoice-filter-actions{display:grid;grid-template-columns:1fr}.invoice-filter-actions .button{width:100%;text-align:center}}
</style>
@endpush
<div class="page-header">
    <div>
        <h1>{{ request()->routeIs('customer.*') ? 'Mes factures' : 'Factures' }}</h1>
        <p class="muted">Retrouvez les factures, leurs commandes et les montants correspondants.</p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ url()->current() }}" class="form-grid invoice-filter-grid">
        <label>
            Recherche facture / commande
            <input type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="N° facture ou référence commande">
        </label>
        <label>
            Coopérative
            <input type="search" name="cooperative" value="{{ request('cooperative') }}" maxlength="120" placeholder="Nom de la coopérative">
        </label>
        <label>
            Statut
            <input type="search" name="status" value="{{ request('status') }}" maxlength="40" placeholder="Ex. issued">
        </label>
        <label>
            Émise à partir du
            <input type="date" name="issued_from" value="{{ request('issued_from') }}">
        </label>
        <label>
            Émise jusqu'au
            <input type="date" name="issued_to" value="{{ request('issued_to') }}">
        </label>
        <label>
            Montant TTC min. (MAD)
            <input type="number" name="amount_min" min="0" step="0.01" inputmode="decimal" value="{{ request('amount_min') }}" placeholder="0.00">
        </label>
        <label>
            Montant TTC max. (MAD)
            <input type="number" name="amount_max" min="0" step="0.01" inputmode="decimal" value="{{ request('amount_max') }}" placeholder="—">
        </label>
        <div class="actions invoice-filter-actions">
            <button class="button" type="submit">Appliquer les filtres</button>
            <a class="button button-secondary" href="{{ url()->current() }}">Tout effacer</a>
        </div>
    </form>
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
                        <td><strong>{{ mahline_money($invoice->grand_total, $invoice->currency) }}</strong></td>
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
            {{ $invoices->withQueryString()->links() }}
        </div>
    @endif
</div>
@endsection
