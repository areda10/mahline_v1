@extends(request()->routeIs('customer.*') ? 'layouts.customer' : (auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin'))

@section('title', __('finance.receipts'))

@section('content')
@push('styles')
<style>
    .customer-receipts-card{padding:0!important;overflow:hidden}
    .customer-receipts-table{width:100%;min-width:0!important;border-collapse:separate;border-spacing:0;font-size:14px}
    .customer-receipts-table thead th{padding:15px 16px;background:#edf4f0;color:#214b3e;font-size:12px;font-weight:750;text-transform:uppercase;letter-spacing:.035em;border-bottom:2px solid #cbdcd2;text-align:left}
    .customer-receipts-table tbody td{padding:15px 16px;border-bottom:1px solid #dfe8e2;vertical-align:middle;line-height:1.45}
    .customer-receipts-table tbody tr:nth-child(even){background:#f7faf8}
    .customer-receipts-table tbody tr:hover{background:#eef6f1}
    .customer-receipts-table tbody tr:last-child td{border-bottom:0}
    .customer-receipt-number{font-weight:750;color:#174c3d;overflow-wrap:anywhere}
    .customer-receipt-type{display:inline-flex;align-items:center;max-width:100%;padding:5px 9px;border-radius:999px;background:#e7f2eb;color:#246047;font-size:12px;font-weight:700}
    .customer-receipt-amount{font-weight:750;font-variant-numeric:tabular-nums;white-space:nowrap}
    .customer-receipt-action{display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;min-width:112px;max-width:100%;min-height:42px;padding:9px 14px;border:1px solid #176b57;border-radius:9px;background:#176b57;color:#fff;text-decoration:none;font-weight:700;text-align:center;white-space:normal;overflow-wrap:anywhere}
    .customer-receipt-action:hover{background:#105342;color:#fff;text-decoration:none}
    .customer-receipts-empty{padding:28px 16px!important;text-align:center;color:#63756b}
    @media(max-width:680px){
        .customer-receipts-card{padding:0!important}
        .customer-receipts-table-wrap{width:100%;max-width:100%;min-width:0;margin:0!important;overflow:visible!important}
        .customer-receipts-table,.customer-receipts-table tbody{display:block!important;width:100%!important;min-width:0!important;max-width:100%!important}
        .customer-receipts-table thead{display:none}
        .customer-receipts-table tbody{display:grid!important;grid-template-columns:minmax(0,1fr);gap:12px;padding:12px}
        .customer-receipts-table tbody tr{display:grid!important;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:11px;width:100%;min-width:0;max-width:100%;box-sizing:border-box;padding:14px;border:1px solid #d5e2da;border-radius:13px;background:#fff;box-shadow:0 2px 7px rgba(25,65,48,.045)}
        .customer-receipts-table tbody tr:nth-child(even){background:#f8fbf9}
        .customer-receipts-table tbody tr:hover{background:#f2f8f4}
        .customer-receipts-table tbody td{display:flex!important;flex-direction:column;align-items:flex-start;gap:5px;min-width:0!important;width:auto;max-width:100%;box-sizing:border-box;padding:0;border:0;overflow-wrap:anywhere;word-break:break-word}
        .customer-receipts-table tbody td::before{content:attr(data-label);color:#65776d;font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.035em}
        .customer-receipts-table tbody td:first-child,.customer-receipts-table tbody td:nth-child(2),.customer-receipts-table tbody td:last-child{grid-column:1/-1}
        .customer-receipts-table tbody td:last-child{padding-top:10px;border-top:1px solid #e1e9e4}
        .customer-receipts-table tbody td:last-child::before{content:"{{ __('finance.document') }}"}
        .customer-receipt-amount{white-space:normal}
        .customer-receipt-action{width:100%;min-width:0}
        .customer-receipts-empty{display:block!important;padding:20px 12px!important}
    }
</style>
@endpush

<div class="page-header">
    <div>
        <h1>{{ __('finance.receipts') }}</h1>
        <p class="muted">{{ __('finance.receipt_intro') }}</p>
    </div>
</div>

<div class="card customer-receipts-card">
    <div class="table-wrap customer-receipts-table-wrap">
        <table class="customer-receipts-table">
            <thead>
                <tr><th scope="col">{{ __('finance.reference') }}</th><th scope="col">{{ __('finance.type') }}</th><th scope="col">{{ __('finance.date') }}</th><th scope="col">{{ __('finance.amount_collected') }}</th><th scope="col">{{ __('finance.document') }}</th></tr>
            </thead>
            <tbody>
                @forelse($receipts as $receipt)
                    <tr>
                        <td data-label="{{ __('finance.reference') }}"><span class="customer-receipt-number">{{ $receipt->number }}</span></td>
                        <td data-label="{{ __('finance.type') }}"><span class="customer-receipt-type">{{ $receipt->receipt_type === 'final' ? __('finance.final_consolidated') : __('finance.partial') }}</span></td>
                        <td data-label="{{ __('finance.date') }}">{{ $receipt->issued_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                        <td data-label="{{ __('finance.amount_collected') }}"><span class="customer-receipt-amount">{{ mahline_money($receipt->amount, $receipt->currency) }}</span></td>
                        <td><a class="customer-receipt-action" href="{{ route(request()->routeIs('customer.*') ? 'customer.finance.receipts.show' : 'backoffice.finance.receipts.show', $receipt) }}">{{ __('finance.view_receipt') }}</a></td>
                    </tr>
                @empty
                    <tr><td class="customer-receipts-empty" colspan="5">{{ __('finance.no_receipts') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($receipts->hasPages())
        <div class="pagination-wrap" style="padding:16px">{{ $receipts->links() }}</div>
    @endif
</div>
@endsection
