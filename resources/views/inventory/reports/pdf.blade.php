<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('operations.stock_report_title') }} — MAHLINE</title>
    <style>
        @page { margin: 32px 36px 48px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #202124; }
        .mahline-pdf-logo { width: 170px; height: auto; display: block; margin: 0 0 8px; }
.pdf-brand { display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }
h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 13px; margin-top: 20px; }
        .meta { color: #5f6368; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d7dce1; padding: 5px; text-align: left; }
        th { background: #f1f3f4; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <div class="pdf-brand">@if($logoDataUri ?? false)<img class="mahline-pdf-logo" src="{{ $logoDataUri }}" alt="MAHLINE">@else<span>MAHLINE</span>@endif</div>
    <h1>{{ __('operations.stock_report_title') }}</h1>
    <div class="meta">
        {{ __('operations.cooperative') }} : {{ $cooperativeName }} · {{ __('operations.created_at') }} {{ $generatedAt->format('d/m/Y H:i') }}
        @if($simplified) · {{ __('operations.stock_report_simplified') }} @endif
    </div>

    @unless($simplified)
        @if(($reportCounts['movements'] ?? 0) > count($movements)
            || ($reportCounts['alerts'] ?? 0) > count($alerts)
            || ($reportCounts['countSessions'] ?? 0) > count($countSessions)
            || ($reportCounts['quarantines'] ?? 0) > count($quarantines))
            <p class="muted">
                {{ __('operations.stock_report_history_limited') }}
                @if(($reportCounts['movements'] ?? 0) > count($movements))
                    {{ __('operations.stock_report_movements') }}: {{ count($movements) }}/{{ $reportCounts['movements'] }}.
                @endif
                @if(($reportCounts['alerts'] ?? 0) > count($alerts))
                    {{ __('operations.stock_report_alerts') }}: {{ count($alerts) }}/{{ $reportCounts['alerts'] }}.
                @endif
                @if(($reportCounts['countSessions'] ?? 0) > count($countSessions))
                    {{ __('operations.stock_report_physical_inventories') }}: {{ count($countSessions) }}/{{ $reportCounts['countSessions'] }}.
                @endif
                @if(($reportCounts['quarantines'] ?? 0) > count($quarantines))
                    {{ __('operations.stock_report_quarantines') }}: {{ count($quarantines) }}/{{ $reportCounts['quarantines'] }}.
                @endif
            </p>
        @endif
    @endunless

    <h2>{{ __('operations.stock_report_state') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('operations.stock_report_type') }}</th><th>{{ __('operations.stock_report_item') }}</th><th>{{ __('operations.stock_report_unit') }}</th><th>{{ __('operations.stock_report_availability') }}</th>
                @unless($simplified)
                    <th>{{ __('operations.stock_report_physical') }}</th><th>{{ __('operations.stock_report_reserved') }}</th><th>{{ __('operations.stock_report_quarantine') }}</th><th>{{ __('operations.stock_report_authorized_quarantine') }}</th><th>{{ __('operations.stock_report_available') }}</th><th>{{ __('operations.stock_report_threshold') }}</th>
                @endunless
            </tr>
        </thead>
        <tbody>
            @forelse($stocks as $stock)
                <tr>
                    <td>{{ $stock['stockable_type'] }}</td>
                    <td>{{ $stock['stockable_name'] }}</td>
                    <td>{{ $stock['unit_code'] }}</td>
                    <td>{{ $stock['status'] }}</td>
                    @unless($simplified)
                        <td>{{ mahline_quantity($stock['quantity_on_hand'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['quantity_reserved'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['quantity_quarantined'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['quantity_quarantine_authorized'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['available_quantity'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['low_stock_threshold'], $stock['unit_code']) }}</td>
                    @endunless
                </tr>
            @empty
                <tr><td colspan="{{ $simplified ? 4 : 10 }}">{{ __('operations.stock_report_no_stock') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    @unless($simplified)
        <h2>{{ __('operations.stock_report_movements') }}</h2>
        <table>
            <thead><tr><th>{{ __('operations.stock_report_date') }}</th><th>{{ __('operations.stock_report_type') }}</th><th>{{ __('operations.stock_report_change') }}</th><th>{{ __('operations.stock_report_reason') }}</th><th>{{ __('operations.stock_report_item') }}</th><th>{{ __('operations.stock_report_author') }}</th></tr></thead>
            <tbody>
                @forelse($movements as $movement)
                    <tr>
                        <td>{{ $movement->occurred_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</td>
                        <td>{{ __('operations.stock_report_movement_types.'.$movement->movement_type) }}</td>
                        <td>{{ mahline_quantity($movement->quantity_delta, $movement->unit_code) }} {{ $movement->unit_code }}</td>
                        <td>{{ $movement->reason }}</td>
                        <td>{{ $movement->stockable_name ?? __('operations.no_products') }}</td>
                        <td>{{ $movement->actor_name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">{{ __('operations.stock_report_no_movements') }}</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>{{ __('operations.stock_report_alerts') }}</h2>
        <table>
            <thead><tr><th>{{ __('operations.stock_report_type') }}</th><th>{{ __('operations.stock_report_triggered') }}</th><th>{{ __('operations.stock_report_availability_trigger') }}</th><th>{{ __('operations.stock_report_threshold_short') }}</th><th>{{ __('operations.stock_report_cleared') }}</th></tr></thead>
            <tbody>
                @forelse($alerts as $alert)
                    <tr><td>{{ $alert->alert_type }}</td><td>{{ $alert->triggered_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</td><td>{{ mahline_quantity($alert->available_quantity_at_trigger, $alert->stock?->unit_code) }}</td><td>{{ $alert->threshold_at_trigger !== null ? mahline_quantity($alert->threshold_at_trigger, $alert->stock?->unit_code) : '—' }}</td><td>{{ $alert->cleared_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? __('operations.stock_report_active') }}</td></tr>
                @empty
                    <tr><td colspan="5">{{ __('operations.stock_report_no_alert') }}</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>{{ __('operations.stock_report_physical_inventories') }}</h2>
        <table>
            <thead><tr><th>{{ __('operations.stock_report_session') }}</th><th>{{ __('operations.stock_report_start') }}</th><th>{{ __('operations.stock_report_status') }}</th><th>{{ __('operations.stock_report_stock_column') }}</th><th>{{ __('operations.stock_report_expected') }}</th><th>{{ __('operations.stock_report_counted') }}</th><th>{{ __('operations.stock_report_difference') }}</th><th>{{ __('operations.stock_report_reason') }}</th></tr></thead>
            <tbody>
                @forelse($countSessions as $session)
                    @foreach($session->items as $item)
                        <tr><td>{{ __('operations.stock_report_session') }}</td><td>{{ $session->started_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</td><td>{{ match($session->status) { 'in_progress' => __('operations.count_status_in_progress'), 'partially_validated' => __('operations.count_status_partially_validated'), 'completed' => __('operations.count_status_completed'), 'cancelled' => __('operations.count_status_cancelled'), default => $session->status } }}</td><td>{{ $item->stockable_name ?? __('operations.no_products') }}</td><td>{{ mahline_quantity($item->expected_quantity, $item->stock?->unit_code) }}</td><td>{{ $item->counted_quantity !== null ? mahline_quantity($item->counted_quantity, $item->stock?->unit_code) : '—' }}</td><td>{{ $item->difference_quantity !== null ? mahline_quantity($item->difference_quantity, $item->stock?->unit_code) : '—' }}</td><td>{{ $item->difference_reason }}</td></tr>
                    @endforeach
                @empty
                    <tr><td colspan="8">{{ __('operations.stock_report_no_session') }}</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>{{ __('operations.stock_report_quarantines') }}</h2>
        <table>
            <thead><tr><th>{{ __('operations.stock_report_received') }}</th><th>{{ __('operations.stock_report_stock_column') }}</th><th>{{ __('operations.stock_report_quantity_received') }}</th><th>{{ __('operations.stock_report_remaining') }}</th><th>{{ __('operations.stock_report_authorized') }}</th><th>{{ __('operations.stock_report_status') }}</th><th>{{ __('operations.stock_report_inspection') }}</th><th>{{ __('operations.stock_report_reason') }}</th></tr></thead>
            <tbody>
                @forelse($quarantines as $quarantine)
                    <tr><td>{{ $quarantine->received_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</td><td>{{ $quarantine->stockable_name ?? __('operations.no_products') }}</td><td>{{ mahline_quantity($quarantine->quantity_received, $quarantine->stock?->unit_code) }}</td><td>{{ mahline_quantity($quarantine->quantity_remaining, $quarantine->stock?->unit_code) }}</td><td>{{ mahline_quantity($quarantine->quantity_authorized, $quarantine->stock?->unit_code) }}</td><td>{{ match($quarantine->status) {'pending_inspection' => __('operations.quarantine_pending_inspection'), 'released' => __('operations.quarantine_released'), 'non_compliant' => __('operations.quarantine_non_compliant'), 'partially_authorized' => __('operations.quarantine_partially_authorized'), 'authorized_for_sale' => __('operations.quarantine_authorized_for_sale'), default => $quarantine->status} }}</td><td>{{ match($quarantine->inspection_result) {'pending' => __('operations.inspection_pending'), 'compliant' => __('operations.inspection_compliant'), 'non_compliant' => __('operations.inspection_non_compliant'), default => $quarantine->inspection_result} }}</td><td>{{ $quarantine->inspection_reason ?? $quarantine->reason }}</td></tr>
                @empty
                    <tr><td colspan="8">{{ __('operations.stock_report_no_quarantine') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    @endunless
    <p class="muted">{{ __('operations.stock_report_confidential') }}</p>
</body>
</html>
