@extends(auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('operations.suborder'))

@section('content')
<style>
.root-order-detail{--line:#e1e9e4;--muted:#687a70;max-width:100%;min-width:0;color:#20352d}.root-order-detail *{min-width:0}
.root-order-detail .page-header{align-items:center;padding:clamp(16px,3vw,26px);margin:0 0 20px;background:linear-gradient(125deg,#153d34,#225b49);border-radius:16px;color:#fff;box-shadow:0 8px 22px #153d341f}
.root-order-detail .page-header h1{font-size:clamp(21px,3vw,30px);line-height:1.2;overflow-wrap:anywhere;color:#fff}.root-order-detail .page-header p{margin:8px 0 0;color:#dcebe4;line-height:1.5;overflow-wrap:anywhere}.root-order-detail .page-header .button{flex-shrink:0;border-color:#ffffff55;background:#ffffff16;color:#fff}
.root-order-detail .card{padding:clamp(16px,2.5vw,24px);border:1px solid var(--line);border-radius:15px;box-shadow:0 3px 14px #18372a0b;margin-bottom:18px;overflow:hidden}
.root-order-detail .card h2{display:flex;align-items:center;gap:10px;margin:0 0 17px;font-size:clamp(17px,2vw,21px);line-height:1.3;color:#183f34}.root-order-detail .card h2:before{content:"";width:4px;height:22px;border-radius:5px;background:#4d9475;flex:0 0 4px}
.root-order-detail dl{display:grid;grid-template-columns:minmax(145px,.7fr) minmax(0,1.5fr);gap:0;margin:0;border:1px solid var(--line);border-radius:11px;overflow:hidden}.root-order-detail dt,.root-order-detail dd{margin:0;padding:12px 15px;border-bottom:1px solid var(--line);line-height:1.5;overflow-wrap:anywhere}.root-order-detail dt{background:#f0f5f2;color:#52675c;font-size:13px;font-weight:700}.root-order-detail dd{background:#fff;font-size:14px;font-weight:550}.root-order-detail dl>*:nth-last-child(-n+2){border-bottom:0}
.root-order-detail .muted{color:var(--muted);line-height:1.55}.root-order-detail .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:start}.root-order-detail form{min-width:0}.root-order-detail label{display:grid;gap:8px;margin:0 0 12px;font-size:13px;font-weight:700;color:#365447;line-height:1.45}
.root-order-detail input:not([type=hidden]),.root-order-detail textarea,.root-order-detail select{width:100%;max-width:100%;min-width:0;border:1px solid #cbd9d0;border-radius:9px;background:#fff;padding:11px 12px;color:#20352d;font:inherit}.root-order-detail textarea{min-height:104px;resize:vertical}.root-order-detail input:focus,.root-order-detail textarea:focus,.root-order-detail select:focus{outline:3px solid #176b5725;border-color:#39836c}
.root-order-detail .button{display:inline-flex;align-items:center;justify-content:center;max-width:100%;min-height:42px;padding:10px 15px;border-radius:9px;white-space:normal;overflow-wrap:anywhere;text-align:center;font-weight:700;line-height:1.35}.root-order-detail .actions{gap:10px}
.root-order-detail .table-wrap{max-width:100%;overflow-x:auto;border:1px solid var(--line);border-radius:11px}.root-order-detail .table-wrap table{width:100%;min-width:520px;border-collapse:separate;border-spacing:0}.root-order-detail .table-wrap thead th{background:#edf4f0;color:#284b3d;padding:13px 14px;border-bottom:2px solid #cbdcd2;font-size:12px;text-align:left}.root-order-detail .table-wrap tbody td{padding:13px 14px;border-bottom:1px solid #e0e9e3;line-height:1.45;vertical-align:middle}.root-order-detail .table-wrap tbody tr:nth-child(even) td{background:#f7faf8}.root-order-detail .table-wrap tbody tr:last-child td{border-bottom:0}
.root-order-detail .history-entry,.root-order-detail .delivery-event{position:relative;margin:0;padding:14px 16px 14px 22px;border-bottom:1px solid var(--line);overflow-wrap:anywhere}.root-order-detail .history-entry:last-child,.root-order-detail .delivery-event:last-child{border-bottom:0}.root-order-detail .history-entry:before,.root-order-detail .delivery-event:before{content:"";position:absolute;left:5px;top:20px;width:7px;height:7px;border-radius:50%;background:#4b9474;box-shadow:0 0 0 4px #eaf3ed}.root-order-detail .history-entry strong{display:block;margin-bottom:5px;color:#244a3a}
.root-order-detail .status-panel{border-left:4px solid #6d9d84!important;background:linear-gradient(120deg,#fff,#f8fbf9)}.root-order-detail .status-panel.admin{border-left-color:#5388d8!important}.root-order-detail .status-panel.root{border-left-color:#718096!important}.root-order-detail .status-panel form{padding:14px;background:#fff;border:1px solid var(--line);border-radius:11px}.root-order-detail .status-panel .button-danger{background:#a83232;color:#fff}.root-order-detail .address-panel{padding:16px 18px;border-radius:11px;background:#f5f8f6;border:1px solid var(--line);line-height:1.75;overflow-wrap:anywhere}
@media(max-width:720px){.root-order-detail .page-header{align-items:stretch;flex-direction:column}.root-order-detail .page-header .button{width:100%}.root-order-detail dl{grid-template-columns:minmax(0,1fr)}.root-order-detail dt{padding:9px 12px 3px;border-bottom:0;background:#f3f7f4}.root-order-detail dd{padding:5px 12px 12px}.root-order-detail dl>*:nth-last-child(-n+2){border-bottom:1px solid var(--line)}.root-order-detail dl>*:last-child{border-bottom:0}.root-order-detail .form-grid{grid-template-columns:minmax(0,1fr)}.root-order-detail .status-panel form .button{width:100%}.root-order-detail .table-wrap table{min-width:560px}}
@media(max-width:420px){.root-order-detail .card{padding:14px}.root-order-detail .page-header{padding:16px}.root-order-detail .history-entry,.root-order-detail .delivery-event{padding-right:6px}}
</style>
<div class="root-order-detail">
@php
    $isAdmin = auth()->user()->hasAnyRole(['super_admin_root', 'super_admin']);
    $isCooperativeAdmin = auth()->user()->hasRole('cooperative_admin');
    $canFulfill = auth()->user()->hasAnyRole(['super_admin', 'cooperative_admin', 'user']);
    $isRoot = auth()->user()->hasRole('super_admin_root');
    $isAwaiting = $suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::AWAITING_COOPERATIVE;
    $deadlineOpen = $suborder->response_deadline_at !== null && $suborder->response_deadline_at->isFuture();
    $routeBase = $routePrefix.'.orders.cooperative';
    $address = $suborder->order?->delivery_address_snapshot ?? [];
    $adminDecisionAvailable = $isAdmin && (
        $isRoot
        || auth()->user()->hasRole('super_admin') && !$deadlineOpen
    );
    $fixedMaximum = $suborder->created_at?->copy()->addHours(24);
@endphp

<div class="page-header">
    <div>
        <h1>{{ __('operations.suborder') }} {{ $suborder->reference }}</h1>
        <p class="muted">{{ __('operations.order') }} {{ $suborder->order?->reference }} — {{ $suborder->cooperative?->localized_name }}</p>
    </div>
    <a class="button button-secondary" href="{{ route($routeBase.'.index') }}">{{ __('operations.order_inbox') }}</a>
</div>

@if($errors->any())
    <div class="alert alert-error" role="alert">
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="card">
    <h2>{{ __('operations.order_summary') }}</h2>
    <dl>
        <dt>{{ __('operations.status') }}</dt><dd>{{ __('customer.statuses.'.$suborder->status->value) }}</dd>
        <dt>{{ __('operations.order_client') }}</dt><dd>{{ $suborder->order?->customer?->display_name ?: trim(($suborder->order?->customer?->first_name ?? '').' '.($suborder->order?->customer?->last_name ?? '')) ?: __('operations.order_client') }} — {{ $suborder->order?->customer?->email ?? '—' }}</dd>
        <dt>{{ __('operations.created_at') }}</dt><dd>{{ $suborder->created_at?->format('d/m/Y H:i') }}</dd>
        <dt>{{ __('operations.response_deadline') }}</dt><dd>{{ $suborder->response_deadline_at?->format('d/m/Y H:i') ?? __('operations.undefined') }}</dd>
        <dt>{{ __('operations.order_response_recorded') }}</dt><dd>{{ $suborder->responded_at?->format('d/m/Y H:i') ?? __('operations.order_waiting') }}</dd>
        <dt>{{ __('finance.items_amount') }}</dt><dd>{{ mahline_money($suborder->items_subtotal) }}</dd>
        <dt>{{ __('operations.order_delivery_fee') }}</dt><dd>{{ mahline_money($suborder->delivery_fee) }}</dd>
        <dt>{{ __('operations.order_total_recorded') }}</dt><dd>{{ mahline_money($suborder->grand_total) }}</dd>
        @if($suborder->refusal_reason)
            <dt>{{ __('operations.reason') }}</dt><dd>{{ $suborder->refusal_reason }}</dd>
        @endif
        @if($suborder->substituted_by_admin_id)
            <dt>{{ __('operations.order_admin_intervention') }}</dt><dd>{{ $suborder->substitutedByAdmin?->display_name ?? __('operations.order_admin_actor') }} — {{ $suborder->substitution_reason }}</dd>
        @endif
    </dl>
</div>

@include('orders.cooperative._visual-progress', ['suborder' => $suborder])

@if($isRoot)
<div class="card">
    <h2>{{ __('operations.delivery_tracking') }}</h2>
    @if($deliveryMission)
        <dl>
            <dt>{{ __('operations.mission') }}</dt><dd>{{ $deliveryMission->getKey() }}</dd>
            <dt>Transporteur</dt><dd>{{ $deliveryMission->carrier?->name ?? __('operations.order_carrier_unassigned') }}</dd>
            <dt>{{ __('operations.status') }}</dt><dd>{{ __('delivery.state.'.$deliveryMission->status) }}</dd>
            <dt>{{ __('operations.cod_expected') }}</dt><dd>{{ mahline_money($deliveryMission->cod_expected_amount) }}</dd>
            <dt>{{ __('operations.cod_collected') }}</dt><dd>{{ $deliveryMission->cod_collected_amount !== null ? mahline_money($deliveryMission->cod_collected_amount) : __('operations.order_cod_not_collected') }}</dd>
            <dt>{{ __('operations.picked_at') }}</dt><dd>{{ $deliveryMission->picked_at?->format('d/m/Y H:i') ?? __('operations.undefined') }}</dd>
            <dt>{{ __('operations.delivered_at') }}</dt><dd>{{ $deliveryMission->delivered_at?->format('d/m/Y H:i') ?? __('operations.undefined') }}</dd>
        </dl>
        @if($deliveryMission->events->isNotEmpty())
            <h3>{{ __('operations.events') }}</h3>
            @foreach($deliveryMission->events as $deliveryEvent)
                <div class="muted" class="delivery-event">
                    {{ __('delivery.'.$deliveryEvent->event_type) }}
                    — {{ $deliveryEvent->occurred_at?->format('d/m/Y H:i') }}
                    @if($deliveryEvent->metadata['root_reason'] ?? false)
                        <div>{{ __('operations.root_reason') }} : {{ $deliveryEvent->metadata['root_reason'] }}</div>
                    @endif
                </div>
            @endforeach
        @endif
    @else
        <p class="muted">{{ __('operations.order_no_mission') }}</p>
        @if(in_array($suborder->status, [
            \App\Domains\Orders\Enums\CooperativeOrderStatus::READY_FOR_SHIPMENT,
            \App\Domains\Orders\Enums\CooperativeOrderStatus::SHIPPED,
        ], true))
            <p class="muted">{{ __('operations.order_delivery_warning') }}</p>
        @endif
    @endif
</div>
@endif

@if($isAwaiting && $adminDecisionAvailable)
<div class="card" class="status-panel admin">
    <h2>{{ __('operations.order_admin_intervention') }}</h2>
    @if(auth()->user()->hasRole('super_admin_root'))
        <p class="muted">{{ __('operations.order_admin_decision_note') }}</p>
    @else
        <p class="muted">{{ __('operations.order_admin_deadline_note') }}</p>
    @endif
    <div class="form-grid">
        <form method="POST" action="{{ route($routeBase.'.administrative-decision', $suborder) }}">
            @csrf
            <input type="hidden" name="accept" value="1">
            <label>{{ __('operations.order_confirm_admin_reason') }}
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">{{ __('operations.order_confirm_admin') }}</button>
        </form>
        <form method="POST" action="{{ route($routeBase.'.administrative-decision', $suborder) }}">
            @csrf
            <input type="hidden" name="accept" value="0">
            <label>{{ __('operations.order_refuse_admin_reason') }}
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button button-danger" type="submit">{{ __('operations.order_refuse_admin') }}</button>
        </form>
    </div>
</div>
@endif
@if($isRoot)
<div class="card" class="status-panel root">
    <h2>{{ __('operations.order_root_title') }}</h2>
    <p class="muted">{{ __('operations.order_root_note') }}</p>
    @if($suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::AWAITING_COOPERATIVE)
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \App\Domains\Orders\Enums\CooperativeOrderStatus::CONFIRMED->value }}">
            <label>{{ __('operations.order_validation_reason') }}
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">{{ __('operations.order_reserve_stock') }}</button>
        </form>
    @endif
    @if($suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::CONFIRMED)
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \App\Domains\Orders\Enums\CooperativeOrderStatus::PREPARING->value }}">
            <label>{{ __('operations.order_prep_start_reason') }}
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">{{ __('operations.order_start_prep') }}</button>
        </form>
    @elseif($suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::PREPARING)
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \App\Domains\Orders\Enums\CooperativeOrderStatus::READY_FOR_SHIPMENT->value }}">
            <label>{{ __('operations.order_prep_validation_reason') }}
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">{{ __('operations.order_ready_ship') }}</button>
        </form>
    @elseif(in_array($suborder->status, [\App\Domains\Orders\Enums\CooperativeOrderStatus::READY_FOR_SHIPMENT, \App\Domains\Orders\Enums\CooperativeOrderStatus::SHIPPED], true) && $deliveryMission !== null)
        <p class="muted">{{ __('operations.order_delivery_check_note') }}</p>
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \App\Domains\Orders\Enums\CooperativeOrderStatus::DELIVERED->value }}">
            <label>{{ __('operations.order_cod_actual') }}
                <input type="number" name="collected_amount" min="0" step="0.01" required value="{{ old('collected_amount') }}" placeholder="Ex. 250.00">
            </label>
            <label>{{ __('operations.order_carrier_confirmation') }}
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">{{ __('operations.order_confirm_delivery_cod') }}</button>
        </form>
    @endif
    @if(in_array($suborder->status, [
        \App\Domains\Orders\Enums\CooperativeOrderStatus::AWAITING_COOPERATIVE,
        \App\Domains\Orders\Enums\CooperativeOrderStatus::CONFIRMED,
        \App\Domains\Orders\Enums\CooperativeOrderStatus::PREPARING,
        \App\Domains\Orders\Enums\CooperativeOrderStatus::READY_FOR_SHIPMENT,
    ], true))
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \App\Domains\Orders\Enums\CooperativeOrderStatus::CANCELLED->value }}">
            <label>{{ __('operations.order_cancel_reason') }}
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button button-danger" type="submit">{{ __('operations.order_cancel_suborder') }}</button>
        </form>
    @endif
</div>
@endif

<div class="card">
    <h2>{{ __('finance.items') }}</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('finance.item') }}</th><th>{{ __('finance.quantity') }}</th><th>{{ __('finance.unit_price') }}</th><th>{{ __('operations.order_line_total') }}</th></tr></thead>
            <tbody>
                @foreach($suborder->items as $item)
                    @php($snapshot = $item->product_snapshot ?? [])
                    <tr>
                        <td>
                            {{ $snapshot['product_name'] ?? __('operations.order_article_default') }}
                            @if(!empty($snapshot['variant_label']))
                                <div class="muted">{{ $snapshot['variant_label'] }}</div>
                            @endif
                            @if(!empty($snapshot['reference_value']))
                                <div class="muted">{{ __('catalogue.prod_reference') }} : {{ mahline_quantity($snapshot['reference_value'], $item->unit) }} {{ $item->unit }}</div>
                            @endif
                        </td>
                        <td>{{ mahline_quantity($item->quantity, $item->unit) }} {{ $snapshot['unit_label'] ?? $item->unit }}</td>
                        <td>{{ mahline_money($item->unit_price) }}</td>
                        <td>{{ mahline_money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>{{ __('operations.order_saved_address') }}</h2>
    <div class="address-panel">
        {{ $address['address'] ?? '' }}
        {{ $address['address_line_2'] ?? '' }}<br>
        {{ $address['postal_code'] ?? '' }} {{ $address['city'] ?? '' }}<br>
        {{ $address['region'] ?? '' }} {{ $address['country'] ?? '' }}
    </div>
</div>

@if($isAwaiting)
    @if($isCooperativeAdmin)
    <div class="card">
        <h2>{{ __('operations.order_coop_response') }}</h2>
        @if($deadlineOpen)
            <p>{{ __('operations.order_response_due', ['date' => $suborder->response_deadline_at->format('d/m/Y à H:i')]) }}</p>
            <div class="form-grid">
                <form method="POST" action="{{ route($routeBase.'.confirm', $suborder) }}">
                    @csrf
                    <button class="button" type="submit">{{ __('operations.order_reserve_stock') }}</button>
                </form>
                <form method="POST" action="{{ route($routeBase.'.refuse', $suborder) }}">
                    @csrf
                    <label>{{ __('operations.order_refusal_required') }}
                        <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
                    </label>
                    <button class="button button-danger" type="submit">{{ __('operations.order_refuse_suborder') }}</button>
                </form>
            </div>
        @else
            <p class="muted">{{ __('operations.order_deadline_passed') }}</p>
        @endif
    </div>
    @endif

    @if($isAdmin && $fixedMaximum && $fixedMaximum->isFuture())
        <div class="card">
            <h2>{{ __('operations.order_extend_deadline') }}</h2>
            <p class="muted">La nouvelle échéance doit être postérieure à l'échéance actuelle et ne peut pas dépasser {{ $fixedMaximum->format('d/m/Y H:i') }} (fenêtre maximale de 24 heures à compter de la création).</p>
            <form method="POST" action="{{ route($routeBase.'.extend-deadline', $suborder) }}">
                @csrf
                <div class="form-grid">
                    <label>{{ __('operations.order_new_deadline') }}
                        <input type="datetime-local" name="response_deadline_at" required
                            min="{{ now()->format('Y-m-d\TH:i') }}"
                            max="{{ $fixedMaximum->format('Y-m-d\TH:i') }}"
                            value="{{ old('response_deadline_at') }}">
                    </label>
                    <label>{{ __('operations.order_required_reason') }}
                        <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
                    </label>
                </div>
                <button class="button" type="submit">{{ __('operations.order_save_extension') }}</button>
            </form>
        </div>
    @endif
@endif

@if($canFulfill && $suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::CONFIRMED)
    <div class="card">
        <h2>{{ __('operations.order_preparation') }}</h2>
        <p>{{ __('operations.order_confirmed_note') }}</p>
        <form method="POST" action="{{ route($routeBase.'.start-preparation', $suborder) }}">
            @csrf
            <button class="button" type="submit">{{ __('operations.order_start_prep') }}</button>
        </form>
    </div>
@endif

@if($canFulfill && $suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::PREPARING)
    <div class="card">
        <h2>{{ __('operations.order_preparing') }}</h2>
        <p>{{ __('operations.order_ready_note') }}</p>
        <form method="POST" action="{{ route($routeBase.'.ready-for-shipment', $suborder) }}">
            @csrf
            <button class="button" type="submit">{{ __('operations.order_ready_ship') }}</button>
        </form>
    </div>
@endif

<div class="card">
    <h2>{{ __('operations.history') }}</h2>
    @forelse($suborder->statusHistories as $history)
        <div class="history-entry">
            <strong>{{ $history->from_status ? __('customer.statuses.'.$history->from_status) : __('operations.order_creation') }} → {{ __('customer.statuses.'.$history->to_status) }}</strong>
            <div class="muted">{{ $history->occurred_at?->format('d/m/Y H:i') }} — {{ $history->actor_role ? __('identity.roles.'.$history->actor_role) : __('operations.order_system') }}</div>
            @if($history->reason)<p>{{ $history->reason }}</p>@endif
        </div>
    @empty
        <p class="muted">{{ __('operations.order_no_history') }}</p>
    @endforelse
</div>
</div>
@endsection
