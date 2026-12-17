@extends('layouts.root')

@section('title', __('finance.carrier_remittances'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('finance.carrier_remittances') }}</h1>
        <p class="muted">{{ __('finance.carrier_remittance_intro') }}</p>
    </div>
    <div class="actions">
        <span class="badge">{{ __('finance.carrier_remittance_pending_count', ['count' => $pendingCount]) }}</span>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('root.backoffice.carrier-cod-remittances.index') }}" class="form-grid">
        <div class="field">
            <label for="status">{{ __('finance.carrier_remittance_status') }}</label>
            <select id="status" name="status">
                <option value="">{{ __('finance.carrier_remittance_all') }}</option>
                <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('finance.carrier_remittance_pending') }}</option>
                <option value="confirmed" @selected(($filters['status'] ?? '') === 'confirmed')>{{ __('finance.carrier_remittance_confirmed') }}</option>
            </select>
        </div>
        <div class="field">
            <label for="q">{{ __('finance.carrier_remittance_search') }}</label>
            <input id="q" type="search" name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}">
        </div>
        <div class="field">
            <label for="from">{{ __('finance.carrier_remittance_from') }}</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="field">
            <label for="to">{{ __('finance.carrier_remittance_to') }}</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="actions">
            <button class="button" type="submit">{{ __('finance.apply_filters') }}</button>
            <a class="button button-secondary" href="{{ route('root.backoffice.carrier-cod-remittances.index') }}">{{ __('finance.clear_filters') }}</a>
        </div>
    </form>
    @if($errors->any())<div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
</div>

<div class="card">
    <h2>{{ __('finance.carrier_cod_balance_title') }}</h2>
    @if($carrierBalances->isEmpty())
        <div class="empty">{{ __('finance.carrier_cod_balance_empty') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('finance.carrier_remittance_carrier') }}</th>
                        <th>{{ __('finance.carrier_cod_collected_total') }}</th>
                        <th>{{ __('finance.carrier_cod_remitted_total') }}</th>
                        <th>{{ __('finance.carrier_cod_outstanding_total') }}</th>
                        <th>{{ __('finance.carrier_cod_over_remitted_total') }}</th>
                        <th>{{ __('finance.carrier_cod_unapplied_total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($carrierBalances as $balance)
                        <tr>
                            <td>{{ $balance->carrier_name }}</td>
                            <td>{{ mahline_money($balance->collected_total) }}</td>
                            <td>{{ mahline_money($balance->remitted_total) }}</td>
                            <td><strong>{{ mahline_money($balance->outstanding_total) }}</strong></td>
                            <td>{{ mahline_money($balance->over_remitted_total) }}</td>
                            <td>{{ mahline_money($balance->unapplied_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <h2>{{ __('finance.carrier_remittance_list') }}</h2>
    @if($remittances->isEmpty())
        <div class="empty">{{ __('finance.carrier_remittance_none') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('finance.carrier_remittance_reference') }}</th>
                        <th>{{ __('finance.carrier_remittance_carrier') }}</th>
                        <th>{{ __('finance.carrier_remittance_period') }}</th>
                        <th>{{ __('finance.carrier_remittance_declared') }}</th>
                        <th>{{ __('delivery.remittance_payment_reference') }}</th>
                        <th>{{ __('finance.carrier_remittance_confirmation') }}</th>
                        <th>{{ __('finance.carrier_remittance_allocations') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($remittances as $remittance)
                        <tr>
                            <td>
                                <strong>{{ $remittance->reference }}</strong>
                                <div class="muted">{{ $remittance->declared_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</div>
                                <span class="badge">{{ $remittance->status === 'pending' ? __('finance.carrier_remittance_pending') : __('finance.carrier_remittance_confirmed') }}</span>
                            </td>
                            <td>{{ $remittance->carrier?->name }}</td>
                            <td>{{ $remittance->period_start?->format('d/m/Y') }} — {{ $remittance->period_end?->format('d/m/Y') }}</td>
                            <td>
                                <strong>{{ mahline_money($remittance->declared_amount) }}</strong>
                                @if($remittance->received_amount !== null)
                                    <div>{{ __('finance.carrier_remittance_received') }} : {{ mahline_money($remittance->received_amount) }}</div>
                                    <div class="muted">{{ __('finance.carrier_remittance_difference') }} : {{ mahline_money($remittance->received_difference) }}</div>
                                    <div class="muted">{{ __('finance.carrier_remittance_unapplied') }} : {{ mahline_money($remittance->unapplied_amount) }}</div>
                                @endif
                                @if($remittance->notes)<p class="muted">{{ $remittance->notes }}</p>@endif
                            </td>
                            <td>
                                <div>{{ $remittance->payment_method === 'cash' ? __('delivery.remittance_cash') : __('delivery.remittance_bank_transfer') }}</div>
                                <div class="muted">{{ $remittance->payment_reference ?: '—' }}</div>
                            </td>
                            <td>
                                @if($remittance->status === 'pending')
                                    <form method="POST" action="{{ route('root.backoffice.carrier-cod-remittances.confirm', $remittance) }}">
                                        @csrf
                                        <label for="received-{{ $remittance->id }}">{{ __('finance.carrier_remittance_received_amount') }} (MAD)</label>
                                        <input id="received-{{ $remittance->id }}" type="number" name="received_amount" min="0.01" max="999999999999.99" step="0.01" inputmode="decimal" required>
                                        @error('received_amount')<p class="error">{{ $message }}</p>@enderror
                                        <button class="button" type="submit">{{ __('finance.carrier_remittance_confirm_action') }}</button>
                                    </form>
                                @else
                                    <div>{{ $remittance->confirmed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</div>
                                    <div class="muted">{{ __('finance.carrier_remittance_confirmed') }}</div>
                                @endif
                            </td>
                            <td>
                                @forelse($remittance->allocations as $allocation)
                                    <div>{{ $allocation->mission?->id }} — {{ mahline_money($allocation->amount) }}</div>
                                @empty
                                    —
                                @endforelse
                                @if($remittance->events->isNotEmpty())
                                    <details class="mt-2">
                                        <summary>{{ __('finance.carrier_remittance_timeline') }}</summary>
                                        @foreach($remittance->events as $event)
                                            <div class="muted">
                                                {{ $event->event_type === 'declared' ? __('finance.carrier_remittance_event_declared') : __('finance.carrier_remittance_event_confirmed') }}
                                                · {{ $event->occurred_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}
                                                @if($event->event_type === 'confirmed')
                                                    <div>{{ __('finance.carrier_remittance_event_amounts', ['declared' => $event->payload['declared_amount'] ?? '—', 'received' => $event->payload['received_amount'] ?? '—']) }}</div>
                                                    <div>{{ __('finance.carrier_remittance_event_allocation', ['allocated' => $event->payload['allocated_amount'] ?? '—', 'unapplied' => $event->payload['unapplied_amount'] ?? '—']) }}</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($remittances->hasPages())<div class="pagination">{{ $remittances->links() }}</div>@endif
    @endif
</div>
@endsection
