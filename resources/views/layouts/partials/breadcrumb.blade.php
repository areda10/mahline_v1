@php
    $breadcrumbUser = auth()->user();
    $breadcrumbHome = route('storefront.home', ['locale' => app()->getLocale()]);
    if ($breadcrumbUser?->hasRole('super_admin_root')) {
        $breadcrumbHome = route('root.backoffice.dashboard');
    } elseif ($breadcrumbUser?->hasAnyRole(['super_admin', 'cooperative_admin'])) {
        $breadcrumbHome = route('backoffice.dashboard');
    } elseif ($breadcrumbUser?->hasRole('user')) {
        $breadcrumbHome = route('user.dashboard');
    } elseif ($breadcrumbUser?->hasRole('customer')) {
        $breadcrumbHome = route('customer.dashboard');
    } elseif ($breadcrumbUser?->hasRole('delivery_carrier')) {
        $breadcrumbHome = route('delivery.missions.index');
    }
    $breadcrumbCurrent = trim($__env->yieldContent('title'));
    if ($breadcrumbCurrent === '') {
        $breadcrumbCurrent = trim($__env->yieldContent('breadcrumb'));
    }
@endphp
<nav class="mahline-breadcrumb" aria-label="{{ __('navigation.breadcrumb') }}">
    <a href="{{ $breadcrumbHome }}">{{ __('navigation.home') }}</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $breadcrumbCurrent !== '' ? $breadcrumbCurrent : __('navigation.dashboard') }}</span>
</nav>
<style>
    .mahline-breadcrumb{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:0 0 18px;color:#78858e;font-size:12px;line-height:1.5}
    .mahline-breadcrumb a{display:inline-flex;align-items:center;gap:5px;color:#176b57;font-weight:700;text-decoration:none}
    .mahline-breadcrumb a:hover,.mahline-breadcrumb a:focus-visible{text-decoration:underline}
    .mahline-breadcrumb [aria-current=page]{color:#53616b;font-weight:600}
    html[dir=rtl] .mahline-breadcrumb{direction:rtl;text-align:start}
</style>
