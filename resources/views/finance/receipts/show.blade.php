@extends('layouts.customer')

@section('title', 'Reçu '.$receipt->number)

@section('content')
<style>
    .receipt-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
    .receipt-header h1{margin:0 0 6px;overflow-wrap:anywhere}
    .receipt-type{display:inline-flex;align-items:center;padding:6px 10px;border-radius:999px;background:#e8f3ee;color:#17604c;font-size:13px;font-weight:700}
    .receipt-card-title{margin:0 0 14px;color:#153d34;font-size:18px}
    .receipt-summary{width:100%;border-collapse:collapse}
    .receipt-summary th,.receipt-summary td{padding:12px 14px;border-bottom:1px solid #e7ede9;text-align:left;vertical-align:top}
    .receipt-summary th{width:34%;color:#65736e;font-weight:600;background:#f8faf9}
    .receipt-summary tr:last-child th,.receipt-summary tr:last-child td{border-bottom:0}
    .receipt-summary .receipt-total td{font-size:20px;font-weight:800;color:#145c45}
    .receipt-breakdown{width:100%;border-collapse:collapse}
    .receipt-breakdown th,.receipt-breakdown td{padding:12px 10px;border-bottom:1px solid #e7ede9;text-align:left;vertical-align:top}
    .receipt-breakdown thead th{background:#f3f7f5;color:#52635c;font-size:12px;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap}
    .receipt-breakdown tbody tr:last-child td{border-bottom:0}
    .receipt-breakdown .amount{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
    .receipt-items{margin:0;padding-left:18px;min-width:150px}
    .receipt-items li+li{margin-top:5px}
    .receipt-ref{overflow-wrap:anywhere;font-weight:700}
    @media(max-width:640px){
        .receipt-summary th,.receipt-summary td{padding:10px 8px}
        .receipt-summary th{width:38%}
        .receipt-breakdown{min-width:760px}
        .receipt-header{margin-bottom:14px}
    }
</style>

<div class="receipt-header">
    <div>
        <h1>Reçu de paiement</h1>
        <p class="muted" style="margin:0">Justificatif de l'encaissement effectué à la livraison</p>
    </div>
    <span class="receipt-type">{{ $receipt->receipt_type === 'final' ? 'Reçu final consolidé' : 'Reçu partiel de livraison' }}</span>
</div>

<section class="card">
    <h2 class="receipt-card-title">Récapitulatif du reçu</h2>
    <div class="table-wrap">
        <table class="receipt-summary">
            <tbody>
                <tr>
                    <th scope="row">N° du reçu</th>
                    <td class="receipt-ref">{{ $receipt->number }}</td>
                </tr>
                <tr>
                    <th scope="row">Commande</th>
                    <td>{{ $receipt->snapshot['order_reference'] ?? '—' }}</td>
                </tr>
                <tr>
                    <th scope="row">Date d'émission</th>
                    <td>{{ $receipt->issued_at?->format('d/m/Y à H:i') ?? '—' }}</td>
                </tr>
                <tr class="receipt-total">
                    <th scope="row">Total encaissé</th>
                    <td>{{ number_format((float) $receipt->amount, 2, ',', ' ') }} {{ $receipt->currency }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <h2 class="receipt-card-title">Détail des montants par sous-commande</h2>
    <div class="table-wrap">
        <table class="receipt-breakdown">
            <thead>
                <tr>
                    <th scope="col">Sous-commande</th>
                    <th scope="col">Articles</th>
                    <th scope="col" class="amount">Montant articles</th>
                    <th scope="col" class="amount">Livraison</th>
                    <th scope="col" class="amount">Total dû</th>
                    <th scope="col" class="amount">Montant encaissé</th>
                </tr>
            </thead>
            <tbody>
                @forelse($receipt->allocations as $allocation)
                    <tr>
                        <td class="receipt-ref">{{ $allocation->snapshot['cooperative_order_reference'] ?? $allocation->cooperative_order_id }}</td>
                        <td>
                            <ul class="receipt-items">
                                @foreach(($allocation->snapshot['items'] ?? []) as $item)
                                    <li>{{ $item['name'] ?? 'Article' }} — {{ $item['quantity'] ?? '' }} {{ $item['unit'] ?? '' }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="amount">{{ number_format((float) ($allocation->snapshot['items_subtotal'] ?? 0), 2, ',', ' ') }} {{ $receipt->currency }}</td>
                        <td class="amount">{{ number_format((float) ($allocation->snapshot['delivery_fee'] ?? 0), 2, ',', ' ') }} {{ $receipt->currency }}</td>
                        <td class="amount">{{ number_format((float) ($allocation->snapshot['grand_total'] ?? $allocation->amount), 2, ',', ' ') }} {{ $receipt->currency }}</td>
                        <td class="amount"><strong>{{ number_format((float) $allocation->amount, 2, ',', ' ') }} {{ $receipt->currency }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted">Aucune ventilation disponible pour ce reçu.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="muted" style="margin:12px 0 0;font-size:13px">Sur téléphone, faites défiler le tableau horizontalement pour consulter toutes les colonnes.</p>
</section>
@endsection
