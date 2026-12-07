<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>Bon de livraison {{ $details->cooperativeOrderReference }}</title>
    <style>
        @page { margin: 32px 36px; }
        body { font-family: DejaVu Sans, sans-serif; color: #202938; font-size: 10px; }
        h1 { font-size: 22px; margin: 0 0 6px; }
        h2 { font-size: 13px; margin: 18px 0 8px; }
        .muted { color: #667085; }
        .mahline-pdf-logo { width: 170px; height: auto; display: block; margin: 0 0 8px; }
.pdf-brand { display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }
.header { border-bottom: 2px solid #26364a; padding-bottom: 14px; margin-bottom: 16px; }
        .meta { width: 100%; margin: 12px 0; }
        .meta td { vertical-align: top; width: 50%; padding: 4px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .items th { background: #eef2f6; text-align: left; }
        .items th, .items td { border-bottom: 1px solid #d9e0e8; padding: 8px 6px; }
        .num { text-align: right; }
        .totals { width: 48%; margin: 16px 0 0 auto; border-collapse: collapse; }
        .totals td { padding: 6px; border-bottom: 1px solid #e4e7ec; }
        .grand { font-weight: bold; font-size: 13px; }
        .signature { margin-top: 42px; width: 100%; }
        .signature td { width: 50%; vertical-align: top; padding-top: 10px; }
        footer { margin-top: 24px; color: #667085; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="pdf-brand"><img class="mahline-pdf-logo" src="{{ public_path('images/branding/mahline-logo.jpg') }}" alt="MAHLINE"><span class="muted">LOGISTIQUE</span></div>
        <h1>BON DE LIVRAISON</h1>
        <div>Mission {{ $mission->getKey() }} — généré le {{ now()->format('d/m/Y H:i') }}</div>
        <div class="muted">Livraison effectuée le {{ $mission->delivered_at?->format('d/m/Y H:i') ?? '—' }}</div>
    </div>

    <table class="meta">
        <tr>
            <td>
                <strong>Commande client</strong><br>{{ $details->orderReference }}<br>
                <strong>Sous-commande</strong><br>{{ $details->cooperativeOrderReference }}
            </td>
            <td>
                <strong>Coopérative expéditrice</strong><br>{{ $details->cooperativeName }}<br>
                <strong>Statut</strong><br>Livrée
            </td>
        </tr>
        <tr>
            <td>
                <strong>Client</strong><br>{{ $details->customerName }}<br>
                <strong>Téléphone</strong><br>{{ $details->customerTelephone ?? '—' }}
            </td>
            <td>
                <strong>Adresse de livraison</strong><br>
                {{ trim(implode(', ', array_filter([
                    trim(($details->address['number'] ?? '').' '.($details->address['street'] ?? '')),
                    $details->address['floor'] ?? null,
                    $details->address['postal_code'] ?? null,
                    $details->address['city'] ?? null,
                    $details->address['region'] ?? null,
                    $details->address['country_name'] ?? $details->address['country'] ?? null,
                ]))) ?: '—' }}
            </td>
        </tr>
    </table>

    <h2>Articles livrés</h2>
    <table class="items">
        <thead>
            <tr><th>Article / référence</th><th>Quantité</th><th class="num">Prix unitaire</th><th class="num">Total</th></tr>
        </thead>
        <tbody>
        @foreach($details->items as $item)
            <tr>
                <td>
                    <strong>{{ $item['name'] }}</strong>
                    @if(!empty($item['variant']))<div class="muted">{{ $item['variant'] }}</div>@endif
                    @if(!empty($item['reference']))<div class="muted">Référence : {{ $item['reference'] }}</div>@endif
                    @if(!empty($item['reference_value']))<div class="muted">Contenance / valeur : {{ mahline_quantity($item['reference_value'], $item['unit_code'] ?? $item['unit']) }} {{ $item['unit'] }}</div>@endif
                </td>
                <td>{{ mahline_quantity($item['quantity'], 'u') }} pièce(s)</td>
                <td class="num">{{ mahline_money($item['unit_price'], 'MAD') }}</td>
                <td class="num">{{ mahline_money($item['line_total'], 'MAD') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Total articles</td><td class="num">{{ mahline_money($details->itemsSubtotal, 'MAD') }}</td></tr>
        <tr><td>Prix de livraison</td><td class="num">{{ mahline_money($details->deliveryFee, 'MAD') }}</td></tr>
        <tr class="grand"><td>Total sous-commande</td><td class="num">{{ mahline_money($details->grandTotal, 'MAD') }}</td></tr>
        <tr><td>COD encaissé</td><td class="num">{{ mahline_money($mission->cod_collected_amount, 'MAD') }}</td></tr>
    </table>

    <table class="signature">
        <tr><td>Signature du client :<br><br>____________________________</td><td>Signature du transporteur :<br><br>____________________________</td></tr>
    </table>
    <footer>Bon de livraison opérationnel. Ce document ne constitue pas une facture et ne remplace aucun document financier MAHLINE.</footer>
</body>
</html>
