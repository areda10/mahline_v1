@extends(auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('operations.order_inbox'))

@push('styles')
<style>
.order-inbox-table{min-width:760px}
.order-filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:14px}
.order-filter-grid label{display:flex;flex-direction:column;gap:6px;min-width:0}
.order-filter-actions{display:flex;align-items:flex-end;gap:8px;flex-wrap:wrap}
.order-filter-actions .button{min-height:42px}
@media(max-width:680px){.order-filter-actions{display:grid;grid-template-columns:1fr}.order-filter-actions .button{width:100%;text-align:center}}
@media(max-width:680px){
.order-inbox-table{min-width:0}
.order-inbox-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.order-inbox-table,.order-inbox-table tbody{display:block;width:100%}
.order-inbox-table tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:3px 12px;padding:12px;border:1px solid #e5ece7;border-radius:10px;margin-bottom:10px;background:#fff}
.order-inbox-table td{display:block;padding:3px 0;border:0;min-width:0;overflow-wrap:anywhere}
.order-inbox-table td:nth-child(-n+7){grid-column:1/-1;font-size:13px}
.order-inbox-table td:first-child{grid-column:1;font-size:15px}
.order-inbox-table td:last-child{grid-column:2;grid-row:1/3;align-self:center}
.order-inbox-table td:before{content:attr(data-label) ": ";font-weight:700;color:#65736e}
.order-inbox-table td:first-child:before,.order-inbox-table td:last-child:before{content:none}
.order-inbox-table .button{min-height:40px}
}
</style>
@endpush

@section('content')
@php($routePrefix = auth()->user()->hasRole('super_admin_root') ? 'root.backoffice' : 'backoffice')
<div class="page-header">
    <div>
        <h1>{{ __('operations.orders_to_process') }}</h1>
        <p class="muted">{{ auth()->user()->hasRole('super_admin_root') ? __('operations.global_suborders') : __('operations.scoped_suborders') }}</p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route($routePrefix.'.orders.cooperative.index') }}" class="form-grid order-filter-grid">
        <label>
            {{ __('operations.suborder') }}
            <input type="search" name="suborder" value="{{ request('suborder') }}" placeholder="{{ __('operations.suborder_reference') }}" maxlength="100">
        </label>
        <label>
            {{ __('operations.order') }}
            <input type="search" name="order" value="{{ request('order') }}" placeholder="{{ __('operations.order_reference') }}" maxlength="100">
        </label>
        <label>
            {{ __('operations.customer') }}
            <input type="search" name="customer" value="{{ request('customer') }}" placeholder="{{ __('operations.name_or_email') }}" maxlength="150">
        </label>
        <label>
            {{ __('operations.cooperative') }}
            <select name="cooperative">
                <option value="">{{ __('operations.all_accessible_cooperatives') }}</option>
                @foreach($cooperatives as $cooperative)
                    <option value="{{ $cooperative->id }}" @selected(request('cooperative') === (string) $cooperative->id)>{{ $cooperative->localized_name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            {{ __('operations.status') }}
            <select name="status">
                <option value="">{{ __('operations.all_statuses') }}</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                        {{ __('customer.statuses.'.$status->value) }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>
            {{ __('operations.deadline') }}
            <select name="deadline_state">
                <option value="">{{ __('operations.all_deadlines') }}</option>
                <option value="overdue" @selected(request('deadline_state') === 'overdue')>{{ __('operations.overdue') }}</option>
                <option value="upcoming" @selected(request('deadline_state') === 'upcoming')>{{ __('operations.response_pending') }}</option>
                <option value="undefined" @selected(request('deadline_state') === 'undefined')>{{ __('operations.undefined') }}</option>
            </select>
        </label>
        <label>
            {{ __('operations.deadline_from') }}
            <input type="date" name="deadline_from" value="{{ request('deadline_from') }}">
        </label>
        <label>
            {{ __('operations.deadline_until') }}
            <input type="date" name="deadline_to" value="{{ request('deadline_to') }}">
        </label>
        <label>
            {{ __('operations.products_total_min') }}
            <input type="number" name="total_min" min="0" step="0.01" inputmode="decimal" value="{{ request('total_min') }}" placeholder="0.00">
        </label>
        <label>
            {{ __('operations.products_total_max') }}
            <input type="number" name="total_max" min="0" step="0.01" inputmode="decimal" value="{{ request('total_max') }}" placeholder="—">
        </label>
        <div class="actions order-filter-actions">
            <button class="button" type="submit">{{ __('operations.apply_filters') }}</button>
            <a class="button button-secondary" href="{{ route($routePrefix.'.orders.cooperative.index') }}">{{ __('operations.clear_all') }}</a>
        </div>
    </form>
</div>

<div class="card">
    @if($suborders->isEmpty())
        <div class="empty">{{ __('operations.no_suborders') }}</div>
    @else
        <div class="table-wrap">
            <table class="order-inbox-table">
                <thead>
                    <tr>
                        <th>{{ __('operations.suborder') }}</th>
                        <th>{{ __('operations.order') }}</th>
                        <th>{{ __('operations.customer') }}</th>
                        <th>{{ __('operations.cooperative') }}</th>
                        <th>{{ __('operations.status') }}</th>
                        <th>{{ __('operations.response_deadline') }}</th>
                        <th>{{ __('operations.products_total') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($suborders as $suborder)
                        <tr>
                            <td data-label="{{ __('operations.suborder') }}"><strong><a href="{{ route($routePrefix.'.orders.cooperative.show', $suborder) }}">{{ $suborder->reference }}</a></strong></td>
                            <td data-label="{{ __('operations.order') }}"><a href="{{ route($routePrefix.'.orders.cooperative.show', $suborder) }}">{{ $suborder->order?->reference }}</a></td>
                            <td data-label="{{ __('operations.customer') }}">
                                {{ $suborder->order?->customer?->display_name ?: trim(($suborder->order?->customer?->first_name ?? '').' '.($suborder->order?->customer?->last_name ?? '')) ?: __('operations.customer') }}
                                <div class="muted">{{ $suborder->order?->customer?->email }}</div>
                            </td>
                            <td data-label="{{ __('operations.cooperative') }}">{{ $suborder->cooperative?->localized_name }}</td>
                            <td data-label="{{ __('operations.status') }}"><span class="badge">{{ __('customer.statuses.'.$suborder->status->value) }}</span></td>
                            <td data-label="{{ __('operations.deadline') }}">
                                {{ $suborder->response_deadline_at?->format('d/m/Y H:i') ?? __('operations.undefined') }}
                                @if($suborder->response_overdue_at)
                                    <div class="muted">{{ __('operations.overdue') }}</div>
                                @endif
                            </td>
                            <td data-label="{{ __('operations.products_total') }}">{{ mahline_money($suborder->items_subtotal) }}</td>
                            <td data-label="{{ __('operations.action') }}">
                                <a class="button button-small" href="{{ route($routePrefix.'.orders.cooperative.show', $suborder) }}">{{ auth()->user()->hasRole('super_admin_root') && $suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::AWAITING_COOPERATIVE ? __('operations.approve_cooperative') : __('operations.details') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $suborders->links() }}</div>
    @endif
</div>
@endsection
