@extends('layouts.carrier')

@section('title', __('delivery.mission_prefix').' '.$details->cooperativeOrderReference)

@section('content')

<div class="page-header">
    <div>
        <h1>{{ __('delivery.mission_prefix') }} {{ $details->cooperativeOrderReference }}</h1>
        <p class="muted">{{ __('delivery.customer_order') }} {{ $details->orderReference }} — {{ $details->cooperativeName }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('delivery.missions.index') }}">{{ __('delivery.back_missions') }}</a>
</div>

<div class="card">
    <h2>{{ __('delivery.delivery_info') }}</h2>
    <p><strong>{{ __('delivery.customer') }} :</strong> {{ $details->customerName }}</p>
    <p><strong>{{ __('delivery.phone') }} :</strong> {{ $details->customerTelephone }}</p>
    <p><strong>{{ __('delivery.address') }} :</strong>
        {{ $details->address['number'] ?? '' }}
        {{ $details->address['street'] ?? '' }},
        {{ $details->address['postal_code'] ?? '' }}
        {{ $details->address['city'] ?? '' }},
        {{ $details->address['region'] ?? '' }}
    </p>
    <p><strong>{{ __('delivery.items_subtotal') }} :</strong> {{ mahline_money($details->itemsSubtotal) }}</p>
    <p><strong>{{ __('delivery.delivery_fees') }} :</strong> {{ mahline_money($details->deliveryFee) }}</p>
    <p><strong>{{ __('delivery.cod_due') }} :</strong> {{ mahline_money($mission->cod_expected_amount) }}</p>
    <p><strong>{{ __('delivery.status_column') }} :</strong> {{ match($mission->status) {'awaiting_pickup' => __('delivery.state.awaiting_pickup'), 'picking' => __('delivery.state.picking'), 'delivered' => __('delivery.state.delivered'), 'cancelled' => __('delivery.cancelled'), default => $mission->status} }}</p>
</div>

<div class="card">
    <h2>{{ __('delivery.items') }}</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('finance.item') }}</th><th>{{ __('delivery.quantity') }}</th><th>{{ __('delivery.total') }}</th></tr></thead>
        <tbody>
        @foreach($details->items as $item)
            <tr>
                <td>{{ $item['name'] }}
                    @if(!empty($item['variant']))<div class="muted">{{ $item['variant'] }}</div>@endif
                </td>
                <td>{{ mahline_quantity($item['quantity'], 'u') }} {{ __('delivery.pieces') }}</td>
                <td>{{ mahline_money($item['line_total']) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>

@if($mission->status === 'awaiting_pickup')
<div class="card">
    <h2>{{ __('delivery.pickup') }}</h2>
    <p>{{ __('delivery.pickup_instructions') }}</p>
    <p class="muted">{{ __('delivery.stock_already_deducted_note') }}</p>
    @error('mission')<p class="error" role="alert">{{ $message }}</p>@enderror
    <form method="POST" action="{{ route('delivery.missions.picking', $mission) }}">@csrf
        <button class="button" type="submit">{{ __('delivery.validate_picking') }}</button>
    </form>
</div>
@elseif($mission->status === 'picking')
<div class="card">
    <h2>{{ __('delivery.handover_collect') }}</h2>
    <p>{{ __('delivery.exact_cod_note') }}</p>
    @error('mission')<p class="error" role="alert">{{ $message }}</p>@enderror
    <form method="POST" action="{{ route('delivery.missions.delivered', $mission) }}">
        @csrf
        <label for="collected_amount">{{ __('delivery.exact_amount') }}</label>
        <input id="collected_amount" type="number" name="collected_amount" min="0" step="0.01" required readonly value="{{ $mission->cod_expected_amount }}">
        @error('collected_amount')<p class="error" role="alert">{{ $message }}</p>@enderror
        <button class="button" type="submit">{{ __('delivery.confirm_cod_delivery') }}</button>
    </form>
</div>
@elseif($mission->status === 'delivered')
<div class="card">
    <h2>{{ __('delivery.delivery_registered') }}</h2>
    <p><a class="button button-secondary" href="{{ route('delivery.missions.delivery-note', $mission) }}">{{ __('delivery.download_delivery_note') }}</a></p>
    <p>{{ __('delivery.cod_collected_amount') }} : <strong>{{ mahline_money($mission->cod_collected_amount) }}</strong>.</p>
    <p class="muted">{{ __('delivery.receipt_relaunch_note') }}</p>
    <form method="POST" action="{{ route('delivery.missions.delivered', $mission) }}">
        @csrf
        <input type="hidden" name="collected_amount" value="{{ $mission->cod_collected_amount }}">
        <button class="button button-secondary" type="submit">{{ __('delivery.retry_receipt') }}</button>
    </form>
</div>
@endif

<div class="card">
    <h2>{{ __('delivery.mission_history') }}</h2>
    @forelse($mission->events as $event)
        <p><strong>{{ match($event->event_type) {'picking' => __('delivery.picking_validated'), 'delivered' => __('delivery.delivery_validated'), 'cancelled' => __('delivery.event_cancelled'), default => $event->event_type} }}</strong>
            — {{ $event->occurred_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}
            — {{ __('delivery.carrier') }}</p>
        @if(! empty($event->metadata['reason']))
            <p class="muted">{{ $event->metadata['reason'] }}</p>
        @endif
        @if(isset($event->metadata['cod_collected_amount']))
            <p class="muted">{{ __('delivery.amount_collected') }} : {{ mahline_money($event->metadata['cod_collected_amount']) }}</p>
        @endif
    @empty
        <p class="muted">{{ __('delivery.no_events') }}</p>
    @endforelse
</div>
@endsection
