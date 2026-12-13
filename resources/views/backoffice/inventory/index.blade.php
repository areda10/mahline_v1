@extends(auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('operations.inventory_title'))

@section('content')
    <style>
        .inventory-product-image-cell { width: 104px; }
        .inventory-product-image { display:block; width:76px; height:76px; object-fit:cover; border-radius:12px; border:1px solid #e2e8e5; background:#f6f8f6; }
        .inventory-product-image-placeholder { display:flex; width:76px; height:76px; align-items:center; justify-content:center; border:1px dashed #cbd5d0; border-radius:12px; color:#94a3a0; background:#f6f8f6; }
        .inventory-quantity { white-space:nowrap; font-weight:700; font-variant-numeric:tabular-nums; }
        @media (max-width: 640px) { .inventory-product-image { width:60px; height:60px; } .inventory-product-image-placeholder { width:60px; height:60px; } }
    </style>

    <div class="page-header">
        <div>
            <h1>{{ __('operations.inventory_title') }}</h1>
            @if($defaultCooperativeName)
                <p class="muted">{{ __('operations.cooperative') }} : {{ $defaultCooperativeName }}</p>
            @endif
            <p class="muted">{{ __('operations.inventory_intro') }}</p>
        </div>
        <div class="actions">
            @if($canInitializeStock)
                <a class="button button-small" href="#initialize-stock">{{ __('operations.initialize_stock') }}</a>
            @endif
            @foreach($cooperativeIds as $cooperativeId)
                <a class="button button-secondary button-small"
                   href="{{ route('inventory.reports.pdf', ['cooperativeId' => $cooperativeId]) }}">
                    Rapport PDF · {{ collect($stocks)->firstWhere('cooperative_id', $cooperativeId)['cooperative_name'] ?? __('operations.cooperative') }}
                </a>
            @endforeach
        </div>
    </div>

    <section class="card">
        <div class="page-header">
            <div>
                <h2>{{ __('operations.stock_state') }}</h2>
                <p class="muted">{{ __('operations.stock_state_help') }}</p>
            </div>
        </div>

        @if($stocks === [])
            <p class="empty">{{ __('operations.no_stock') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            @unless(auth()->user()?->hasRole('cooperative_admin'))
                                <th>{{ __('operations.cooperative') }}</th>
                            @endunless
                            <th>{{ __('operations.main_photo') }}</th>
                            <th>{{ __('operations.product_variant') }}</th>
                            <th>{{ __('operations.unit') }}</th>
                            <th>{{ __('operations.availability') }}</th>
                            <th>{{ __('operations.available_quantity') }}</th>
                            @if($canReceiveStock || $canAdjustStock || $canManageThreshold)
                                <th>{{ __('operations.operation') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stocks as $stock)
                            <tr>
                                @unless(auth()->user()?->hasRole('cooperative_admin'))
                                    <td>{{ $stock['cooperative_name'] }}</td>
                                @endunless
                                <td class="inventory-product-image-cell">
                                    @if($stock['primary_image_url'])
                                        <img src="{{ $stock['primary_image_url'] }}" alt="Photo principale de {{ $stock['stockable_name'] }}" loading="lazy" class="inventory-product-image">
                                    @else
                                        <span class="inventory-product-image-placeholder" aria-label="{{ __('operations.no_photo') }}">—</span>
                                    @endif
                                </td>
                                <td><strong>{{ $stock['stockable_name'] }}</strong></td>
                                <td>{{ $stock['unit_code'] }}</td>
                                <td>
                                    <span class="badge {{ $stock['status_key'] === 'in_stock' ? '' : 'badge-inactive' }}">
                                        {{ $stock['status'] }}
                                    </span>
                                </td>
                                <td class="inventory-quantity">
                                    {{ mahline_quantity($stock['available_pieces'], 'u') }} pièces
                                </td>
                                @if($canReceiveStock || $canAdjustStock || $canManageThreshold)
                                    <td>
                                        @if($canReceiveStock)
                                        <details>
                                            <summary>{{ __('operations.stock_entry') }}</summary>
                                            <form method="POST"
                                                  action="{{ route('backoffice.inventory.stocks.receive', ['cooperativeId' => $stock['cooperative_id']]) }}"
                                                  data-inventory-stock-operation>
                                                @csrf
                                                <input type="hidden" name="stockable_type" value="{{ $stock['stockable_type'] }}">
                                                <input type="hidden" name="stockable_id" value="{{ $stock['stockable_id'] }}">
                                                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                                                <label>{{ __('operations.quantity_received') }}</label>
                                                <input name="quantity" type="number" min="1" step="1" inputmode="numeric" required placeholder="{{ __('operations.example_two') }}">
                                                <label>{{ __('operations.entry_type') }}</label>
                                                <select name="movement_type">
                                                    <option value="purchase_receipt">{{ __('operations.receipt') }}</option>
                                                    <option value="production_entry">{{ __('operations.production') }}</option>
                                                </select>
                                                <label>{{ __('operations.required_reason') }}</label>
                                                <input name="reason" type="text" maxlength="500" required>
                                                <button class="button button-small" type="submit">{{ __('operations.save_entry') }}</button>
                                            </form>
                                        </details>
                                        @endif
                                        @if($canManageThreshold)
                                        <details>
                                            <summary>{{ __('operations.low_stock_threshold') }}</summary>
                                            <form method="POST"
                                                  action="{{ route('backoffice.inventory.stocks.threshold.update', ['stockId' => $stock['id']]) }}"
                                                  data-inventory-stock-operation>
                                                @csrf
                                                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::ulid() }}">
                                                <label>{{ __('operations.low_stock_threshold_pieces') }}</label>
                                                <input name="threshold" type="number" min="0" step="1" inputmode="numeric" required placeholder="{{ __('operations.desired_threshold') }}">
                                                <label>{{ __('operations.required_reason') }}</label>
                                                <input name="reason" type="text" maxlength="500" required>
                                                <button class="button button-small" type="submit">{{ __('operations.save_threshold') }}</button>
                                            </form>
                                        </details>
                                        @endif
                                        @if($canAdjustStock)
                                        <details>
                                            <summary>{{ __('operations.manual_adjustment') }}</summary>
                                            <form method="POST"
                                                  action="{{ route('backoffice.inventory.stocks.adjust', ['cooperativeId' => $stock['cooperative_id']]) }}"
                                                  data-inventory-stock-operation>
                                                @csrf
                                                <input type="hidden" name="stockable_type" value="{{ $stock['stockable_type'] }}">
                                                <input type="hidden" name="stockable_id" value="{{ $stock['stockable_id'] }}">
                                                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                                                <label>{{ __('operations.signed_quantity') }}</label>
                                                <input name="signed_quantity" type="number" step="1" inputmode="numeric" required placeholder="{{ __('operations.example_signed_quantity') }}">
                                                <label>{{ __('operations.required_reason') }}</label>
                                                <input name="reason" type="text" maxlength="500" required>
                                                <button class="button button-small" type="submit">{{ __('operations.apply_adjustment') }}</button>
                                            </form>
                                        </details>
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

    @if($canInitializeStock)
        <section class="card" id="initialize-stock">
            <h2>{{ __('operations.initialize_stock') }}</h2>
            <p class="muted">{{ __('operations.initialize_stock_help') }}</p>
            <form method="POST"
                  action="{{ route('backoffice.inventory.stocks.initialize', ['cooperativeId' => '__COOP__']) }}"
                  data-inventory-initialize-stock
                  data-endpoint-template="{{ route('backoffice.inventory.stocks.initialize', ['cooperativeId' => '__COOP__']) }}">
                @csrf
                @if($defaultCooperativeId !== '')
                    <input type="hidden" name="cooperative_id" value="{{ $defaultCooperativeId }}">
                    <div class="field">
                        <label>{{ __('operations.product_variant') }}</label>
                        <select name="stockable_id" required>
                            <option value="">{{ __('operations.select_product') }}</option>
                            @foreach($inventoryOptions as $option)
                                <option value="{{ $option['id'] }}" data-stockable-type="{{ $option['type'] }}" data-unit-code="{{ $option['unit_code'] }}">{{ $option['label'] }} · {{ $option['unit_code'] }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="stockable_type" value="product" data-inventory-stockable-type>
                    </div>
                @else
                    <div class="field">
                        <label>{{ __('operations.cooperative') }}</label>
                        <select name="cooperative_id" required data-root-inventory-cooperative>
                            <option value="">{{ __('operations.select_cooperative') }}</option>
                            @foreach($rootCooperatives as $cooperative)
                                <option value="{{ $cooperative->getKey() }}">{{ $cooperative->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>{{ __('operations.product_variant') }}</label>
                        <select name="stockable_id" required disabled data-root-inventory-stockable>
                            <option value="">{{ __('operations.select_cooperative_first') }}</option>
                        </select>
                        <input type="hidden" name="stockable_type" value="product" data-inventory-stockable-type>
                    </div>
                @endif
                <div class="field">
                    <label>{{ __('operations.stock_unit') }}</label>
                    <input type="hidden" name="unit_code" value="u">
                    <p class="muted">{{ __('operations.stock_unit_help') }}</p>
                </div>
                <div class="field">
                    <label>{{ __('operations.initial_quantity') }}</label>
                    <input name="quantity" type="number" min="0" step="1" inputmode="numeric" required placeholder="{{ __('operations.example_initial_quantity') }}">
                </div>
                <div class="field">
                    <label>{{ __('operations.required_reason') }}</label>
                    <input name="reason" type="text" maxlength="500" required>
                </div>
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::ulid() }}">
                <button class="button" type="submit">{{ __('operations.initialize_stock') }}</button>
            </form>
        </section>
    @endif

    @if($canCreateCount)
        <section class="card">
            <h2>{{ __('operations.create_count_session') }}</h2>
            <p class="muted">{{ __('operations.count_session_help') }}</p>
            @foreach($stocksByCooperative as $cooperativeId => $cooperativeStocks)
                <form method="POST"
                      action="{{ route('backoffice.inventory.count-sessions.create', ['cooperativeId' => $cooperativeId]) }}"
                      data-inventory-create-count
                      data-workspace-url="{{ route('backoffice.inventory.count-sessions.workspace', ['sessionId' => '__SESSION__']) }}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <h3>{{ $cooperativeStocks->first()['cooperative_name'] ?? 'Coopérative' }}</h3>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>{{ __('operations.selection') }}</th><th>{{ __('operations.type') }}</th><th>{{ __('operations.product_variant') }}</th><th>{{ __('operations.unit') }}</th><th>{{ __('operations.status') }}</th></tr></thead>
                            <tbody>
                                @foreach($cooperativeStocks as $stock)
                                    <tr>
                                        <td><input type="checkbox" name="stock_ids[]" value="{{ $stock['id'] }}"></td>
                                        <td>{{ $stock['stockable_type'] === 'variant' ? __('operations.variant') : __('operations.product') }}</td>
                                        <td>{{ $stock['stockable_name'] }}</td>
                                        <td>{{ $stock['unit_code'] }}</td>
                                        <td>{{ $stock['status'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="actions">
                        <button class="button button-secondary" type="submit" data-inventory-mode="partial">{{ __('operations.create_partial_inventory') }}</button>
                        <button class="button" type="submit" data-inventory-mode="full">{{ __('operations.create_full_inventory') }}</button>
                    </div>
                </form>
            @endforeach
        </section>
    @endif

    @if($canManageQuarantine)
        <section class="card">
            <h2>{{ __('operations.quarantine_returns') }}</h2>
            @foreach($cooperativeIds as $cooperativeId)
                <details>
                    <summary>{{ __('operations.receive_return') }} · {{ collect($stocks)->firstWhere('cooperative_id', $cooperativeId)['cooperative_name'] ?? 'Coopérative' }}</summary>
                    <form method="POST"
                          action="{{ route('backoffice.inventory.quarantines.receive', ['cooperativeId' => $cooperativeId]) }}"
                          data-inventory-quarantine-operation>
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::ulid() }}">
                        <label>{{ __('operations.type') }}</label>
                        <select name="stockable_type" data-inventory-stockable-type><option value="product">{{ __('operations.product') }}</option><option value="variant">{{ __('operations.variant') }}</option></select>
                        @if($defaultCooperativeId !== '')
                            <label>{{ __('operations.product_variant') }}</label>
                            <select name="stockable_id" required>
                                <option value="">{{ __('operations.select_product') }}</option>
                                @foreach($inventoryOptions as $option)
                                    <option value="{{ $option['id'] }}" data-stockable-type="{{ $option['type'] }}" data-unit-code="{{ $option['unit_code'] }}">{{ $option['label'] }} · {{ $option['unit_code'] }}</option>
                                @endforeach
                            </select>
                        @else
                            <label>{{ __('operations.product_variant') }}</label>
                            <select name="stockable_id" required>
                                <option value="">{{ __('operations.select_product_variant') }}</option>
                                @foreach(($inventoryOptionsByCooperative[$cooperativeId] ?? []) as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['label'] }} · {{ $option['unit_code'] }}</option>
                                @endforeach
                            </select>
                        @endif
                        <label>{{ __('operations.quantity_received') }}</label>
                        <input name="quantity" type="number" min="1" step="1" inputmode="numeric" required>
                        <label>{{ __('operations.source_type') }}</label>
                        <input name="source_type" type="text" maxlength="60" value="customer_return" required>
                        <label>{{ __('operations.source_ulid') }}</label>
                        <input name="source_id" type="text" minlength="26" maxlength="26" required>
                        <label>{{ __('operations.quarantine_reason') }}</label>
                        <input name="reason" type="text" maxlength="500" required>
                        <button class="button button-small" type="submit">{{ __('operations.receive_quarantine') }}</button>
                    </form>
                </details>
            @endforeach

            @if($quarantines === [])
                <p class="empty">{{ __('operations.no_quarantine_batches') }}</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>{{ __('operations.product_variant') }}</th><th>{{ __('operations.received') }}</th><th>{{ __('operations.remaining') }}</th><th>{{ __('operations.authorized') }}</th><th>{{ __('operations.status') }}</th><th>{{ __('operations.inspection') }}</th><th>{{ __('operations.reason') }}</th><th>{{ __('operations.actions') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach($quarantines as $quarantine)
                                <tr>
                                    <td>
                                        {{ $quarantine['stockable_type'] === 'variant' ? __('operations.variant') : __('operations.product') }}
                                        <div>{{ $quarantine['stockable_name'] }}</div>
                                    </td>
                                    <td>{{ mahline_quantity($quarantine['quantity_received'], $quarantine['unit_code']) }} {{ $quarantine['unit_code'] }}</td>
                                    <td>{{ mahline_quantity($quarantine['quantity_remaining'], $quarantine['unit_code']) }} {{ $quarantine['unit_code'] }}</td>
                                    <td>{{ mahline_quantity($quarantine['quantity_authorized'], $quarantine['unit_code']) }} {{ $quarantine['unit_code'] }}</td>
                                    <td>{{ str($quarantine['status'])->replace('_', ' ')->title() }}</td>
                                    <td>{{ str($quarantine['inspection_result'])->replace('_', ' ')->title() }}</td>
                                    <td>{{ $quarantine['reason'] }}</td>
                                    <td>
                                        @if($quarantine['inspection_result'] === 'pending' && $quarantine['status'] === 'pending_inspection')
                                            <details>
                                                <summary>{{ __('operations.inspect') }}</summary>
                                                <form method="POST"
                                                      action="{{ route('backoffice.inventory.quarantines.inspect', ['quarantineId' => $quarantine['id']]) }}"
                                                      data-inventory-quarantine-operation>
                                                    @csrf
                                                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::ulid() }}">
                                                    <label>{{ __('operations.result') }}</label>
                                                    <select name="result">
                                                        <option value="compliant">{{ __('operations.compliant_reintegrate') }}</option>
                                                        <option value="non_compliant">{{ __('operations.non_compliant_quarantine') }}</option>
                                                    </select>
                                                    <label>{{ __('operations.required_reason') }}</label>
                                                    <input name="reason" type="text" maxlength="500" required>
                                                    <button class="button button-small" type="submit">{{ __('operations.save_inspection') }}</button>
                                                </form>
                                            </details>
                                        @endif
                                        @if($quarantine['inspection_result'] === 'non_compliant' && in_array($quarantine['status'], ['non_compliant', 'partially_authorized', 'authorized_for_sale'], true))
                                            <details>
                                                <summary>{{ __('operations.authorize_conditional_sale') }}</summary>
                                                <form method="POST"
                                                      action="{{ route('backoffice.inventory.quarantines.authorize-sale', ['quarantineId' => $quarantine['id']]) }}"
                                                      data-inventory-quarantine-operation>
                                                    @csrf
                                                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::ulid() }}">
                                                    <label>{{ __('operations.quantity_to_authorize') }}</label>
                                                    <input name="quantity" type="number" min="1" step="1" inputmode="numeric" required>
                                                    <label>{{ __('operations.reason_responsibility') }}</label>
                                                    <input name="reason" type="text" maxlength="500" required>
                                                    <button class="button button-small" type="submit">{{ __('operations.authorize_sale') }}</button>
                                                </form>
                                            </details>
                                        @endif
                                        @foreach($quarantine['authorizations'] as $authorization)
                                            @if($authorization['status'] === 'active')
                                                <details>
                                                    <summary>{{ __('operations.revoke_authorization') }} {{ substr($authorization['id'], 0, 8) }}</summary>
                                                    <form method="POST"
                                                          action="{{ route('backoffice.inventory.quarantine-authorizations.revoke', ['authorizationId' => $authorization['id']]) }}"
                                                          data-inventory-quarantine-operation>
                                                        @csrf
                                                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::ulid() }}">
                                                        <label>{{ __('operations.required_reason') }}</label>
                                                        <input name="reason" type="text" maxlength="500" required>
                                                        <button class="button button-danger button-small" type="submit">{{ __('operations.revoke') }}</button>
                                                    </form>
                                                </details>
                                            @endif
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <section class="card">
        <h2>{{ __('operations.security_reports') }}</h2>
        @if($canCreateSecurityReport)
            <details>
                <summary>{{ __('operations.report_stock_incident') }}</summary>
                <form method="POST"
                      enctype="multipart/form-data"
                      action="{{ route('inventory.security-reports.store', ['cooperativeId' => '__COOP__']) }}"
                      data-inventory-security-report
                      data-endpoint-template="{{ route('inventory.security-reports.store', ['cooperativeId' => '__COOP__']) }}">
                    @csrf
                    @if($defaultCooperativeId !== '')
                        <input type="hidden" name="cooperative_id" value="{{ $defaultCooperativeId }}">
                    @else
                        <label for="security-report-cooperative">{{ __('operations.cooperative') }}</label>
                        <select id="security-report-cooperative" name="cooperative_id" required>
                            <option value="">{{ __('operations.select_cooperative') }}</option>
                            @foreach($rootCooperatives as $cooperative)
                                <option value="{{ $cooperative->getKey() }}">{{ $cooperative->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <label>{{ __('operations.related_cooperative_order_optional') }}</label>
                    <input name="cooperative_order_id" type="text" minlength="26" maxlength="26">
                    <label>{{ __('operations.category') }}</label>
                    <input name="category" type="text" maxlength="60" required placeholder="{{ __('operations.example_category') }}">
                    <label>{{ __('operations.detailed_description') }}</label>
                    <textarea name="description" maxlength="10000" required></textarea>
                    <label>{{ __('operations.urgency') }}</label>
                    <select name="urgency">
                        <option value="normal">{{ __('operations.normal') }}</option>
                        <option value="urgent">{{ __('operations.urgent') }}</option>
                    </select>
                    <label>{{ __('operations.private_attachments') }}</label>
                    <input name="attachments[]" type="file" accept=".pdf,.jpg,.jpeg,.png" multiple>
                    <button class="button" type="submit">{{ __('operations.send_report') }}</button>
                </form>
            </details>
        @endif

        @if($securityReports->isEmpty())
            <p class="empty">{{ __('operations.no_reports') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('operations.cooperative') }}</th><th>{{ __('operations.category') }}</th><th>{{ __('operations.urgency') }}</th><th>{{ __('operations.status') }}</th><th>{{ __('operations.created_at') }}</th><th>{{ __('operations.description') }}</th><th>{{ __('operations.action') }}</th></tr></thead>
                    <tbody>
                        @foreach($securityReports as $report)
                            <tr>
                                <td>{{ $report->cooperative_name ?? __('operations.cooperative') }}</td>
                                <td>{{ $report->category }}</td>
                                <td>{{ match($report->urgency) {'normal' => __('operations.normal'), 'urgent' => __('operations.urgent'), default => $report->urgency} }}</td>
                                <td>{{ match($report->status) {'draft' => __('operations.security_report_draft'), 'open' => __('operations.security_report_open'), 'under_review' => __('operations.security_report_under_review'), 'reopened' => __('operations.security_report_reopened'), 'closed' => __('operations.security_report_closed'), default => $report->status} }}</td>
                                <td>{{ $report->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($report->description, 120) }}</td>
                                <td>
                                    <a class="button button-secondary button-small"
                                       href="{{ route('inventory.security-reports.show', ['reportId' => $report->getKey()]) }}">
                                        Détails JSON
                                    </a>
                                    @if($canManageSecurityReports && $report->status !== 'closed')
                                        <form method="POST"
                                              action="{{ route('inventory.security-reports.close', ['reportId' => $report->getKey()]) }}"
                                              data-inventory-security-report-action
                                              data-http-method="PATCH">
                                            @csrf
                                            <input name="reason" type="text" maxlength="500" required placeholder="{{ __('operations.closure_reason') }}">
                                            <button class="button button-small" type="submit">{{ __('operations.close') }}</button>
                                        </form>
                                    @elseif($canManageSecurityReports && $report->status === 'closed')
                                        <form method="POST"
                                              action="{{ route('inventory.security-reports.reopen', ['reportId' => $report->getKey()]) }}"
                                              data-inventory-security-report-action
                                              data-http-method="PATCH">
                                            @csrf
                                            <input name="reason" type="text" maxlength="500" required placeholder="{{ __('operations.reopen_reason') }}">
                                            <button class="button button-small" type="submit">{{ __('operations.reopen') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('operations.physical_inventories') }}</h2>
        @if($countSessions === [])
            <p class="empty">{{ __('operations.no_count_sessions') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('operations.inventory_type') }}</th>
                            <th>{{ __('operations.products') }} / {{ __('operations.variant') }}</th>
                            <th>{{ __('operations.session') }}</th>
                            <th>{{ __('operations.status') }}</th>
                            <th>{{ __('operations.items_counted') }}</th>
                            <th>{{ __('operations.total_items') }}</th>
                            <th>{{ __('operations.started_at') }}</th>
                            <th>{{ __('operations.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($countSessions as $session)
                            <tr>
                                <td>{{ ($session['inventory_type'] ?? 'partial') === 'full' ? __('operations.inventory_full') : __('operations.inventory_partial') }}</td>
                                <td>
                                    @forelse($session['product_names'] ?? [] as $productName)
                                        <div>{{ $productName }}</div>
                                    @empty
                                        <span class="muted">—</span>
                                    @endforelse
                                </td>
                                <td>{{ __('operations.session') }} #{{ substr($session['id'], -6) }}</td>
                                <td><span class="badge">{{ str($session['status'])->replace('_', ' ')->title() }}</span></td>
                                <td>{{ $session['counted_items_count'] }}</td>
                                <td>{{ $session['items_count'] }}</td>
                                <td>{{ $session['started_at'] ? \Illuminate\Support\Carbon::parse($session['started_at'])->format('d/m/Y H:i') : '—' }}</td>
                                <td>
                                    <a class="button button-secondary button-small"
                                       href="{{ route('backoffice.inventory.count-sessions.workspace', ['sessionId' => $session['id']]) }}">
                                        {{ __('operations.count_open_session') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@if($canCreateCount || $canReceiveStock || $canAdjustStock || $canManageThreshold || $canInitializeStock || $canCreateSecurityReport)
    @push('scripts')
    <script>
    async function readInventoryJsonResponse(response) {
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

    document.querySelectorAll('[data-root-inventory-cooperative]').forEach((cooperativeSelect) => {
        const form = cooperativeSelect.closest('form');
        const stockableSelect = form.querySelector('[data-root-inventory-stockable]');
        const stockableType = form.querySelector('[data-inventory-stockable-type]');
        const unitSelect = form.querySelector('[data-inventory-unit-select]');
        const optionsByCooperative = @json($inventoryOptionsByCooperative);

        cooperativeSelect.addEventListener('change', () => {
            const options = optionsByCooperative[cooperativeSelect.value] || [];
            stockableSelect.replaceChildren(new Option(
                options.length ? 'Sélectionner un produit ou une variante' : 'Aucun produit actif disponible',
                '',
            ));
            options.forEach((option) => {
                const label = option.type === 'variant'
                    ? option.label + ' · ' + option.unit_code
                    : option.label + ' · ' + option.unit_code;
                stockableSelect.add(new Option(label, option.id));
                stockableSelect.options[stockableSelect.options.length - 1].dataset.stockableType = option.type;
                stockableSelect.options[stockableSelect.options.length - 1].dataset.unitCode = option.unit_code;
            });
            stockableSelect.disabled = options.length === 0;
            stockableType.value = 'product';
            if (unitSelect) unitSelect.value = 'kg';
        });

        stockableSelect.addEventListener('change', () => {
            const selected = stockableSelect.selectedOptions[0];
            stockableType.value = selected?.dataset.stockableType || 'product';
            if (unitSelect && selected?.dataset.unitCode) unitSelect.value = selected.dataset.unitCode;
        });
    });

    document.querySelectorAll('[data-inventory-initialize-stock], [data-inventory-quarantine-operation]').forEach((form) => {
        const stockableSelect = form.querySelector('select[name="stockable_id"]');
        const stockableType = form.querySelector('[data-inventory-stockable-type]');
        if (stockableSelect && stockableType) {
            stockableSelect.addEventListener('change', () => {
                const selected = stockableSelect.selectedOptions[0];
                stockableType.value = selected?.dataset.stockableType || 'product';
                const unitSelect = form.querySelector('[data-inventory-unit-select]');
                if (unitSelect && selected?.dataset.unitCode) unitSelect.value = selected.dataset.unitCode;
            });
        }
    });

    document.querySelectorAll('[data-inventory-initialize-stock]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;

            try {
                const payload = Object.fromEntries(new FormData(form).entries());
                delete payload._token;
                const cooperativeId = payload.cooperative_id;
                delete payload.cooperative_id;
                const url = form.dataset.endpointTemplate.replace('__COOP__', encodeURIComponent(cooperativeId));
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Idempotency-Key': payload.idempotency_key,
                    },
                    body: JSON.stringify(payload),
                });
                const result = await readInventoryJsonResponse(response);
                if (result === null) return;

                if (!response.ok) {
                    const message = result.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : (result.message || @json(__('operations.js_stock_init_failed')));
                    throw new Error(message);
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message || @json(__('operations.js_generic_error')));
                button.disabled = false;
            }
        });
    });
    </script>
    <script>
    document.querySelectorAll('[data-inventory-security-report-action]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            try {
                const payload = Object.fromEntries(new FormData(form).entries());
                delete payload._token;
                const response = await fetch(form.action, {
                    method: form.dataset.httpMethod || 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(payload),
                });

                if (!response.ok) {
                    const result = await readInventoryJsonResponse(response);
                if (result === null) return;
                    const message = result.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : (result.message || @json(__('operations.js_security_decision_failed')));
                    throw new Error(message);
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message || @json(__('operations.js_generic_error')));
                if (button) button.disabled = false;
            }
        });
    });
    </script>
    <script>
    document.querySelectorAll('[data-inventory-security-report]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            try {
                const formData = new FormData(form);
                const cooperativeId = formData.get('cooperative_id');
                formData.delete('cooperative_id');
                formData.delete('_token');
                const response = await fetch(
                    form.dataset.endpointTemplate.replace('__COOP__', encodeURIComponent(cooperativeId)),
                    {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: formData,
                    },
                );
                const result = await readInventoryJsonResponse(response);
                if (result === null) return;

                if (!response.ok) {
                    const message = result.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : (result.message || @json(__('operations.js_report_failed')));
                    throw new Error(message);
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message || @json(__('operations.js_generic_error')));
                if (button) button.disabled = false;
            }
        });
    });
    </script>
    <script>
    document.querySelectorAll('[data-inventory-quarantine-operation]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            try {
                const payload = Object.fromEntries(new FormData(form).entries());
                delete payload._token;
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Idempotency-Key': payload.idempotency_key,
                    },
                    body: JSON.stringify(payload),
                });
                const result = await readInventoryJsonResponse(response);
                if (result === null) return;

                if (!response.ok) {
                    const message = result.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : (result.message || @json(__('operations.js_quarantine_failed')));
                    throw new Error(message);
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message || @json(__('operations.js_generic_error')));
                if (button) button.disabled = false;
            }
        });
    });
    </script>
    <script>
    document.querySelectorAll('[data-inventory-stock-operation]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            try {
                const payload = Object.fromEntries(new FormData(form).entries());
                delete payload._token;
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Idempotency-Key': payload.idempotency_key,
                    },
                    body: JSON.stringify(payload),
                });
                const result = await readInventoryJsonResponse(response);
                if (result === null) return;

                if (!response.ok) {
                    const message = result.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : (result.message || @json(__('operations.js_stock_operation_failed')));
                    throw new Error(message);
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message || @json(__('operations.js_generic_error')));
                if (button) button.disabled = false;
            }
        });
    });
    </script>
    <script>
    document.querySelectorAll('[data-inventory-create-count]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = event.submitter || form.querySelector('button[type="submit"]');
            button.disabled = true;

            try {
                const formData = new FormData(form);
                const inventoryType = event.submitter?.dataset.inventoryMode || 'partial';
                const payload = {
                    idempotency_key: formData.get('idempotency_key'),
                    inventory_type: inventoryType,
                    stock_ids: inventoryType === 'full' ? [] : formData.getAll('stock_ids[]'),
                };
                if (inventoryType === 'partial' && payload.stock_ids.length === 0) {
                    throw new Error(@json(__('operations.js_select_count_items')));
                }

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(payload),
                });
                const result = await readInventoryJsonResponse(response);
                if (result === null) return;

                if (!response.ok) {
                    const message = result.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : (result.message || @json(__('operations.js_count_session_failed')));
                    throw new Error(message);
                }

                window.location.href = form.dataset.workspaceUrl.replace('__SESSION__', result.session_id);
            } catch (error) {
                window.alert(error.message || @json(__('operations.js_generic_error')));
                button.disabled = false;
            }
        });
    });
    </script>
    

@endpush
@endif
