<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Facture {{ $invoice->number }}</title>
    <style>
        @page { margin: 34px 38px; }
        body { font-family: DejaVu Sans, sans-serif; color: #202938; font-size: 10px; }
        h1 { font-size: 23px; margin: 0 0 6px; }
        .muted { color: #667085; }
        .mahline-pdf-logo { width: 170px; height: auto; display: block; margin: 0 0 8px; }
.pdf-brand { display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }
.header { border-bottom: 2px solid #26364a; padding-bottom: 16px; margin-bottom: 20px; }
        .meta { width: 100%; margin: 18px 0; }
        .meta td { vertical-align: top; width: 50%; padding: 4px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .totals { page-break-inside: avoid; }
        .items th { background: #eef2f6; text-align: left; }
        .items th, .items td { border-bottom: 1px solid #d9e0e8; padding: 9px 7px; }
        .num { text-align: right; }
        .totals { width: 48%; margin: 18px 0 0 auto; border-collapse: collapse; }
        .totals td { padding: 6px; border-bottom: 1px solid #e4e7ec; }
        .grand { font-weight: bold; font-size: 13px; }
        footer { margin-top: 34px; color: #667085; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="pdf-brand"><img class="mahline-pdf-logo" src="{{ public_path('images/branding/mahline-logo.jpg') }}" alt="MAHLINE"><span class="muted">FACTURATION</span></div>
        <h1>FACTURE {{ $invoice->number }}</h1>
        <div class="muted">Émise le {{ $invoice->issued_at?->format('d/m/Y') }}</div>
    </div>
    <table class="meta">
        <tr>
            <td><strong>Coopérative</strong><br>{{ $invoice->snapshot['cooperative_name'] ?? '—' }}</td>
            <td><strong>Client</strong><br>{{ $invoice->snapshot['customer_name'] ?? 'Client' }}<br>{{ $invoice->snapshot['customer_email'] ?? '' }}<br>{{ $invoice->snapshot['customer_telephone'] ?? $invoice->snapshot['customer_phone'] ?? '' }}</td>
        </tr>
        <tr>
            <td><strong>Commande</strong><br>{{ $invoice->snapshot['order_reference'] ?? '—' }}</td>
            <td><strong>Sous-commande</strong><br>{{ $invoice->snapshot['cooperative_order_reference'] ?? '—' }}</td>
        </tr>
        @if(!empty($invoice->snapshot['delivery_address']))
        @php($deliveryAddress = $invoice->snapshot['delivery_address'])
        <tr>
            <td colspan="2">
                <strong>Adresse de livraison</strong><br>
                {{ trim(implode(', ', array_filter([
                    trim(($deliveryAddress['number'] ?? '').' '.($deliveryAddress['street'] ?? '')),
                    $deliveryAddress['floor'] ?? null,
                    $deliveryAddress['postal_code'] ?? null,
                    $deliveryAddress['city'] ?? null,
                    $deliveryAddress['region'] ?? null,
                    $deliveryAddress['country_name'] ?? null,
                ]))) }}
            </td>
        </tr>
        @endif
    </table>
    <table class="items">
        <thead><tr><th>Article</th><th>Quantité</th><th class="num">Prix unitaire</th><th class="num">Total</th></tr></thead>
        <tbody>
        @foreach($invoice->lines as $line)
            <tr>
                <td>
                    {{ $line->snapshot['product']['product_name'] ?? $line->snapshot['product']['name'] ?? 'Article' }}
                    @if(!empty($line->snapshot['product']['variant_label']))
                        <div class="muted">{{ $line->snapshot['product']['variant_label'] }}</div>
                    @endif
                    @if(!empty($line->snapshot['product']['reference_value']))
                        <div class="muted">Référence : {{ mahline_quantity($line->snapshot['product']['reference_value'], $line->unit) }} {{ $line->unit }}</div>
                    @endif
                </td>
                <td>{{ mahline_quantity($line->quantity, 'u') }} {{ __('finance.pieces') }}</td>
                <td class="num">{{ mahline_money($line->unit_price, $invoice->currency) }}</td>
                <td class="num">{{ mahline_money($line->line_total, $invoice->currency) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <table class="totals">
        <tr><td>Total articles</td><td class="num">{{ mahline_money($invoice->items_subtotal, $invoice->currency) }}</td></tr>
        <tr><td>Livraison</td><td class="num">{{ mahline_money($invoice->delivery_fee, $invoice->currency) }}</td></tr>
        <tr class="grand"><td>Total à payer</td><td class="num">{{ mahline_money($invoice->grand_total, $invoice->currency) }}</td></tr>
    </table>
    <footer>Document généré automatiquement par MAHLINE. Les montants et désignations reproduisent l’instantané enregistré lors de l’émission.</footer>
</body>
</html>
