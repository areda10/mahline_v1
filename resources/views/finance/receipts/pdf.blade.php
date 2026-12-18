<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('finance.payment_receipt') }} {{ $receipt->number }}</title>
    <style>
        @page { margin: 34px 38px 50px; }
        body { font-family: DejaVu Sans, sans-serif; color: #202938; font-size: 10px; direction: {{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}; }
        h1 { font-size: 22px; margin: 0 0 6px; }
        .muted { color: #667085; }
        .logo { width: 165px; height: auto; display: block; margin-bottom: 8px; }
        .header { border-bottom: 2px solid #26364a; padding-bottom: 16px; margin-bottom: 20px; }
        .meta { width: 100%; margin: 18px 0; border-collapse: collapse; }
        .meta td { vertical-align: top; width: 50%; padding: 7px 0; text-align: start; }
        table.breakdown { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .breakdown thead { display: table-header-group; }
        .breakdown tr { page-break-inside: avoid; }
        .breakdown th { background: #eef2f6; }
        .breakdown th, .breakdown td { border-bottom: 1px solid #d9e0e8; padding: 8px 6px; text-align: start; vertical-align: top; }
        .num { text-align: end !important; white-space: nowrap; }
        .items { margin: 0; padding-inline-start: 14px; }
        .items li { margin-bottom: 3px; }
        .total { font-size: 14px; font-weight: bold; }
        footer { margin-top: 30px; color: #667085; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        @if($logoDataUri ?? false)<img class="logo" src="{{ $logoDataUri }}" alt="MAHLINE">@endif
        <div class="muted">{{ __('finance.receipt_proof') }}</div>
        <h1>{{ __('finance.payment_receipt') }} — {{ $receipt->number }}</h1>
        <div class="muted">{{ __('finance.issued_date') }} : {{ $receipt->issued_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</div>
    </div>

    <table class="meta">
        <tr>
            <td><strong>{{ __('finance.receipt_number') }}</strong><br>{{ $receipt->number }}</td>
            <td><strong>{{ __('finance.type') }}</strong><br>{{ $receipt->receipt_type === 'final' ? __('finance.final_receipt') : __('finance.partial_receipt') }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('finance.order') }}</strong><br>{{ $receipt->snapshot['order_reference'] ?? '—' }}</td>
            <td class="total"><strong>{{ __('finance.total_collected') }}</strong><br>{{ mahline_money($receipt->amount, $receipt->currency) }}</td>
        </tr>
    </table>

    <h2>{{ __('finance.suborder_breakdown') }}</h2>
    <table class="breakdown">
        <thead>
            <tr>
                <th>{{ __('finance.suborder') }}</th>
                <th>{{ __('finance.items') }}</th>
                <th class="num">{{ __('finance.items_amount') }}</th>
                <th class="num">{{ __('finance.delivery') }}</th>
                <th class="num">{{ __('finance.total_due') }}</th>
                <th class="num">{{ __('finance.amount_collected') }}</th>
            </tr>
        </thead>
        <tbody>
        @forelse($receipt->allocations as $allocation)
            <tr>
                <td>{{ $allocation->snapshot['cooperative_order_reference'] ?? $allocation->cooperative_order_id }}</td>
                <td>
                    <ul class="items">
                    @foreach(($allocation->snapshot['items'] ?? []) as $item)
                        <li>{{ $item['name'] ?? __('finance.item') }} — {{ mahline_quantity($item['quantity'] ?? 0, $item['unit'] ?? null) }} {{ $item['unit'] ?? '' }}</li>
                    @endforeach
                    </ul>
                </td>
                <td class="num">{{ mahline_number($allocation->snapshot['items_subtotal'] ?? 0, 2) }} {{ $receipt->currency }}</td>
                <td class="num">{{ mahline_number($allocation->snapshot['delivery_fee'] ?? 0, 2) }} {{ $receipt->currency }}</td>
                <td class="num">{{ mahline_number($allocation->snapshot['grand_total'] ?? $allocation->amount, 2) }} {{ $receipt->currency }}</td>
                <td class="num"><strong>{{ mahline_number($allocation->amount, 2) }} {{ $receipt->currency }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="6">{{ __('finance.no_breakdown') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <footer>MAHLINE — {{ __('finance.payment_receipt') }} {{ $receipt->number }}</footer>
</body>
</html>
