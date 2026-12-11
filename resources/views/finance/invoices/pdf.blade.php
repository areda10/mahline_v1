<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('finance.invoice') }} {{ $invoice->number }}</title>
    <style>
        @page { margin: 34px 38px 50px; }
        body { font-family: DejaVu Sans, sans-serif; color: #202938; font-size: 10px; direction: {{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}; }
        h1 { font-size: 23px; margin: 0 0 6px; }
        .muted { color: #667085; }
        .mahline-pdf-logo { width: 170px; height: auto; display: block; margin: 0 0 8px; }
        .pdf-brand { margin-bottom: 8px; }
        .header { border-bottom: 2px solid #26364a; padding-bottom: 16px; margin-bottom: 20px; }
        .meta { width: 100%; margin: 18px 0; }
        .meta td { vertical-align: top; width: 50%; padding: 4px 0; text-align: start; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .totals { page-break-inside: avoid; }
        .items th { background: #eef2f6; text-align: start; }
        .items th, .items td { border-bottom: 1px solid #d9e0e8; padding: 9px 7px; text-align: start; }
        .num { text-align: end !important; }
        .totals { width: 48%; margin: 18px 0 0 auto; border-collapse: collapse; }
        .totals td { padding: 6px; border-bottom: 1px solid #e4e7ec; text-align: start; }
        .grand { font-weight: bold; font-size: 13px; }
        footer { margin-top: 34px; color: #667085; font-size: 8px; }
        html[dir=rtl] .totals { margin: 18px auto 0 0; }
    </style>
</head>
<body>
    <div class="header">
        <div class="pdf-brand">@if($logoDataUri ?? false)<img class="mahline-pdf-logo" src="{{ $logoDataUri }}" alt="MAHLINE">@endif<span class="muted">{{ __('finance.pdf_billing') }}</span></div>
        <h1>{{ __('finance.pdf_invoice_title', ['number' => $invoice->number]) }}</h1>
        <div class="muted">{{ __('finance.pdf_issued_on', ['date' => $invoice->issued_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—']) }}</div>
    </div>
    <table class="meta">
        <tr>
            <td><strong>{{ __('finance.cooperative') }}</strong><br>{{ $invoice->snapshot['cooperative_name'] ?? '—' }}</td>
            <td><strong>{{ __('finance.pdf_customer') }}</strong><br>{{ $invoice->snapshot['customer_name'] ?? __('finance.pdf_customer') }}<br>{{ $invoice->snapshot['customer_email'] ?? '' }}<br>{{ $invoice->snapshot['customer_telephone'] ?? $invoice->snapshot['customer_phone'] ?? '' }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('finance.order') }}</strong><br>{{ $invoice->snapshot['order_reference'] ?? '—' }}</td>
            <td><strong>{{ __('finance.suborder') }}</strong><br>{{ $invoice->snapshot['cooperative_order_reference'] ?? '—' }}</td>
        </tr>
        @if(!empty($invoice->snapshot['delivery_address']))
        @php($deliveryAddress = $invoice->snapshot['delivery_address'])
        <tr>
            <td colspan="2">
                <strong>{{ __('finance.pdf_delivery_address') }}</strong><br>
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
        <thead><tr><th>{{ __('finance.item') }}</th><th>{{ __('finance.quantity') }}</th><th class="num">{{ __('finance.unit_price') }}</th><th class="num">{{ __('finance.total') }}</th></tr></thead>
        <tbody>
        @foreach($invoice->lines as $line)
            <tr>
                <td>
                    {{ $line->snapshot['product']['product_name'] ?? $line->snapshot['product']['name'] ?? __('finance.item') }}
                    @if(!empty($line->snapshot['product']['variant_label']))
                        <div class="muted">{{ $line->snapshot['product']['variant_label'] }}</div>
                    @endif
                    @if(!empty($line->snapshot['product']['reference_value']))
                        <div class="muted">{{ __('finance.pdf_reference') }} : {{ mahline_quantity($line->snapshot['product']['reference_value'], $line->unit) }} {{ $line->unit }}</div>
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
        <tr><td>{{ __('finance.total_items') }}</td><td class="num">{{ mahline_money($invoice->items_subtotal, $invoice->currency) }}</td></tr>
        <tr><td>{{ __('finance.delivery') }}</td><td class="num">{{ mahline_money($invoice->delivery_fee, $invoice->currency) }}</td></tr>
        <tr class="grand"><td>{{ __('finance.total_to_pay') }}</td><td class="num">{{ mahline_money($invoice->grand_total, $invoice->currency) }}</td></tr>
    </table>
    <footer>{{ __('finance.pdf_footer') }}</footer>
</body>
</html>
