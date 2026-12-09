@extends(auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('operations.count_session_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('operations.count_session_title') }}</h1>
            <p class="muted">
                {{ __('operations.cooperative') }} : {{ $session['cooperative_name'] }} ·
                {{ __('operations.inventory_type') }} : {{ ($session['inventory_type'] ?? 'partial') === 'full' ? __('operations.inventory_full') : __('operations.inventory_partial') }} ·
                {{ __('operations.count_started') }} {{ $session['started_at'] ? \Illuminate\Support\Carbon::parse($session['started_at'])->format('d/m/Y H:i') : '—' }}
            </p>
        </div>
        <a class="button button-secondary" href="{{ route('backoffice.inventory.index') }}">{{ __('operations.count_session_back') }}</a>
    </div>

    <section class="card">
        <div class="actions">
            <span class="badge">{{ ($session['inventory_type'] ?? 'partial') === 'full' ? __('operations.inventory_full') : __('operations.inventory_partial') }}</span>
            <span class="badge">{{ match($session['status']) {'in_progress' => __('operations.count_status_in_progress'), 'partially_validated' => __('operations.count_status_partially_validated'), 'completed' => __('operations.count_status_completed'), 'cancelled' => __('operations.count_status_cancelled'), default => $session['status']} }}</span>
            <span class="muted">{{ __('operations.count_started') }} : {{ $session['started_at'] ? \Illuminate\Support\Carbon::parse($session['started_at'])->format('d/m/Y H:i') : '—' }}</span>
            @if($session['completed_at'])
                <span class="muted">{{ __('operations.count_finished') }} : {{ \Illuminate\Support\Carbon::parse($session['completed_at'])->format('d/m/Y H:i') }}</span>
            @endif
        </div>
    </section>

    <div class="alert alert-error" role="alert" data-inventory-error hidden></div>

    <section class="card">
        <h2>{{ __('operations.count_items') }}</h2>
        @if($session['items'] === [])
            <p class="empty">{{ __('operations.count_no_items') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('operations.products') }} / {{ __('operations.variant') }}</th>
                            <th>{{ __('operations.unit') }}</th>
                            @if($session['can_manage'])
                                <th>{{ __('operations.count_theoretical') }}</th>
                            @endif
                            <th>{{ __('operations.count_counted') }}</th>
                            @if($session['can_manage'])
                                <th>{{ __('operations.count_difference') }}</th>
                                <th>{{ __('operations.count_difference_reason') }}</th>
                            @endif
                            <th>{{ __('operations.status') }}</th>
                            @if(in_array($session['status'], ['in_progress', 'partially_validated'], true))
                                <th>{{ __('operations.action') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($session['items'] as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item['stockable_type'] === 'variant' ? __('operations.variant') : __('operations.product') }}</strong>
                                    <div>{{ $item['stockable_name'] }}</div>
                                </td>
                                <td>{{ $item['unit_code'] }}</td>
                                @if($session['can_manage'])
                                    <td>{{ mahline_quantity($item['expected_quantity'], $item['unit_code']) }}</td>
                                @endif
                                <td>{{ $item['counted_quantity'] !== null ? mahline_quantity($item['counted_quantity'], $item['unit_code']) : '—' }}</td>
                                @if($session['can_manage'])
                                    <td>{{ $item['difference_quantity'] !== null ? mahline_quantity($item['difference_quantity'], $item['unit_code']) : '—' }}</td>
                                    <td>{{ $item['difference_reason'] ?? '—' }}</td>
                                @endif
                                <td><span class="badge">{{ $item['status'] === 'validated' ? __('operations.count_item_validated') : __('operations.count_item_pending') }}</span></td>
                                @if(in_array($session['status'], ['in_progress', 'partially_validated'], true))
                                    <td>
                                        @if($item['status'] !== 'validated')
                                            <form method="POST"
                                                  action="{{ route('backoffice.inventory.count-sessions.items.count', ['sessionId' => $session['id'], 'itemId' => $item['id']]) }}"
                                                  data-inventory-json-form>
                                                @csrf
                                                <label class="sr-only" for="count-{{ $item['id'] }}">{{ __('operations.count_counted_quantity') }}</label>
                                                <input id="count-{{ $item['id'] }}" name="counted_quantity" type="number" min="0" step="1" inputmode="numeric"
                                                       value="{{ $item['counted_quantity'] !== null ? number_format((float) $item['counted_quantity'], 0, '.', '') : '' }}" required placeholder="{{ __('operations.count_counted_quantity') }}">
                                                <label class="sr-only" for="reason-{{ $item['id'] }}">{{ __('operations.count_difference_reason') }}</label>
                                                <input id="reason-{{ $item['id'] }}" name="reason" type="text"
                                                       placeholder="{{ __('operations.count_reason_if_difference') }}">
                                                <button class="button button-small" type="submit">{{ __('operations.count_save') }}</button>
                                            </form>
                                        @else
                                            <span class="muted">{{ __('operations.count_validated') }}</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if($session['can_manage'] && in_array($session['status'], ['in_progress', 'partially_validated'], true))
        <section class="card">
            <h2>{{ __('operations.count_management') }}</h2>
            <div class="actions">
                <form method="POST"
                      action="{{ route('backoffice.inventory.count-sessions.validate', ['sessionId' => $session['id']]) }}"
                      data-inventory-json-form>
                    @csrf
                    <button class="button" type="submit">{{ __('operations.count_validate_items') }}</button>
                </form>
                <form method="POST"
                      action="{{ route('backoffice.inventory.count-sessions.cancel', ['sessionId' => $session['id']]) }}"
                      data-inventory-json-form>
                    @csrf
                    <input name="reason" type="text" placeholder="{{ __('operations.count_cancel_reason') }}" required>
                    <button class="button button-danger" type="submit">{{ __('operations.count_cancel_session') }}</button>
                </form>
            </div>
            <p class="muted">{{ __('operations.count_partial_note') }}</p>
        </section>
    @endif

    @if($session['can_manage'] && $session['participants'] !== [])
        <section class="card">
            <h2>{{ __('operations.count_participants') }}</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('operations.count_user') }}</th><th>{{ __('operations.count_role') }}</th><th>{{ __('operations.count_participation_since') }}</th></tr></thead>
                    <tbody>
                        @foreach($session['participants'] as $participant)
                            <tr>
                                <td><code>{{ $participant['user_id'] }}</code></td>
                                <td>{{ __('identity.roles.'.$participant['role']) }}</td>
                                <td>{{ $participant['joined_at'] ? \Illuminate\Support\Carbon::parse($participant['joined_at'])->format('d/m/Y H:i') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

@push('styles')
<style>
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
td form[data-inventory-json-form]{display:grid;gap:7px;min-width:170px}
td form input{max-width:180px}
</style>
@endpush

@push('scripts')
<script>
async function readInventoryCountJsonResponse(response) {
    if (response.redirected) {
        window.location.assign(response.url);
        return null;
    }

    const responseText = await response.text();
    try {
        return responseText.trim() === '' ? {} : JSON.parse(responseText);
    } catch {
        const message = response.status === 419
            ? @json(__('operations.js_session_expired'))
            : @json(__('operations.js_invalid_server_response'));
        throw new Error(message + ' (HTTP ' + response.status + ', ' + (response.headers.get('content-type') || 'type inconnu') + ')');
    }
}

document.querySelectorAll('[data-inventory-json-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const errorBox = document.querySelector('[data-inventory-error]');
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
        if (errorBox) errorBox.hidden = true;

        try {
            const payload = Object.fromEntries(new FormData(form).entries());
            delete payload._token;
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(payload),
            });
            const result = await readInventoryCountJsonResponse(response);
            if (result === null) return;

            if (!response.ok) {
                const messages = result.errors
                    ? Object.values(result.errors).flat().join(' ')
                    : (result.message || @json(__('operations.count_operation_failed')));
                throw new Error(messages);
            }

            window.location.reload();
        } catch (error) {
            if (errorBox) {
                errorBox.textContent = error.message || @json(__('operations.count_error'));
                errorBox.hidden = false;
            }
            if (button) button.disabled = false;
        }
    });
});
</script>
@endpush
