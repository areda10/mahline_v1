@extends('layouts.storefront')

@section('title', __('storefront.my_cart'))

@section('content')
<div style="margin-bottom:25px">
    <span class="shop-eyebrow">{{ __('storefront.cart_selection') }}</span>
    <h1 class="shop-title">{{ __('storefront.my_cart') }}</h1>
    <p class="shop-muted">{{ __('storefront.cart_intro') }}</p>
</div>

<div id="cart-feedback" role="status" aria-live="polite"></div>
<div id="cart-loading" class="shop-card" style="padding:30px;text-align:center">{{ __('storefront.loading_cart') }}</div>
<div id="cart-empty" class="shop-card" style="display:none;padding:42px 20px;text-align:center">
    <h2 style="margin-top:0">{{ __('storefront.empty_cart') }}</h2>
    <p class="shop-muted">{{ __('storefront.browse_add') }}</p>
    <a class="shop-button" href="{{ route('storefront.products.index') }}">{{ __('storefront.discover_shop') }}</a>
</div>
<div id="cart-content" style="display:none;grid-template-columns:minmax(0,1fr) 320px;gap:22px;align-items:start">
    <section id="cart-items" style="display:grid;gap:12px"></section>
    <aside class="shop-card" style="padding:20px">
        <h2 style="font-size:18px;margin:0 0 15px">{{ __('storefront.summary') }}</h2>
        <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:10px;font-size:13px">
            <span class="shop-muted">{{ __('storefront.articles') }}</span><strong id="cart-count">0</strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:14px;font-size:13px">
            <span class="shop-muted">{{ __('storefront.indicative_subtotal') }}</span><strong id="cart-subtotal">0,00 DH</strong>
        </div>
        <p class="shop-muted" style="font-size:11px;border-top:1px solid var(--shop-line);padding-top:13px">{{ __('storefront.delivery_quote') }}</p>
        @auth
            @if (auth()->user()->hasRole('customer'))
                <a class="shop-button" href="{{ route('sales.cart.checkout.page') }}" style="width:100%;margin-top:9px">{{ __('storefront.cart_checkout') }}</a>
            @else
                <a class="shop-button shop-button-secondary" href="{{ route('customer.login') }}" style="width:100%;margin-top:9px">{{ __('storefront.customer_login') }}</a>
            @endif
        @else
            <a id="cart-checkout" class="shop-button" href="{{ route('customer.login') }}" style="width:100%;margin-top:9px">{{ __('storefront.login_to_checkout') }}</a>
        @endauth
        <a class="shop-button shop-button-secondary" href="{{ route('storefront.products.index') }}" style="width:100%;margin-top:9px">{{ __('storefront.continue_shopping') }}</a>
        <button id="cart-clear" type="button" class="shop-button shop-button-secondary" style="width:100%;margin-top:9px;border-color:#e5c9c9;color:#9a3535">{{ __('storefront.clear_cart') }}</button>
    </aside>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const loading = document.getElementById('cart-loading');
    const empty = document.getElementById('cart-empty');
    const content = document.getElementById('cart-content');
    const itemsElement = document.getElementById('cart-items');
    const feedback = document.getElementById('cart-feedback');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let cart = null;

    const money = value => window.mahlineFormatMoney(value);
    const formatReferenceValue = (value, unit) => {
        const decimals = 0;
        const locale = document.documentElement.lang === 'ar' ? 'ar-MA' : (document.documentElement.lang === 'en' ? 'en-MA' : 'fr-MA');
        const number = Number(value || 0);
        return Number.isInteger(number) ? new Intl.NumberFormat(locale, {minimumFractionDigits: decimals, maximumFractionDigits: decimals}).format(number) : String(value);
    };
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const headers = {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf};

    async function request(url, method='GET', body=null) {
        const response = await fetch(url, {method, headers, ...(body ? {body:JSON.stringify(body)} : {})});
        const payload = await response.json();
        if (!response.ok) {
            const message = payload.message || Object.values(payload.errors || {}).flat().join(' ') || '{{ __('storefront.generic_error') }}';
            if (response.status === 409) await loadCart();
            throw new Error(message);
        }
        return payload.data;
    }

    function render() {
        loading.style.display = 'none';
        const items = cart?.items || [];
        empty.style.display = items.length ? 'none' : 'block';
        content.style.display = items.length ? 'grid' : 'none';
        document.querySelectorAll('[data-cart-count]').forEach(el => el.textContent = items.reduce((sum,item)=>sum+Number(item.quantity),0).toLocaleString(document.documentElement.lang === 'ar' ? 'ar-MA' : (document.documentElement.lang === 'en' ? 'en-MA' : 'fr-MA')));
        if (!items.length) return;

        itemsElement.innerHTML = items.map(item => {
            const snapshot = item.product || {};
            const unavailable = item.unavailable_reason;
            const displayedUnitPrice = item.requires_acceptance ? (item.accepted_unit_price ?? item.unit_price) : item.unit_price;
            const lineTotal = Number(displayedUnitPrice || 0) * Number(item.quantity || 0);
            const name = snapshot.name || snapshot.product_name || '{{ __('storefront.product') }}';
            const cooperative = item.cooperative_name || '{{ __('storefront.cooperative') }}';
            const variant = snapshot.variant_label || snapshot.variant || '';
            const reasonLabels = {
                cooperative_unavailable:'{{ __('storefront.cooperative_unavailable') }}',
                cooperative_unpublished:'{{ __('storefront.cooperative_unpublished') }}',
                product_deleted:'{{ __('storefront.product_deleted') }}',
                product_unavailable:'{{ __('storefront.product_unavailable') }}',
                variant_deleted:'{{ __('storefront.variant_deleted') }}',
                variant_unavailable:'{{ __('storefront.variant_unavailable') }}',
                variant_required:'{{ __('storefront.variant_required') }}',
                price_change_pending:'{{ __('storefront.price_change_pending') }}',
                commercial_change_pending:'{{ __('storefront.commercial_change_pending') }}',
                price_and_commercial_change_pending:'{{ __('storefront.price_and_commercial_change_pending') }}'
            };
            const alert = unavailable ? '<div class="shop-alert shop-error" style="margin:10px 0;font-size:11px">'+escapeHtml(reasonLabels[unavailable] || '{{ __('storefront.line_attention') }}')+'</div>' : '';
            const accept = item.requires_acceptance ? '<button type="button" data-accept="'+escapeHtml(item.id)+'" class="shop-button shop-button-secondary" style="margin-top:8px">{{ __('storefront.accept_changes') }}</button>' : '';
            return '<article class="shop-card" style="padding:16px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px">'+
                '<div><span class="shop-pill">'+escapeHtml(cooperative)+'</span><h3 style="margin:8px 0 3px;font-size:15px">'+escapeHtml(name)+'</h3>'+
                (variant ? '<div class="shop-muted" style="font-size:11px">'+escapeHtml(variant)+'</div>' : '')+
                '<div class="shop-muted" style="font-size:11px;margin-top:4px">'+money(displayedUnitPrice)+' / '+escapeHtml((snapshot.reference_value ? formatReferenceValue(snapshot.reference_value, snapshot.unit_code || item.unit_code)+' ' : '')+(snapshot.unit_code || item.unit_code || '{{ __('storefront.unit') }}'))+'</div>'+
                alert+
                '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:12px">'+
                '<label style="font-size:11px;font-weight:700" for="qty-'+escapeHtml(item.id)+'">{{ __('storefront.quantity') }}</label>'+
                '<button type="button" data-quantity-step="down" data-quantity-id="'+escapeHtml(item.id)+'" class="shop-button shop-button-secondary cart-quantity-step" aria-label="{{ __('storefront.quantity') }} −" '+(unavailable && !item.requires_acceptance ? 'disabled' : '')+'>−</button>'+
                '<input id="qty-'+escapeHtml(item.id)+'" data-quantity="'+escapeHtml(item.id)+'" class="shop-input" style="width:76px;min-height:36px;text-align:center" type="number" min="1" max="100" step="1" value="'+escapeHtml((Number.isInteger(Number(item.quantity)) ? String(Number(item.quantity)) : String(item.quantity)))+'" '+(unavailable && !item.requires_acceptance ? 'disabled' : '')+'>'+
                '<button type="button" data-quantity-step="up" data-quantity-id="'+escapeHtml(item.id)+'" class="shop-button shop-button-secondary cart-quantity-step" aria-label="{{ __('storefront.quantity') }} +" '+(unavailable && !item.requires_acceptance ? 'disabled' : '')+'>+</button>'+
                '<button type="button" data-update="'+escapeHtml(item.id)+'" class="shop-button shop-button-secondary">{{ __('storefront.update') }}</button>'+
                '<button type="button" data-remove="'+escapeHtml(item.id)+'" class="shop-button shop-button-secondary">{{ __('storefront.remove') }}</button></div>'+accept+'</div>'+
                '<strong style="white-space:nowrap">'+money(lineTotal)+'</strong></article>';
        }).join('');

        const subtotal = items.reduce((sum,item)=>sum+(Number((item.requires_acceptance ? (item.accepted_unit_price ?? item.unit_price) : item.unit_price) || 0)*Number(item.quantity || 0)),0);
        document.getElementById('cart-count').textContent = items.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        document.getElementById('cart-subtotal').textContent = money(subtotal);
        const hasUnavailable = items.some(item => item.unavailable_reason && !item.requires_acceptance);
        const checkout = document.getElementById('cart-checkout');
        if (checkout) {
            checkout.style.opacity = hasUnavailable ? '.55' : '1';
            checkout.setAttribute('aria-disabled', String(hasUnavailable));
            checkout.title = hasUnavailable ? '{{ __('storefront.checkout_blocked') }}' : '';
        }
    }

    async function loadCart() {
        try {
            cart = await request(@json(route('sales.cart.show')));
            render();
        } catch (error) {
            loading.style.display = 'none';
            feedback.className = 'shop-alert shop-error';
            feedback.textContent = error.message;
        }
    }

    itemsElement.addEventListener('click', async event => {
        const stepButton = event.target.closest('[data-quantity-step]');
        if (stepButton) {
            const input = document.querySelector('[data-quantity="'+CSS.escape(stepButton.dataset.quantityId)+'"]');
            if (!input || input.disabled) return;
            const current = Number.parseInt(input.value, 10);
            const base = Number.isFinite(current) ? current : 1;
            input.value = String(Math.min(100, Math.max(1, base + (stepButton.dataset.quantityStep === 'up' ? 1 : -1))));
            input.dispatchEvent(new Event('change', {bubbles:true}));
            return;
        }
        const updateId = event.target.dataset.update;
        const removeId = event.target.dataset.remove;
        const acceptId = event.target.dataset.accept;
        const id = updateId || removeId || acceptId;
        if (!id || !cart) return;
        feedback.className = '';
        feedback.textContent = '';
        try {
            if (updateId) {
                const quantity = document.querySelector('[data-quantity="'+CSS.escape(id)+'"]').value;
                if (!/^\d{1,3}$/.test(quantity) || Number(quantity)<1 || Number(quantity)>100) throw new Error('{{ __('storefront.quantity_error') }}');
                cart = await request(@json(route('sales.cart.items.update', ['itemId' => '__ITEM__'])).replace('__ITEM__', id), 'PATCH', {quantity, expected_version:cart.version});
            } else if (removeId) {
                cart = await request(@json(route('sales.cart.items.destroy', ['itemId' => '__ITEM__'])).replace('__ITEM__', id), 'DELETE', {expected_version:cart.version});
            } else {
                cart = await request(@json(route('sales.cart.items.accept-current', ['itemId' => '__ITEM__'])).replace('__ITEM__', id), 'POST', {expected_version:cart.version});
            }
            render();
            feedback.className = 'shop-alert';
            feedback.textContent = '{{ __('storefront.cart_updated') }}';
        } catch (error) {
            feedback.className = 'shop-alert shop-error';
            feedback.textContent = error.message;
        }
    });

    document.getElementById('cart-checkout')?.addEventListener('click', event => {
        if (event.currentTarget.getAttribute('aria-disabled') === 'true') {
            event.preventDefault();
            feedback.className = 'shop-alert shop-error';
            feedback.textContent = '{{ __('storefront.unavailable_items') }}';
        }
    });

    document.getElementById('cart-clear').addEventListener('click', async () => {
        if (!cart || !window.confirm('{{ __('storefront.confirm_clear_cart') }}')) return;
        try {
            cart = await request(@json(route('sales.cart.clear')), 'DELETE', {expected_version:cart.version});
            render();
            feedback.className = 'shop-alert';
            feedback.textContent = '{{ __('storefront.empty_cart') }}.';
        } catch (error) {
            feedback.className = 'shop-alert shop-error';
            feedback.textContent = error.message;
        }
    });

    loadCart();
});
</script>
<style>
@media(max-width:760px){#cart-content{grid-template-columns:1fr!important}#cart-content aside{order:-1}}
</style>
@endpush
