@php
    $orderProgressSteps = [
        ['status' => 'confirmed', 'icon' => '✓'],
        ['status' => 'preparing', 'icon' => '⚙'],
        ['status' => 'ready_for_shipment', 'icon' => '□'],
        ['status' => 'shipped', 'icon' => '↗'],
        ['status' => 'delivered', 'icon' => '✓'],
    ];
    $orderProgressIndexes = [
        'confirmed' => 0,
        'preparing' => 1,
        'ready_for_shipment' => 2,
        'shipped' => 3,
        'delivered' => 4,
    ];
    $orderProgressIndex = $orderProgressIndexes[$suborder->status->value] ?? -1;
    $orderProgressHistory = $suborder->statusHistories->keyBy('to_status');
    $orderProgressIsException = in_array($suborder->status->value, ['refused', 'expired', 'returned', 'cancelled'], true);
@endphp

<section class="card order-visual-progress" data-testid="cooperative-order-visual-progress" aria-label="{{ __('customer.progress') }}">
    <h2>{{ __('customer.progress') }}</h2>
    @if ($orderProgressIsException)
        <div class="order-visual-exception" role="status">
            <span class="order-visual-exception-icon" aria-hidden="true">!</span>
            <div>
                <strong>{{ __('customer.statuses.'.$suborder->status->value) }}</strong>
                @if ($suborder->refusal_reason)
                    <p>{{ $suborder->refusal_reason }}</p>
                @elseif ($suborder->statusHistories->last()?->reason)
                    <p>{{ $suborder->statusHistories->last()->reason }}</p>
                @endif
            </div>
        </div>
    @else
        <ol class="order-visual-track" aria-label="{{ __('customer.delivery_steps') }}">
            @foreach ($orderProgressSteps as $stepIndex => $step)
                @php
                    $stepHistory = $orderProgressHistory->get($step['status']);
                    $stepComplete = $orderProgressIndex >= $stepIndex;
                    $stepCurrent = $orderProgressIndex === $stepIndex;
                @endphp
                <li class="order-visual-step {{ $stepComplete ? 'is-complete' : '' }} {{ $stepCurrent ? 'is-current' : '' }}"
                    @if ($stepCurrent) aria-current="step" @endif>
                    <span class="order-visual-icon" aria-hidden="true">{{ $stepComplete ? '✓' : $step['icon'] }}</span>
                    <span class="order-visual-label">{{ __('customer.statuses.'.$step['status']) }}</span>
                    @if ($stepHistory?->occurred_at)
                        <time class="order-visual-date" datetime="{{ $stepHistory->occurred_at->toIso8601String() }}">
                            {{ $stepHistory->occurred_at->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}
                        </time>
                    @endif
                </li>
            @endforeach
        </ol>
        @if ($orderProgressIndex >= 0)
            <p class="order-visual-current">{{ __('customer.current_step') }} : {{ __('customer.statuses.'.$suborder->status->value) }}</p>
        @else
            <p class="order-visual-waiting" role="status">{{ __('customer.awaiting_validation') }}</p>
        @endif
    @endif
</section>

<style>
.order-visual-progress{border:1px solid #dce8e0;background:linear-gradient(145deg,#fff,#f7faf8)}
.order-visual-progress h2{margin-bottom:20px}
.order-visual-track{display:flex;align-items:flex-start;list-style:none;margin:0;padding:8px 0 12px;min-width:0}
.order-visual-step{position:relative;flex:1;min-width:0;text-align:center;padding:0 7px;color:#87938d}
.order-visual-step:not(:last-child):after{content:"";position:absolute;z-index:0;top:17px;left:calc(50% + 19px);right:calc(-50% + 19px);height:3px;border-radius:3px;background:#e2e9e5}
.order-visual-step.is-complete:not(:last-child):after{background:#43856d}
.order-visual-icon{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;width:36px;height:36px;margin:0 auto 9px;border:2px solid #dce5df;border-radius:50%;background:#fff;color:#829087;font-size:15px;font-weight:700}
.order-visual-step.is-complete .order-visual-icon{border-color:#43856d;background:#43856d;color:#fff}
.order-visual-step.is-current .order-visual-icon{box-shadow:0 0 0 5px #e8f2ed;border-color:#1d5b49;background:#1d5b49;color:#fff}
.order-visual-label{display:block;font-size:12px;font-weight:650;line-height:1.4;color:#6b7871;overflow-wrap:anywhere}
.order-visual-step.is-complete .order-visual-label{color:#25483b}
.order-visual-date{display:block;margin-top:5px;font-size:10px;color:#87938d;overflow-wrap:anywhere}
.order-visual-current,.order-visual-waiting{margin:12px 0 0;color:#1d5b49;font-size:13px;font-weight:650}
.order-visual-exception{display:flex;align-items:flex-start;gap:12px;padding:14px;border-radius:10px;background:#fff3e7;color:#85551c}
.order-visual-exception-icon{display:flex;flex:0 0 30px;width:30px;height:30px;align-items:center;justify-content:center;border-radius:50%;background:#f4d8b7;font-weight:800}
.order-visual-exception p{margin:5px 0 0;overflow-wrap:anywhere}
@media(max-width:680px){.order-visual-progress{overflow-x:auto}.order-visual-track{min-width:590px}.order-visual-label{font-size:11px}}
</style>
