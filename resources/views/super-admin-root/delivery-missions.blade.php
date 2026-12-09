@extends('layouts.root')

@section('title', __('operations.delivery_tracking'))

@section('content')
@push('styles')
<style>
.root-delivery-table{width:100%;border-collapse:collapse}
.root-delivery-table th,.root-delivery-table td{padding:11px;vertical-align:top;text-align:start;overflow-wrap:anywhere}
.root-delivery-table td form{min-width:180px}
@media(max-width:680px){
 .root-delivery-table-wrap{overflow:visible}
 .root-delivery-table{display:block;min-width:0!important;width:100%}
 .root-delivery-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
 .root-delivery-table tbody{display:grid;gap:12px}
 .root-delivery-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;padding:14px;border:1px solid #e2eae5;border-radius:12px;background:#fff}
 .root-delivery-table tbody td{display:grid;grid-template-columns:minmax(0,34%) minmax(0,1fr);gap:8px;padding:4px 0;border:0;min-width:0}
 .root-delivery-table tbody td:before{content:attr(data-label);font-size:12px;font-weight:700;color:#65776d}
 .root-delivery-table tbody td:last-child{display:block;border-top:1px solid #e2eae5;padding-top:10px}
 .root-delivery-table tbody td:last-child:before{display:block;margin-bottom:8px}
 .root-delivery-table tbody td:last-child form{min-width:0;width:100%}
 .root-delivery-table tbody td:last-child form button{width:100%;min-height:44px}
}
</style>
@endpush


<div class="page-header">
    <div><h1>{{ __('operations.delivery_tracking') }}</h1><p class="muted">{{ __('operations.all_missions_scope') }}</p></div>
    <a class="button button-secondary" href="{{ route('root.backoffice.orders.cooperative.index') }}">{{ __('operations.all_orders') }}</a>
</div>
<p class="muted">{{ __('delivery.stock_already_deducted_note') }}</p>
<div class="dashboard-grid">
    @foreach(['awaiting_pickup' => __('delivery.awaiting_pickup'), 'picking' => __('delivery.picking'), 'delivered' => __('delivery.delivered'), 'cancelled' => __('delivery.cancelled')] as $key => $label)
        <a class="card dashboard-card dashboard-card-link" href="{{ route('root.backoffice.delivery-missions.index', ['status' => $key]) }}">
            <span class="muted">{{ $label }}</span><strong>{{ $counts[$key] ?? 0 }}</strong>
        </a>
    @endforeach
</div>
<div class="card">
    <form method="GET" class="form-grid">
        <label>{{ __('operations.order_search') }}<input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
        <label>{{ __('operations.status') }}<select name="status"><option value="">{{ __('operations.all') }}</option>@foreach(['awaiting_pickup'=>__('delivery.awaiting_pickup'),'picking'=>__('delivery.picking'),'delivered'=>__('delivery.delivered'),'cancelled'=>__('delivery.cancelled')] as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <div class="actions"><button class="button" type="submit">{{ __('operations.filter') }}</button><a class="button button-secondary" href="{{ route('root.backoffice.delivery-missions.index') }}">{{ __('operations.reset') }}</a></div>
    </form>
</div>
<div class="card table-wrap root-delivery-table-wrap">
<table class="root-delivery-table"><thead><tr><th>{{ __('operations.mission') }}</th><th>{{ __('operations.order') }}</th><th>{{ __('operations.customer') }}</th><th>{{ __('operations.cooperative') }}</th><th>{{ __('operations.carrier') }}</th><th>{{ __('operations.status') }}</th><th>{{ __('operations.cod_expected') }}</th><th>{{ __('operations.cod_collected') }}</th><th>{{ __('operations.dates') }}</th><th>{{ __('operations.history') }}</th><th>{{ __('operations.root_action') }}</th></tr></thead><tbody>
@forelse($missions as $mission)
    @php($suborder = $mission->cooperativeOrder)
    <tr>
        <td data-label="{{ __('operations.mission') }}"><code>{{ $mission->getKey() }}</code></td>
        <td data-label="{{ __('operations.order') }}">{{ $suborder?->order?->reference ?? '—' }}<div class="muted">{{ $suborder?->reference ?? '—' }}</div></td>
        <td data-label="{{ __('operations.customer') }}">{{ $suborder?->order?->customer?->display_name ?: '—' }}<div class="muted">{{ $suborder?->order?->customer?->email ?? '' }}</div></td>
        <td data-label="{{ __('operations.cooperative') }}">{{ $suborder?->cooperative?->name ?? '—' }}</td>
        <td data-label="{{ __('operations.carrier') }}">{{ $mission->carrier?->name ?? '—' }}</td>
        <td data-label="{{ __('operations.status') }}"><span class="badge">{{ match($mission->status) {'awaiting_pickup' => __('delivery.state.awaiting_pickup'), 'picking' => __('delivery.state.picking'), 'delivered' => __('delivery.state.delivered'), 'cancelled' => __('delivery.state.cancelled'), default => $mission->status} }}</span></td>
        <td data-label="{{ __('operations.cod_expected') }}">{{ mahline_money($mission->cod_expected_amount) }}</td>
        <td data-label="{{ __('operations.cod_collected') }}">{{ $mission->cod_collected_amount !== null ? mahline_money($mission->cod_collected_amount) : '—' }}</td>
        <td data-label="{{ __('operations.dates') }}"><small>{{ __('operations.picked_at') }} : {{ $mission->picked_at?->format('d/m/Y H:i') ?? '—' }}<br>{{ __('operations.delivered_at') }} : {{ $mission->delivered_at?->format('d/m/Y H:i') ?? '—' }}</small></td>
        <td data-label="{{ __('operations.history') }}">
            <details>
                <summary>{{ $mission->events->count() }} {{ __('operations.events') }}</summary>
                @forelse($mission->events as $event)
                    <p><strong>{{ match($event->event_type) {'picking' => __('delivery.picking_validated'), 'delivered' => __('delivery.delivery_validated'), 'cancelled' => __('delivery.event_cancelled'), default => $event->event_type} }}</strong><br>
                        <small>{{ $event->occurred_at?->format('d/m/Y H:i') ?? '—' }}</small>
                    </p>
                    @if(!empty($event->metadata['reason']))
                        <p class="muted">{{ $event->metadata['reason'] }}</p>
                    @endif
                    @if(!empty($event->metadata['root_reason']))
                        <p class="muted">{{ __('operations.root_reason') }} : {{ $event->metadata['root_reason'] }}</p>
                    @endif
                @empty
                    <span class="muted">{{ __('operations.no_events') }}</span>
                @endforelse
            </details>
        </td>
        <td data-label="{{ __('operations.root_action') }}">
            @if(in_array($mission->status, ['awaiting_pickup', 'picking'], true))
                @error('mission')<p class="error" role="alert">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('root.backoffice.delivery-missions.delivered', $mission) }}" class="form-grid">
                    @csrf
                    <label>{{ __('operations.cod_collected_mad') }}
                        <input type="number" name="collected_amount" min="0" step="0.01" value="{{ old('collected_amount', $mission->cod_expected_amount) }}" required aria-describedby="collected-amount-error-{{ $mission->getKey() }}">
                        @error('collected_amount')<span class="error" id="collected-amount-error-{{ $mission->getKey() }}" role="alert">{{ $message }}</span>@enderror
                    </label>
                    <label>{{ __('operations.root_confirmation_reason') }}
                        <input type="text" name="reason" minlength="3" maxlength="500" value="{{ old('reason') }}" required aria-describedby="delivery-reason-error-{{ $mission->getKey() }}">
                        @error('reason')<span class="error" id="delivery-reason-error-{{ $mission->getKey() }}" role="alert">{{ $message }}</span>@enderror
                    </label>
                    <button class="button button-secondary" type="submit">{{ __('operations.confirm_delivery') }}</button>
                </form>
            @else
                <span class="muted">{{ __('operations.no_action') }}</span>
            @endif
        </td>
    </tr>
@empty
    <tr><td colspan="11" class="empty">{{ __('operations.no_missions') }}</td></tr>
@endforelse
</tbody></table>
{{ $missions->links() }}
</div>
@endsection
