@extends('layouts.customer')

@section('title', __('customer.order_prefix').' '.$order->reference)

@push('styles')
    <style>
        .order-heading{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap}
        .status-pill{display:inline-block;padding:5px 9px;border-radius:999px;background:#edf3ef;color:#25483b;font-size:13px}
        .suborder{border:1px solid #e0e8e3;border-radius:9px;padding:18px;margin:16px 0;scroll-margin-top:24px}
        .suborder-head,.item-row,.total-row{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}
        .item-row{padding:12px 0;border-bottom:1px solid #edf1ee}
        .item-row:last-child{border-bottom:0}
        .muted{color:#65736e}
        .timeline{border-left:2px solid #d9e5de;margin:14px 0 0 6px;padding-left:18px}
        .timeline-entry{padding:0 0 14px;position:relative}
        .timeline-entry:before{content:"";position:absolute;left:-24px;top:5px;width:10px;height:10px;border-radius:50%;background:#43856d}
        .order-progress{margin:22px 0 12px;overflow-x:auto;padding:8px 2px 14px;scrollbar-width:thin}
        .order-progress-track{display:flex;align-items:flex-start;min-width:680px;list-style:none;margin:0;padding:0}
        .order-progress-step{position:relative;flex:1;min-width:0;text-align:center;padding:0 8px;color:#87938d}
        .order-progress-step:not(:last-child):after{content:"";position:absolute;z-index:0;top:17px;left:calc(50% + 19px);right:calc(-50% + 19px);height:3px;border-radius:3px;background:#e2e9e5}
        .order-progress-step.is-complete:not(:last-child):after{background:#43856d}
        .order-progress-icon{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;width:36px;height:36px;margin:0 auto 9px;border:2px solid #dce5df;border-radius:50%;background:#fff;color:#829087;font-size:15px;font-weight:700}
        .order-progress-step.is-complete .order-progress-icon{border-color:#43856d;background:#43856d;color:#fff}
        .order-progress-step.is-current .order-progress-icon{box-shadow:0 0 0 5px #e8f2ed;border-color:#1d5b49;background:#1d5b49}
        .order-progress-label{display:block;font-size:13px;font-weight:600;line-height:1.35;color:#6b7871}
        .order-progress-step.is-complete .order-progress-label{color:#25483b}
        .order-progress-date{display:block;margin-top:5px;font-size:11px;color:#87938d;white-space:nowrap}
        .order-progress-current{margin:8px 0 0;color:#1d5b49;font-size:13px;font-weight:600}
        .order-progress-exception{margin-top:14px;padding:12px 14px;border-radius:8px;background:#fff5e9;color:#85551c}
        @media(max-width:640px){.order-progress{margin-right:-4px}.order-progress-track{min-width:620px}.order-progress-label{font-size:12px}}
        .address{white-space:pre-line}
    </style>
@endpush

@section('content')
    <section class="card">
        <div class="order-heading">
            <div>
                <p><a href="{{ route('customer.orders.index') }}">← {{ __('customer.back_orders') }}</a></p>
                <h1>{{ __('customer.order_prefix') }} {{ $order->reference }}</h1>
                <p class="muted">{{ __('customer.placed_on') }} {{ ($order->placed_at ?? $order->created_at)->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</p>
            </div>
            <span class="status-pill">{{ $statusLabels[$order->status->value] ?? $order->status->value }}</span>
        </div>
        <div class="total-row">
            <span>{{ __('customer.items_subtotal') }}</span><strong>{{ mahline_money($order->items_subtotal, $order->currency) }}</strong>
        </div>
        <div class="total-row">
            <span>{{ __('storefront.delivery') }}</span><strong>{{ mahline_money($order->delivery_total, $order->currency) }}</strong>
        </div>
        <div class="total-row">
            <span>{{ __('customer.order_total') }}</span><strong>{{ mahline_money($order->grand_total, $order->currency) }}</strong>
        </div>
    </section>

    @foreach ($order->cooperativeOrders as $suborder)
        <section class="card suborder" id="cooperative-order-{{ $suborder->getKey() }}" tabindex="-1" aria-label="{{ __('customer.suborder') }} {{ $suborder->reference }}">
            <div class="suborder-head">
                <div>
                    <h2>{{ $suborder->cooperative?->localized_name ?? __('customer.cooperative') }}</h2>
                    <p class="muted">{{ __('customer.suborder') }}</p>
                    <p class="muted">{{ __('customer.reference') }} : <strong>{{ $suborder->reference }}</strong></p>
                </div>
                <span class="status-pill">{{ $statusLabels[$suborder->status->value] ?? $suborder->status->value }}</span>
            </div>
            <h3>{{ __('customer.items') }}</h3>
            @foreach ($suborder->items as $item)
                <div class="item-row">
                    <div>
                        <strong>{{ $item->product_snapshot['name'] ?? $item->product_snapshot['product_name'] ?? __('customer.item') }}</strong>
                        @if (!empty($item->product_snapshot['variant_label']))
                            <div class="muted">{{ $item->product_snapshot['variant_label'] }}</div>
                        @endif
                        <div class="muted">{{ mahline_quantity($item->quantity, $item->unit) }} × {{ !empty($item->product_snapshot['reference_value']) ? mahline_quantity($item->product_snapshot['reference_value'], $item->unit) : '' }} {{ $item->unit }}</div>
                        <div class="muted">{{ __('customer.state') }} : {{ $statusLabels[$item->status->value] ?? $item->status->value }}</div>
                    </div>
                    <strong>{{ mahline_money($item->line_total, $order->currency) }}</strong>
                </div>
            @endforeach
            <div class="total-row">
                <span>{{ __('customer.cooperative_total') }}</span>
                <strong>{{ mahline_money($suborder->grand_total, $order->currency) }}</strong>
            </div>

            @if ($suborder->status->value === 'awaiting_cooperative')
                <form method="POST" action="{{ route('customer.orders.cooperative-orders.cancel', [$order, $suborder]) }}" class="mt-3">
                    @csrf
                    <label for="cancel-reason-{{ $suborder->getKey() }}">{{ __('customer.cancel_reason') }}</label>
                    <textarea id="cancel-reason-{{ $suborder->getKey() }}" name="reason" required minlength="3" maxlength="2000" rows="3"></textarea>
                    @error('reason')
                        <p role="alert">{{ $message }}</p>
                    @enderror
                    <button type="submit" onclick="return confirm(@json(__('customer.confirm_cancel')))">{{ __('customer.cancel_suborder') }}</button>
                </form>
                <p class="muted">{{ __('customer.cancel_only_pending') }}</p>
            @endif

            @php
                $progressSteps = [
                    ['status' => 'confirmed', 'label' => __('customer.statuses.confirmed'), 'icon' => '✓'],
                    ['status' => 'preparing', 'label' => __('customer.statuses.preparing'), 'icon' => '⚙'],
                    ['status' => 'ready_for_shipment', 'label' => __('customer.statuses.ready_for_shipment'), 'icon' => '□'],
                    ['status' => 'shipped', 'label' => __('customer.statuses.shipped'), 'icon' => '↗'],
                    ['status' => 'delivered', 'label' => __('customer.statuses.delivered'), 'icon' => '✓'],
                ];
                $progressIndexes = [
                    'confirmed' => 0,
                    'preparing' => 1,
                    'ready_for_shipment' => 2,
                    'shipped' => 3,
                    'delivered' => 4,
                ];
                $currentProgressIndex = $progressIndexes[$suborder->status->value] ?? -1;
                $progressHistory = $suborder->statusHistories->keyBy('to_status');
                $isProgressException = in_array($suborder->status->value, ['refused', 'expired', 'returned', 'cancelled'], true);
            @endphp

            <div class="order-progress" role="region" aria-label="{{ __('customer.progress') }}" tabindex="0">
                @if ($isProgressException)
                    <p class="order-progress-exception">
                        {{ $statusLabels[$suborder->status->value] ?? $suborder->status->value }}
                        @if ($suborder->statusHistories->last()?->reason)
                            — {{ $suborder->statusHistories->last()->reason }}
                        @endif
                    </p>
                @else
                    <ol class="order-progress-track" aria-label="{{ __('customer.delivery_steps') }}">
                        @foreach ($progressSteps as $stepIndex => $step)
                            @php
                                $stepEvent = $progressHistory->get($step['status']);
                                $isStepComplete = $currentProgressIndex >= $stepIndex;
                                $isStepCurrent = $currentProgressIndex === $stepIndex;
                            @endphp
                            <li class="order-progress-step {{ $isStepComplete ? 'is-complete' : '' }} {{ $isStepCurrent ? 'is-current' : '' }}" @if ($isStepCurrent) aria-current="step" @endif>
                                <span class="order-progress-icon" aria-hidden="true">{{ $isStepComplete ? '✓' : $step['icon'] }}</span>
                                <span class="order-progress-label">{{ $step['label'] }}</span>
                                @if ($stepEvent?->occurred_at)
                                    <time class="order-progress-date" datetime="{{ $stepEvent->occurred_at->toIso8601String() }}">{{ $stepEvent->occurred_at->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</time>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                    @if ($currentProgressIndex >= 0)
                        <p class="order-progress-current">{{ __('customer.current_step') }} : {{ $progressSteps[$currentProgressIndex]['label'] }}</p>
                    @else
                        <p class="muted">{{ __('customer.awaiting_validation') }}</p>
                    @endif
                @endif
            </div>


        </section>
    @endforeach

    @if (is_array($order->delivery_address_snapshot))
        <section class="card">
            <h2>{{ __('customer.shipping_address') }}</h2>
            @php
                $addressSnapshot = $order->delivery_address_snapshot;
                $addressLines = collect([
                    trim(implode(' ', array_filter([
                        $addressSnapshot['number'] ?? null,
                        $addressSnapshot['street'] ?? null,
                    ], fn ($value) => $value !== null && trim((string) $value) !== ''))),
                    filled($addressSnapshot['floor'] ?? null) ? __('customer.floor_label').' : '.$addressSnapshot['floor'] : null,
                    filled($addressSnapshot['postal_code'] ?? null) ? __('customer.postal_label').' : '.$addressSnapshot['postal_code'] : null,
                    $addressSnapshot['city'] ?? null,
                    $addressSnapshot['region'] ?? null,
                    $addressSnapshot['country_name'] ?? null,
                ])->filter(fn ($value) => is_scalar($value) && trim((string) $value) !== '')->values();
            @endphp
            <p class="address">{{ $addressLines->implode("\n") }}</p>
        </section>
    @endif


@endsection
