@extends(request()->routeIs('customer.*') ? 'layouts.customer' : (auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin'))

@section('title', __('finance.invoices'))

@section('content')
@push('styles')
<style>
.invoice-filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:14px}
.invoice-filter-grid label{display:flex;flex-direction:column;gap:6px;min-width:0}
.invoice-filter-actions{grid-column:1/-1;display:flex;align-items:center;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:2px}
.invoice-filter-actions .button{min-height:44px;min-width:150px;display:inline-flex;align-items:center;justify-content:center;text-align:center}
.invoice-table .invoice-document-action{display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;width:100%;max-width:100%;min-width:0;min-height:42px;padding:9px 12px;border:1px solid var(--border-color,#d8e0dc);border-radius:9px;text-decoration:none;font-weight:600;white-space:normal;overflow-wrap:anywhere;text-align:center;}
.invoice-table td,.invoice-table th{vertical-align:middle}
@media(max-width:680px){
.invoice-filter-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));justify-content:stretch}
.invoice-filter-actions .button{width:100%;min-width:0;padding-inline:10px}

/* Override the shared .table-wrap table min-width: mobile invoices render as cards. */
.invoice-table-wrap{width:100%;max-width:100%;min-width:0;overflow:visible!important}
.invoice-table-wrap>.invoice-table,
.invoice-table-wrap table.invoice-table{display:block!important;width:100%!important;min-width:0!important;max-width:100%!important;table-layout:fixed}
.invoice-table thead{display:none}
.invoice-table tbody{display:grid!important;grid-template-columns:minmax(0,1fr);gap:12px;width:100%;min-width:0}
.invoice-table tbody tr{display:grid!important;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px;width:100%;min-width:0;max-width:100%;box-sizing:border-box;padding:14px;border:1px solid var(--border-color,#d8e0dc);border-radius:12px;background:var(--surface,#fff)}
.invoice-table tbody td{display:flex!important;flex-direction:column;gap:5px;min-width:0!important;width:auto;max-width:100%;box-sizing:border-box;padding:0;border:0;overflow-wrap:anywhere;word-break:break-word}
.invoice-table tbody td:first-child,.invoice-table tbody td:nth-child(2),.invoice-table tbody td:nth-child(3),.invoice-table tbody td:nth-child(4),.invoice-table tbody td:nth-child(7),.invoice-table tbody td:last-child{grid-column:1/-1}
.invoice-table tbody td:nth-child(5),.invoice-table tbody td:nth-child(6){grid-column:auto}
.invoice-table tbody td:last-child{padding-top:8px;border-top:1px solid var(--border-color,#d8e0dc)}
.invoice-table tbody td::before{content:attr(data-label);font-size:.78rem;color:var(--text-muted,#65737e);font-weight:600}
.invoice-table tbody td:last-child::before{content:"{{ __('finance.document') }}"}
.invoice-table tbody td[colspan]::before{content:none}
.invoice-table .invoice-document-action{display:flex!important;flex:0 1 auto;width:100%!important;max-width:100%!important;min-width:0!important;box-sizing:border-box;white-space:normal!important;overflow-wrap:anywhere;text-align:center}
}
@media(max-width:380px){.invoice-filter-actions{grid-template-columns:1fr}}
</style>
@endpush
<div class="page-header">
    <div>
        <h1>{{ request()->routeIs('customer.*') ? __('finance.my_invoices') : __('finance.invoices') }}</h1>
        <p class="muted">{{ __('finance.invoice_intro') }}</p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ url()->current() }}" class="form-grid invoice-filter-grid">
        <label>
            {{ __('finance.invoice_search') }}
            <input type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="{{ __('finance.invoice_search_placeholder') }}">
        </label>
        <label>
            {{ __('finance.cooperative') }}
            <input type="search" name="cooperative" value="{{ request('cooperative') }}" maxlength="120" placeholder="{{ __('finance.cooperative_placeholder') }}">
        </label>
        <label>
            {{ __('finance.status') }}
            <input type="search" name="status" value="{{ request('status') }}" maxlength="40" placeholder="{{ __('finance.status_placeholder') }}">
        </label>
        <label>
            {{ __('finance.issued_from') }}
            <input type="date" name="issued_from" value="{{ request('issued_from') }}">
        </label>
        <label>
            {{ __('finance.issued_to') }}
            <input type="date" name="issued_to" value="{{ request('issued_to') }}">
        </label>
        <label>
            {{ __('finance.amount_min') }}
            <input type="number" name="amount_min" min="0" step="0.01" inputmode="decimal" value="{{ request('amount_min') }}" placeholder="0.00">
        </label>
        <label>
            {{ __('finance.amount_max') }}
            <input type="number" name="amount_max" min="0" step="0.01" inputmode="decimal" value="{{ request('amount_max') }}" placeholder="—">
        </label>
        <div class="actions invoice-filter-actions">
            <button class="button" type="submit">{{ __('finance.apply_filters') }}</button>
            <a class="button button-secondary" href="{{ url()->current() }}">{{ __('finance.clear_filters') }}</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap invoice-table-wrap">
        <table class="invoice-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('finance.invoice_number') }}</th>
                    <th scope="col">{{ __('finance.order') }}</th>
                    <th scope="col">{{ __('finance.pdf_customer') }}</th>
                    <th scope="col">{{ __('finance.cooperative') }}</th>
                    <th scope="col">{{ __('finance.issue_date') }}</th>
                    <th scope="col">{{ __('finance.amount_including_tax') }}</th>
                    <th scope="col">{{ __('finance.status') }}</th>
                    <th scope="col">{{ __('finance.document') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td data-label="{{ __('finance.invoice_number') }}"><strong>{{ $invoice->number }}</strong></td>
                        <td data-label="{{ __('finance.order') }}">{{ $invoice->snapshot['cooperative_order_reference'] ?? ($invoice->snapshot['order_reference'] ?? __('finance.order')) }}</td>
                        <td data-label="{{ __('finance.pdf_customer') }}">{{ $invoice->snapshot['customer_name'] ?? '—' }}<div class="muted">{{ $invoice->snapshot['customer_email'] ?? '' }}</div></td>
                        <td data-label="{{ __('finance.cooperative') }}">{{ $invoice->snapshot['cooperative_name'] ?? '—' }}</td>
                        <td data-label="{{ __('finance.issue_date') }}">{{ $invoice->issued_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                        <td data-label="{{ __('finance.amount_including_tax') }}"><strong>{{ mahline_money($invoice->grand_total, $invoice->currency) }}</strong></td>
                        <td data-label="{{ __('finance.status') }}">{{ $invoice->status === 'issued' ? __('finance.issued') : ucfirst(str_replace('_', ' ', $invoice->status)) }}</td>
                        <td>
                            <a class="invoice-document-action" href="{{ route(request()->routeIs('customer.*') ? 'customer.finance.invoices.show' : 'backoffice.finance.invoices.show', $invoice) }}">
                                {{ __('finance.view_invoice') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <strong>{{ __('finance.no_invoices') }}</strong>
                            <p class="muted">{{ __('finance.no_invoices_intro') }}</p>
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
