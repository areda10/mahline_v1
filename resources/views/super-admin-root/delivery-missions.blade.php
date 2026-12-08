@extends('layouts.root')

@section('title', __('operations.delivery_tracking'))

@section('content')
<div class="page-header">
    <div><h1>{{ __('operations.delivery_tracking') }}</h1><p class="muted">{{ __('operations.all_missions_scope') }}</p></div>
    <a class="button button-secondary" href="{{ route('root.backoffice.orders.cooperative.index') }}">{{ __('operations.all_orders') }}</a>
</div>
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
<div class="card table-wrap">
<table><thead><tr><th>{{ __('operations.mission') }}</th><th>{{ __('operations.order') }}</th><th>{{ __('operations.customer') }}</th><th>{{ __('operations.cooperative') }}</th><th>{{ __('operations.carrier') }}</th><th>{{ __('operations.status') }}</th><th>{{ __('operations.cod_expected') }}</th><th>{{ __('operations.cod_collected') }}</th><th>{{ __('operations.dates') }}</th><th>{{ __('operations.history') }}</th><th>{{ __('operations.root_action') }}</th></tr></thead><tbody>
@forelse($missions as $mission)
    @php($suborder = $mission->cooperativeOrder)
    <tr>
        <td><code>{{ $mission->getKey() }}</code></td>
        <td>{{ $suborder?->order?->reference ?? '—' }}<div class="muted">{{ $suborder?->reference ?? '—' }}</div></td>
        <td>{{ $suborder?->order?->customer?->display_name ?: '—' }}<div class="muted">{{ $suborder?->order?->customer?->email ?? '' }}</div></td>
        <td>{{ $suborder?->cooperative?->name ?? '—' }}</td>
        <td>{{ $mission->carrier?->name ?? '—' }}</td>
        <td><span class="badge">{{ match($mission->status) {'awaiting_pickup' => __('delivery.state.awaiting_pickup'), 'picking' => __('delivery.state.picking'), 'delivered' => __('delivery.state.delivered'), 'cancelled' => __('delivery.state.cancelled'), default => $mission->status} }}</span></td>
        <td>{{ mahline_money($mission->cod_expected_amount) }}</td>
        <td>{{ $mission->cod_collected_amount !== null ? mahline_money($mission->cod_collected_amount) : '—' }}</td>
        <td><small>{{ __('operations.picked_at') }} : {{ $mission->picked_at?->format('d/m/Y H:i') ?? '—' }}<br>{{ __('operations.delivered_at') }} : {{ $mission->delivered_at?->format('d/m/Y H:i') ?? '—' }}</small></td>
        <td>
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
        <td>
            @if(in_array($mission->status, ['awaiting_pickup', 'picking'], true))
                <form method="POST" action="{{ route('root.backoffice.delivery-missions.delivered', $mission) }}" class="form-grid">
                    @csrf
                    <label>{{ __('operations.cod_collected_mad') }}
                        <input type="number" name="collected_amount" min="0" step="0.01" value="{{ $mission->cod_expected_amount }}" required>
                    </label>
                    <label>{{ __('operations.root_confirmation_reason') }}
                        <input type="text" name="reason" minlength="3" maxlength="500" required>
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
