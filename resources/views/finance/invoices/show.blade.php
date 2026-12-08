@extends(request()->routeIs('customer.*') ? 'layouts.customer' : (auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin'))

@section('title', __('finance.invoice').' '.$invoice->number)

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
        <h1>{{ __('finance.invoice') }} {{ $invoice->number }}</h1>
        <p class="muted">
            {{ __('finance.order') }} {{ $invoice->snapshot['order_reference'] ?? '—' }}
            — {{ $invoice->snapshot['cooperative_name'] ?? __('finance.cooperative') }}
        </p>
    </div>
    <div class="actions">
        <a class="button button-secondary" href="{{ route($customerSpace ? 'customer.finance.invoices.index' : 'backoffice.finance.invoices.index') }}">{{ __('finance.back_to_invoices') }}</a>
        <a class="button" href="{{ route($customerSpace ? 'customer.finance.invoices.pdf' : 'backoffice.finance.invoices.pdf', $invoice->getKey()) }}">
            {{ __('finance.download_invoice_pdf') }}
        </a>
    </div>
</div>

<section class="card" aria-label="{{ __('finance.invoice_summary') }}">
    <div class="invoice-summary-grid">
        <div class="invoice-summary-item">
            <span>{{ __('finance.pdf_customer') }}</span>
            <strong>{{ $invoice->snapshot['customer_name'] ?? '—' }}</strong>
            <small>{{ $invoice->snapshot['customer_email'] ?? '' }}</small>
        </div>
        <div class="invoice-summary-item">
            <span>{{ __('finance.issue_date') }}</span>
            <strong>{{ $invoice->issued_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</strong>
        </div>
        <div class="invoice-summary-item">
            <span>{{ __('finance.total_items') }}</span>
            <strong>{{ mahline_money($invoice->items_subtotal, $invoice->currency) }}</strong>
        </div>
        <div class="invoice-summary-item">
            <span >{{ __('finance.delivery') }}</span>
            <strong>{{ mahline_money($invoice->delivery_fee, $invoice->currency) }}</strong>
        </div>
        <div class="invoice-summary-item">
            <span>{{ __('finance.total_to_pay') }}</span>
            <strong>{{ mahline_money($invoice->grand_total, $invoice->currency) }}</strong>
        </div>
    </div>
</section>

<section class="card">
    <h2>{{ __('finance.item_details') }}</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('finance.item') }}</th>
                    <th scope="col">{{ __('finance.quantity') }}</th>
                    <th scope="col">{{ __('finance.unit_price') }}</th>
                    <th scope="col">{{ __('finance.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->lines as $line)
                    <tr>
                        <td>
                            <span class="invoice-line-name">{{ $line->snapshot['product']['product_name'] ?? $line->snapshot['product']['name'] ?? __('finance.item') }}</span>
                            @if(!empty($line->snapshot['product']['variant_label']))
                                <span class="invoice-line-variant">{{ $line->snapshot['product']['variant_label'] }}</span>
                            @endif
                            @if(!empty($line->snapshot['product']['reference_value']))
                                <span class="invoice-line-variant">{{ __('finance.pdf_reference') }} : {{ mahline_quantity($line->snapshot['product']['reference_value'], $line->unit) }} {{ $line->unit }}</span>
                            @endif
                        </td>
                        <td>{{ mahline_quantity($line->quantity, 'u') }} {{ __('finance.pieces') }}</td>
                        <td>{{ mahline_money($line->unit_price, $invoice->currency) }}</td>
                        <td><strong>{{ mahline_money($line->line_total, $invoice->currency) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">{{ __('finance.no_invoice_items') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
