<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>Bon de livraison {{ $details->cooperativeOrderReference }}</title>
    <style>
        @page { margin: 32px 36px 48px; }
        body { font-family: DejaVu Sans, sans-serif; color: #202938; font-size: 10px; direction: {{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}; }
        h1 { font-size: 22px; margin: 0 0 6px; }
        h2 { font-size: 13px; margin: 18px 0 8px; }
        .muted { color: #667085; }
        .mahline-pdf-logo { width: 170px; height: auto; display: block; margin: 0 0 8px; }
.pdf-brand { margin-bottom: 8px; }
.header { border-bottom: 2px solid #26364a; padding-bottom: 14px; margin-bottom: 16px; }
        .meta { width: 100%; margin: 12px 0; }
        .meta td { vertical-align: top; width: 50%; padding: 4px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .items th { background: #eef2f6; text-align: start; }
        .items th, .items td { border-bottom: 1px solid #d9e0e8; padding: 8px 6px; text-align: start; }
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
        <div class="pdf-brand">@if($logoDataUri ?? false)<img class="mahline-pdf-logo" src="{{ $logoDataUri }}" alt="MAHLINE">@else<span>MAHLINE</span>@endif<span class="muted">{{ __('delivery.pdf_logistics') }}</span></div>
        <h1>{{ __('delivery.pdf_delivery_note') }}</h1>
        <div>{{ __('delivery.pdf_mission') }} {{ $mission->getKey() }} — {{ __('delivery.pdf_generated') }} {{ now()->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</div>
        <div class="muted">{{ __('delivery.pdf_delivered_on') }} {{ $mission->delivered_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</div>
    </div>

    <table class="meta">
        <tr>
            <td>
                <strong>{{ __('delivery.pdf_customer_order') }}</strong><br>{{ $details->orderReference }}<br>
                <strong>{{ __('delivery.pdf_suborder') }}</strong><br>{{ $details->cooperativeOrderReference }}
            </td>
            <td>
                <strong>{{ __('delivery.pdf_sender_coop') }}</strong><br>{{ $details->cooperativeName }}<br>
                <strong>{{ __('delivery.status_column') }}</strong><br>{{ __('delivery.pdf_delivered_status') }}
            </td>
        </tr>
        <tr>
            <td>
                <strong>{{ __('delivery.pdf_customer') }}</strong><br>{{ $details->customerName }}<br>
                <strong>{{ __('delivery.phone') }}</strong><br>{{ $details->customerTelephone ?? '—' }}
            </td>
            <td>
                <strong>{{ __('delivery.pdf_delivery_address') }}</strong><br>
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

    <h2>{{ __('delivery.pdf_delivered_items') }}</h2>
    <table class="items">
        <thead>
            <tr><th>{{ __('delivery.pdf_article_reference') }}</th><th>{{ __('delivery.quantity') }}</th><th class="num">{{ __('delivery.pdf_unit_price') }}</th><th class="num">{{ __('delivery.pdf_line_total') }}</th></tr>
        </thead>
        <tbody>
        @foreach($details->items as $item)
            <tr>
                <td>
                    <strong>{{ $item['name'] }}</strong>
                    @if(!empty($item['variant']))<div class="muted">{{ $item['variant'] }}</div>@endif
                    @if(!empty($item['reference']))<div class="muted">{{ __('delivery.pdf_reference') }} : {{ $item['reference'] }}</div>@endif
                    @if(!empty($item['reference_value']))<div class="muted">{{ __('delivery.pdf_content_value') }} : {{ mahline_quantity($item['reference_value'], $item['unit_code'] ?? $item['unit']) }} {{ $item['unit'] }}</div>@endif
                </td>
                <td>{{ mahline_quantity($item['quantity'], 'u') }} {{ __('delivery.pdf_piece') }}</td>
                <td class="num">{{ mahline_money($item['unit_price'], 'MAD') }}</td>
                <td class="num">{{ mahline_money($item['line_total'], 'MAD') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ __('delivery.pdf_items_total') }}</td><td class="num">{{ mahline_money($details->itemsSubtotal, 'MAD') }}</td></tr>
        <tr><td>{{ __('delivery.pdf_delivery_price') }}</td><td class="num">{{ mahline_money($details->deliveryFee, 'MAD') }}</td></tr>
        <tr class="grand"><td>{{ __('delivery.pdf_suborder_total') }}</td><td class="num">{{ mahline_money($details->grandTotal, 'MAD') }}</td></tr>
        <tr><td>{{ __('delivery.pdf_cod_collected') }}</td><td class="num">{{ mahline_money($mission->cod_collected_amount, 'MAD') }}</td></tr>
    </table>

    <table class="signature">
        <tr><td>{{ __('delivery.pdf_customer_signature') }}<br><br>____________________________</td><td>{{ __('delivery.pdf_carrier_signature') }}<br><br>____________________________</td></tr>
    </table>
    <footer>{{ __('delivery.pdf_footer_note') }}</footer>
</body>
</html>
