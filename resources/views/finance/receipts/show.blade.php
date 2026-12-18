@extends(request()->routeIs('customer.*') ? 'layouts.customer' : (auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin'))

@section('title', __('finance.payment_receipt').' '.$receipt->number)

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
        <h1>{{ __('finance.payment_receipt') }}</h1>
        <p class="muted" style="margin:0">{{ __('finance.receipt_proof') }}</p>
    </div>
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <span class="receipt-type">{{ $receipt->receipt_type === 'final' ? __('finance.final_receipt') : __('finance.partial_receipt') }}</span>
        <a class="btn btn-primary" href="{{ route(request()->routeIs('customer.*') ? 'customer.finance.receipts.pdf' : 'backoffice.finance.receipts.pdf', $receipt) }}">{{ __('finance.download_pdf') }}</a>
    </div>
</div>

<section class="card">
    <h2 class="receipt-card-title">{{ __('finance.receipt_summary') }}</h2>
    <div class="table-wrap">
        <table class="receipt-summary">
            <tbody>
                <tr>
                    <th scope="row">{{ __('finance.receipt_number') }}</th>
                    <td class="receipt-ref">{{ $receipt->number }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('finance.order') }}</th>
                    <td>{{ $receipt->snapshot['order_reference'] ?? '—' }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('finance.issued_date') }}</th>
                    <td>{{ $receipt->issued_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                </tr>
                <tr class="receipt-total">
                    <th scope="row">{{ __('finance.total_collected') }}</th>
                    <td>{{ mahline_money($receipt->amount, $receipt->currency) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <h2 class="receipt-card-title">{{ __('finance.suborder_breakdown') }}</h2>
    <div class="table-wrap">
        <table class="receipt-breakdown">
            <thead>
                <tr>
                    <th scope="col">{{ __('finance.suborder') }}</th>
                    <th scope="col">{{ __('finance.items') }}</th>
                    <th scope="col" class="amount">{{ __('finance.items_amount') }}</th>
                    <th scope="col" class="amount">{{ __('finance.delivery') }}</th>
                    <th scope="col" class="amount">{{ __('finance.total_due') }}</th>
                    <th scope="col" class="amount">{{ __('finance.amount_collected') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($receipt->allocations as $allocation)
                    <tr>
                        <td class="receipt-ref">{{ $allocation->snapshot['cooperative_order_reference'] ?? $allocation->cooperative_order_id }}</td>
                        <td>
                            <ul class="receipt-items">
                                @foreach(($allocation->snapshot['items'] ?? []) as $item)
                                    <li>{{ $item['name'] ?? __('finance.item') }} — {{ mahline_quantity($item['quantity'] ?? 0, $item['unit'] ?? null) }} {{ $item['unit'] ?? '' }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="amount">{{ mahline_number($allocation->snapshot['items_subtotal'] ?? 0, 2) }} {{ $receipt->currency }}</td>
                        <td class="amount">{{ mahline_number($allocation->snapshot['delivery_fee'] ?? 0, 2) }} {{ $receipt->currency }}</td>
                        <td class="amount">{{ mahline_number($allocation->snapshot['grand_total'] ?? $allocation->amount, 2) }} {{ $receipt->currency }}</td>
                        <td class="amount"><strong>{{ mahline_number($allocation->amount, 2) }} {{ $receipt->currency }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted">{{ __('finance.no_breakdown') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="muted" style="margin:12px 0 0;font-size:13px">{{ __('finance.scroll_table') }}</p>
</section>
@endsection
