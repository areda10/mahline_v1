@extends('layouts.carrier')

@section('title', __('delivery.cod_remittances'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('delivery.cod_remittances') }}</h1>
        <p class="muted">{{ __('delivery.remittance_carrier_intro') }}</p>
    </div>
</div>

<div class="mission-stats">
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('finance.carrier_cod_collected_total') }}</span>
        <strong>{{ mahline_money($codBalance['collected_total']) }}</strong>
        <span class="muted">{{ __('finance.carrier_cod_collected_help') }}</span>
    </article>
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('finance.carrier_cod_remitted_total') }}</span>
        <strong>{{ mahline_money($codBalance['remitted_total']) }}</strong>
        <span class="muted">{{ __('finance.carrier_cod_remitted_help') }}</span>
    </article>
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('finance.carrier_cod_outstanding_total') }}</span>
        <strong>{{ mahline_money($codBalance['outstanding_total']) }}</strong>
        <span class="muted">{{ __('finance.carrier_cod_outstanding_help') }}</span>
    </article>
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('finance.carrier_cod_over_remitted_total') }}</span>
        <strong>{{ mahline_money($codBalance['over_remitted_total']) }}</strong>
        <span class="muted">{{ __('finance.carrier_cod_over_remitted_help') }}</span>
    </article>
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('finance.carrier_cod_unapplied_total') }}</span>
        <strong>{{ mahline_money($codBalance['unapplied_total']) }}</strong>
        <span class="muted">{{ __('finance.carrier_cod_unapplied_help') }}</span>
    </article>
</div>

<div class="mission-stats">
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('delivery.remittance_total') }}</span>
        <strong>{{ (int) ($summary->total_count ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.remittance_records') }}</span>
    </article>
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('delivery.remittance_pending') }}</span>
        <strong>{{ (int) ($summary->pending_count ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.remittance_waiting_confirmation') }}</span>
    </article>
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('delivery.remittance_declared_total') }}</span>
        <strong>{{ mahline_money($summary->declared_total ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.remittance_all_declarations') }}</span>
    </article>
    <article class="mission-stat">
        <span class="mission-stat-label">{{ __('delivery.remittance_received_total') }}</span>
        <strong>{{ mahline_money($summary->received_total ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.remittance_confirmed_only') }}</span>
    </article>
</div>

<div class="card">
    <h2>{{ __('delivery.remittance_declare_title') }}</h2>
    <p class="muted">{{ __('delivery.remittance_declare_help') }}</p>
    @if($errors->any())
        <div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route('delivery.cod-remittances.store') }}">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="period_start">{{ __('delivery.remittance_period_start') }}</label>
                <input id="period_start" type="date" name="period_start" required value="{{ old('period_start', now()->startOfMonth()->toDateString()) }}">
                @error('period_start')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="period_end">{{ __('delivery.remittance_period_end') }}</label>
                <input id="period_end" type="date" name="period_end" required value="{{ old('period_end', now()->toDateString()) }}">
                @error('period_end')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="declared_amount">{{ __('delivery.remittance_declared_amount') }} (MAD)</label>
                <input id="declared_amount" type="number" name="declared_amount" min="0.01" max="999999999999.99" step="0.01" inputmode="decimal" required value="{{ old('declared_amount') }}">
                @error('declared_amount')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="payment_method">{{ __('delivery.remittance_payment_method') }}</label>
                <select id="payment_method" name="payment_method" required>
                    <option value="bank_transfer" @selected(old('payment_method', 'bank_transfer') === 'bank_transfer')>{{ __('delivery.remittance_bank_transfer') }}</option>
                    <option value="cash" @selected(old('payment_method') === 'cash')>{{ __('delivery.remittance_cash') }}</option>
                </select>
                @error('payment_method')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="transfer_reference">{{ __('delivery.remittance_payment_reference') }}</label>
                <input id="transfer_reference" type="text" name="transfer_reference" maxlength="120" value="{{ old('transfer_reference') }}" @required(old('payment_method', 'bank_transfer') === 'bank_transfer')>
                <small class="muted">{{ __('delivery.remittance_payment_reference_help') }}</small>
                @error('transfer_reference')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>
        <script>
            (() => {
                const method = document.getElementById('payment_method');
                const reference = document.getElementById('transfer_reference');
                if (!method || !reference) return;
                const syncReferenceRequirement = () => {
                    reference.required = method.value === 'bank_transfer';
                    reference.setAttribute('aria-required', reference.required ? 'true' : 'false');
                };
                method.addEventListener('change', syncReferenceRequirement);
                syncReferenceRequirement();
            })();
        </script>
        <div class="field">
            <label for="notes">{{ __('delivery.remittance_notes') }}</label>
            <textarea id="notes" name="notes" maxlength="5000">{{ old('notes') }}</textarea>
            @error('notes')<p class="error">{{ $message }}</p>@enderror
        </div>
        <p class="muted">{{ __('delivery.remittance_declaration_warning') }}</p>
        <button class="button" type="submit">{{ __('delivery.remittance_declare_submit') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('delivery.remittance_history') }}</h2>
    @if($remittances->isEmpty())
        <div class="empty">{{ __('delivery.remittance_no_records') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('delivery.remittance_reference') }}</th>
                        <th>{{ __('delivery.remittance_period') }}</th>
                        <th>{{ __('delivery.remittance_declared_amount') }}</th>
                        <th>{{ __('delivery.remittance_received_amount') }}</th>
                        <th>{{ __('delivery.remittance_unapplied_amount') }}</th>
                        <th>{{ __('delivery.remittance_status') }}</th>
                        <th>{{ __('delivery.remittance_allocations') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($remittances as $remittance)
                        <tr>
                            <td>
                                <strong>{{ $remittance->reference }}</strong>
                                <div class="muted">{{ $remittance->payment_method === 'cash' ? __('delivery.remittance_cash') : __('delivery.remittance_bank_transfer') }}</div>
                                @if($remittance->payment_reference)<div class="muted">{{ $remittance->payment_reference }}</div>@endif
                                <div class="muted">{{ $remittance->declared_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</div>
                            </td>
                            <td>{{ $remittance->period_start?->format('d/m/Y') }} — {{ $remittance->period_end?->format('d/m/Y') }}</td>
                            <td>{{ mahline_money($remittance->declared_amount) }}</td>
                            <td>{{ $remittance->received_amount !== null ? mahline_money($remittance->received_amount) : '—' }}</td>
                            <td>{{ mahline_money($remittance->unapplied_amount) }}</td>
                            <td><span class="badge">{{ $remittance->status === 'pending' ? __('delivery.remittance_pending') : __('delivery.remittance_confirmed') }}</span></td>
                            <td>
                                @forelse($remittance->allocations as $allocation)
                                    <div>{{ $allocation->mission?->id }} — {{ mahline_money($allocation->amount) }}</div>
                                @empty
                                    —
                                @endforelse
                                @if($remittance->events->isNotEmpty())
                                    <details class="mt-2">
                                        <summary>{{ __('delivery.remittance_history') }}</summary>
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
