@extends('layouts.storefront')

@section('title', __('storefront.checkout_title'))

@section('content')
<section style="max-width:900px;margin:0 auto">
    <div style="margin-bottom:24px">
        <span class="shop-eyebrow">{{ __('storefront.checkout_eyebrow') }}</span>
        <h1 class="shop-title">{{ __('storefront.checkout_title') }}</h1>
        <p class="shop-muted">{{ $directCartId ? __('storefront.direct_checkout') : __('storefront.checkout_intro') }}</p>
    </div>
    <div id="checkout-feedback" role="status" aria-live="polite"></div>
    <div id="checkout-loading" class="shop-card" style="padding:24px;text-align:center">{{ __('storefront.checking') }}</div>
    <div id="checkout-content" style="display:none;gap:18px">
        <section class="shop-card" style="padding:22px">
            <h2 style="font-size:19px;margin:0 0 15px">{{ __('storefront.products_summary') }}</h2>
            <div id="checkout-groups" style="display:grid;gap:16px"></div>
        </section>
        <section class="shop-card" style="padding:22px">
            <h2 style="font-size:19px;margin:0 0 15px">{{ __('storefront.delivery_address') }}</h2>
            <div id="checkout-addresses"></div>
            <details style="margin-top:14px">
                <summary style="cursor:pointer;font-weight:700;font-size:13px">{{ __('storefront.add_new_address') }}</summary>
                <form id="checkout-address-form" style="display:grid;gap:10px;margin-top:13px">
                    <div><label class="shop-label" for="address-number">{{ __('storefront.optional_number') }}</label><input class="shop-input" id="address-number" name="number" maxlength="50"></div>
                    <div><label class="shop-label" for="address-street">{{ __('storefront.street_address') }}</label><input class="shop-input" id="address-street" name="street" maxlength="255" required></div>
                    <div><label class="shop-label" for="address-floor">{{ __('storefront.floor') }}</label><input class="shop-input" id="address-floor" name="floor" maxlength="50"></div>
                    <div><label class="shop-label" for="address-city">{{ __('storefront.city') }}</label><input class="shop-input" id="address-city" name="city" maxlength="120" required></div>
                    <div><label class="shop-label" for="address-postal">{{ __('storefront.postal') }}</label><input class="shop-input" id="address-postal" name="postal_code" maxlength="20"></div>
                    <button type="submit" class="shop-button shop-button-secondary">{{ __('storefront.save_address') }}</button>
                    <p id="checkout-address-feedback" class="shop-muted" role="status" style="font-size:12px;margin:0"></p>
                </form>
            </details>
        </section>
        <aside class="shop-card" style="padding:22px">
            <h2 style="font-size:19px;margin:0 0 15px">{{ __('storefront.order_total') }}</h2>
            <div class="shop-summary-row"><span>{{ __('storefront.articles') }}</span><strong id="checkout-subtotal">—</strong></div>
            <div class="shop-summary-row"><span>{{ __('storefront.delivery') }}</span><strong id="checkout-delivery">—</strong></div>
            <div class="shop-summary-row" style="border-top:1px solid var(--shop-line);padding-top:13px;margin-top:10px;font-size:17px"><span>{{ __('storefront.payable_total') }}</span><strong id="checkout-total">—</strong></div>
            <div class="shop-summary-row" style="font-size:12px;margin-top:14px"><span class="shop-muted">{{ __('storefront.payment') }}</span><strong>{{ __('storefront.cod') }}</strong></div>
            <button id="checkout-confirm" type="button" class="shop-button" style="width:100%;margin-top:18px" disabled>{{ __('storefront.confirm_order') }}</button>
            <p class="shop-muted" style="font-size:11px;margin:10px 0 0">{{ __('storefront.server_recheck') }}</p>
        </aside>
    </div>
    <div id="checkout-success" class="shop-card" style="display:none;padding:28px;text-align:center">
        <h2>{{ __('storefront.order_confirmed') }}</h2>
        <p id="checkout-success-reference" class="shop-muted"></p>
        <a href="{{ route('customer.orders.index') }}" class="shop-button">{{ __('storefront.view_orders') }}</a>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const directCartId = @json($directCartId);
    const idempotencyKey = @json($idempotencyKey);
    const loading = document.getElementById('checkout-loading');
    const content = document.getElementById('checkout-content');
    const feedback = document.getElementById('checkout-feedback');
    const groupsElement = document.getElementById('checkout-groups');
    const addressesElement = document.getElementById('checkout-addresses');
    const confirmButton = document.getElementById('checkout-confirm');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const money = value => window.mahlineFormatMoney(value);
    const quantity = (value, unit) => {
        const decimals = 0;
        const locale = document.documentElement.lang === 'ar' ? 'ar-MA' : (document.documentElement.lang === 'en' ? 'en-MA' : 'fr-MA');
        const number = Number(value || 0);
        return Number.isInteger(number) ? new Intl.NumberFormat(locale, {minimumFractionDigits: decimals, maximumFractionDigits: decimals}).format(number) : String(value);
    };
    const formatReferenceValue = (value, unit) => {
        const decimals = 0;
        const locale = document.documentElement.lang === 'ar' ? 'ar-MA' : (document.documentElement.lang === 'en' ? 'en-MA' : 'fr-MA');
        const number = Number(value || 0);
        return Number.isInteger(number) ? new Intl.NumberFormat(locale, {minimumFractionDigits: decimals, maximumFractionDigits: decimals}).format(number) : String(value);
    };
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const previewUrl = @json(route('sales.cart.checkout.preview')) + (directCartId ? '?direct_cart_id=' + encodeURIComponent(directCartId) : '');
    let preview = null;

    async function loadPreview(preferredAddressId = null) {
        try {
            const response = await fetch(previewUrl, {headers:{'Accept':'application/json'}});
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || Object.values(payload.errors || {}).flat().join(' ') || @json(__('storefront.prepare_error')));
            preview = payload.data;
            loading.style.display = 'none';
            content.style.display = 'grid';

            if (preview.checkout_allowed !== true) {
                feedback.className = 'shop-alert shop-error';
                feedback.textContent = preview.excluded_groups?.length
                    ? @json(__('storefront.insufficient_all'))
                    : @json(__('storefront.some_unavailable'));
                confirmButton.disabled = true;
            } else if (preview.excluded_groups?.length) {
                feedback.className = 'shop-alert';
                feedback.textContent = @json(__('storefront.insufficient_some'));
            }

            groupsElement.innerHTML = (preview.groups || []).map(group => {
                const lines = (group.items || []).map(item => {
                    const snapshot = item.product || {};
                    const name = snapshot.name || snapshot.product_name || '{{ __('storefront.product') }}';
                    const variant = snapshot.variant_label || snapshot.variant || '';
                    return '<div style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-top:1px solid var(--shop-line)"><div><strong>'+escapeHtml(name)+'</strong>'+(variant ? '<div class="shop-muted" style="font-size:11px">'+escapeHtml(variant)+'</div>' : '')+(snapshot.reference_value ? '<div class="shop-muted" style="font-size:11px">'+escapeHtml(formatReferenceValue(snapshot.reference_value, snapshot.unit_code || item.unit_code)+' '+(snapshot.unit_code || item.unit_code || ''))+'</div>' : '')+'<div class="shop-muted" style="font-size:11px">{{ __('storefront.quantity_label') }} '+escapeHtml(quantity(item.quantity, item.unit_code))+'</div></div><strong>'+money(item.line_total)+'</strong></div>';
                }).join('');
                return '<article><h3 style="font-size:14px;margin:0 0 8px">'+escapeHtml(group.cooperative_name || @json(__('storefront.cooperative')))+'</h3>'+lines+'<div style="display:flex;justify-content:space-between;gap:12px;padding-top:8px"><span class="shop-muted">{{ __('storefront.subtotal') }}</span><strong>'+money(group.subtotal)+'</strong></div><div style="display:flex;justify-content:space-between;gap:12px;padding-top:5px"><span class="shop-muted">{{ __('storefront.coop_delivery') }}</span><strong>'+money(group.delivery)+'</strong></div></article>';
            }).join('');

            if ((!preview.groups || preview.groups.length === 0) && preview.items?.length) {
                groupsElement.innerHTML = preview.items.map(item => {
                    const snapshot = item.product || {};
                    const name = snapshot.name || snapshot.product_name || '{{ __('storefront.product') }}';
                    return '<article class="shop-alert shop-error" style="margin:0"><strong>'+escapeHtml(name)+'</strong><div style="font-size:12px;margin-top:4px">{{ __('storefront.item_not_orderable') }}</div></article>';
                }).join('');
            }

            if (preview.excluded_groups?.length) {
                const excludedHtml = preview.excluded_groups.map(group => {
                    const lines = (group.items || []).map(item => {
                        const snapshot = item.product || {};
                        const name = snapshot.name || snapshot.product_name || '{{ __('storefront.product') }}';
                        const variant = snapshot.variant_label || snapshot.variant || '';
                        return '<div style="padding:7px 0;border-top:1px solid var(--shop-line)"><strong>'+escapeHtml(name)+'</strong>'+(variant ? '<div class="shop-muted" style="font-size:11px">'+escapeHtml(variant)+'</div>' : '')+(snapshot.reference_value ? '<div class="shop-muted" style="font-size:11px">'+escapeHtml(formatReferenceValue(snapshot.reference_value, item.unit_code || snapshot.unit_code)+' '+(snapshot.unit_label || item.unit_code || ''))+'</div>' : '')+'<div class="shop-muted" style="font-size:11px">{{ __('storefront.quantity_kept') }} '+escapeHtml(quantity(item.quantity, item.unit_code))+'</div></div>';
                    }).join('');
                    return '<article class="shop-alert" style="margin:0"><h3 style="font-size:14px;margin:0 0 8px">'+escapeHtml(group.cooperative_name || @json(__('storefront.cooperative')))+' — {{ __('storefront.stock_insufficient') }}</h3>'+lines+'</article>';
                }).join('');
                groupsElement.innerHTML += excludedHtml;
            }

            document.getElementById('checkout-subtotal').textContent = money(preview.subtotal);
            document.getElementById('checkout-delivery').textContent = money(preview.delivery_total);
            document.getElementById('checkout-total').textContent = money(preview.grand_total);

            if (!preview.addresses || preview.addresses.length === 0) {
                addressesElement.innerHTML = '<p class="shop-alert shop-error">{{ __('storefront.no_address') }}</p>';
            } else {
                addressesElement.innerHTML = '<label class="shop-label" for="delivery-address">{{ __('storefront.choose_address') }}</label><select class="shop-input" id="delivery-address" required>'+preview.addresses.map(address => '<option value="'+escapeHtml(address.id)+'" '+((preferredAddressId !== null ? String(address.id) === String(preferredAddressId) : address.is_primary) ? 'selected' : '')+'>'+escapeHtml(address.label)+(address.is_primary ? ' — ' + @json(__('storefront.primary')) : '')+'</option>').join('')+'</select>';
            }
            confirmButton.disabled = preview.checkout_allowed !== true || !preview.addresses?.length;
        } catch (error) {
            loading.style.display = 'none';
            feedback.className = 'shop-alert shop-error';
            feedback.textContent = error.message;
        }
    }

    document.getElementById('checkout-address-form')?.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        const addressFeedback = document.getElementById('checkout-address-feedback');
        const submit = form.querySelector('button[type="submit"]');
        submit.disabled = true;
        addressFeedback.textContent = @json(__('storefront.saving'));
        try {
            const response = await fetch(@json(url('/customer/profile/addresses')), {
                method:'POST',
                headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf},
                body:new FormData(form)
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || Object.values(payload.errors || {}).flat().join(' ') || @json(__('storefront.save_address_error')));
            const createdAddressId = payload.data?.id;
            if (!createdAddressId) throw new Error(@json(__('storefront.save_address_error')));
            form.reset();
            addressFeedback.textContent = @json(__('storefront.address_saved'));
            await loadPreview(createdAddressId);
        } catch (error) {
            addressFeedback.textContent = error.message;
        } finally {
            submit.disabled = false;
        }
    });

    confirmButton.addEventListener('click', async () => {
        const address = document.getElementById('delivery-address');
        if (!address?.value) {
            feedback.className = 'shop-alert shop-error';
            feedback.textContent = @json(__('storefront.select_address'));
            return;
        }
        confirmButton.disabled = true;
        confirmButton.textContent = @json(__('storefront.confirming'));
        feedback.className = '';
        feedback.textContent = '';
        try {
            const response = await fetch(@json(route('sales.cart.checkout.confirm')), {
                method:'POST',
                headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify({
                    delivery_address_id:address.value,
                    idempotency_key:idempotencyKey,
                    ...(directCartId ? {direct_cart_id:directCartId} : {})
                })
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || Object.values(payload.errors || {}).flat().join(' ') || @json(__('storefront.confirm_error')));
            content.style.display = 'none';
            document.getElementById('checkout-success').style.display = 'block';
            const excludedCooperatives = payload.data.excluded_cooperative_ids || [];
            document.getElementById('checkout-success-reference').textContent =
                @json(__('storefront.reference')) + ' '+(payload.data.order_reference || payload.data.order_id)
                +(excludedCooperatives.length ? ' — ' + @json(__('storefront.some_items_left')) : '');
        } catch (error) {
            feedback.className = 'shop-alert shop-error';
            feedback.textContent = error.message;
            confirmButton.disabled = false;
            confirmButton.textContent = '{{ __('storefront.confirm_order') }}';
        }
    });

    loadPreview();
});
</script>
<style>
.shop-summary-row{display:flex;justify-content:space-between;gap:12px;margin:9px 0;font-size:14px}
#checkout-content{grid-template-columns:minmax(0,1fr) 300px}
#checkout-content aside{grid-column:2;grid-row:1 / span 2}
@media(max-width:760px){#checkout-content{grid-template-columns:1fr}#checkout-content aside{grid-column:auto;grid-row:auto}}
</style>
@endpush
