@extends(request()->routeIs('customer.*') ? 'layouts.customer' : (auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin'))

@section('title', 'Facture '.$invoice->number)

@push('styles')
<style>
    .invoice-summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px}
    .invoice-summary-item{padding:15px;border:1px solid #e2eae5;border-radius:10px;background:#f8fbf9;min-width:0}
    .invoice-summary-item span{display:block;color:#65736e;font-size:13px;margin-bottom:6px}
    .invoice-summary-item strong{display:block;color:#153d34;font-size:19px;overflow-wrap:anywhere}
    .invoice-line-name{font-weight:700}
    .invoice-line-variant{display:block;margin-top:4px;color:#65736e;font-size:13px}
</style>
@endpush

@section('content')
@php($customerSpace = request()->routeIs('customer.*'))

<div class="page-header">
    <div>
        <h1>Facture {{ $invoice->number }}</h1>
        <p class="muted">
            Commande {{ $invoice->snapshot['order_reference'] ?? '—' }}
            — {{ $invoice->snapshot['cooperative_name'] ?? 'Coopérative' }}
        </p>
    </div>
    <div class="actions">
        <a class="button button-secondary" href="{{ route($customerSpace ? 'customer.finance.invoices.index' : 'backoffice.finance.invoices.index') }}">Retour aux factures</a>
        <a class="button" href="{{ route($customerSpace ? 'customer.finance.invoices.pdf' : 'backoffice.finance.invoices.pdf', $invoice->getKey()) }}">
            Télécharger la facture PDF
        </a>
    </div>
</div>

<section class="card" aria-label="Résumé de la facture">
    <div class="invoice-summary-grid">
        <div class="invoice-summary-item">
            <span>Date d’émission</span>
            <strong>{{ $invoice->issued_at?->format('d/m/Y à H:i') ?? '—' }}</strong>
        </div>
        <div class="invoice-summary-item">
            <span>Total des articles</span>
            <strong>{{ number_format((float) $invoice->items_subtotal, 2, ',', ' ') }} {{ $invoice->currency }}</strong>
        </div>
        <div class="invoice-summary-item">
            <span>Livraison</span>
            <strong>{{ number_format((float) $invoice->delivery_fee, 2, ',', ' ') }} {{ $invoice->currency }}</strong>
        </div>
        <div class="invoice-summary-item">
            <span>Total à payer</span>
            <strong>{{ number_format((float) $invoice->grand_total, 2, ',', ' ') }} {{ $invoice->currency }}</strong>
        </div>
    </div>
</section>

<section class="card">
    <h2>Détail des articles</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">Article</th>
                    <th scope="col">Quantité</th>
                    <th scope="col">Prix unitaire</th>
                    <th scope="col">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->lines as $line)
                    <tr>
                        <td>
                            <span class="invoice-line-name">{{ $line->snapshot['product']['product_name'] ?? $line->snapshot['product']['name'] ?? 'Article' }}</span>
                            @if(!empty($line->snapshot['product']['variant_label']))
                                <span class="invoice-line-variant">{{ $line->snapshot['product']['variant_label'] }}</span>
                            @endif
                        </td>
                        <td>{{ $line->quantity }} {{ $line->unit }}</td>
                        <td>{{ number_format((float) $line->unit_price, 2, ',', ' ') }} {{ $invoice->currency }}</td>
                        <td><strong>{{ number_format((float) $line->line_total, 2, ',', ' ') }} {{ $invoice->currency }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Aucun article n’est enregistré sur cette facture.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
