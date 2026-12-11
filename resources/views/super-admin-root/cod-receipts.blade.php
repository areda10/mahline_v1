@extends('layouts.root')

@section('title', __('root.cod_receipts_title'))

@push('styles')
<style>
.cod-receipts-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px;align-items:end}
.cod-receipts-filters label{display:flex;flex-direction:column;gap:6px;min-width:0}
.cod-receipts-filters .actions{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:8px}
.cod-receipts-table{width:100%;border-collapse:collapse}
.cod-receipts-table th,.cod-receipts-table td{padding:12px;text-align:start;vertical-align:top;overflow-wrap:anywhere}
@media(max-width:680px){
 .cod-receipts-table-wrap{overflow:visible}
 .cod-receipts-table{display:block;min-width:0!important}
 .cod-receipts-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
 .cod-receipts-table tbody{display:grid;gap:12px}
 .cod-receipts-table tr{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;padding:14px;border:1px solid #e2eae5;border-radius:12px;background:#fff}
 .cod-receipts-table td{display:grid;grid-template-columns:minmax(0,38%) minmax(0,1fr);gap:8px;padding:3px 0;border:0;min-width:0}
 .cod-receipts-table td:before{content:attr(data-label);font-size:12px;font-weight:700;color:#65776d}
 .cod-receipts-filters .actions{display:grid;grid-template-columns:1fr}
 .cod-receipts-filters .actions>*{width:100%}
}
</style>
@endpush

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('root.cod_receipts_title') }}</h1>
        <p class="muted">{{ __('root.cod_receipts_intro') }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('backoffice.finance.invoices.index') }}">{{ __('root.invoices_link') }}</a>
</div>
<div class="card">
    <form method="GET" class="cod-receipts-filters">
        <label>{{ __('root.cod_receipt_search') }}<input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
        <label>{{ __('root.from') }}<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label>{{ __('root.to') }}<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
        <div class="actions">
            <button class="button" type="submit">{{ __('root.filter') }}</button>
            <a class="button button-secondary" href="{{ route('root.backoffice.cod-receipts.index') }}">{{ __('root.reset') }}</a>
        </div>
    </form>
</div>
<div class="card table-wrap cod-receipts-table-wrap">
<table class="cod-receipts-table">
<thead><tr>
    <th>{{ __('root.receipt') }}</th><th>{{ __('root.customer') }}</th><th>{{ __('root.amount_collected') }}</th><th>{{ __('root.allocations') }}</th><th>{{ __('root.issued_on') }}</th>
</tr></thead>
<tbody>
@forelse($receipts as $receipt)
    @php($customer = $customers->get((string) $receipt->customer_id))
    <tr>
        <td data-label="{{ __('root.receipt') }}"><code>{{ $receipt->getKey() }}</code></td>
        <td data-label="{{ __('root.customer') }}">{{ $customer?->display_name ?? __('root.customer_fallback') }}<div class="muted">{{ $customer?->email ?? '' }}</div></td>
        <td data-label="{{ __('root.amount_collected') }}"><strong>{{ mahline_money($receipt->amount) }}</strong></td>
        <td data-label="{{ __('root.allocations') }}">{{ $receipt->allocations->count() }}<details><summary>{{ __('root.details') }}</summary>@foreach($receipt->allocations as $allocation)<div>{{ mahline_money($allocation->amount) }} <small class="muted">{{ $allocation->snapshot['order_reference'] ?? $allocation->snapshot['cooperative_order_reference'] ?? '' }}</small></div>@endforeach</details></td>
        <td data-label="{{ __('root.issued_on') }}">{{ $receipt->issued_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
    </tr>
@empty
    <tr><td colspan="5" class="empty">{{ __('root.no_cod_receipts') }}</td></tr>
@endforelse
</tbody></table>
{{ $receipts->links() }}
</div>
@endsection
