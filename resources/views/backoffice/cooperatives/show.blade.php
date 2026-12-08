@extends('layouts.admin')
@section('title', $cooperative->localized_name)
@section('content')
<div class="page-header"><div><h1>{{ $cooperative->localized_name }}</h1><p class="muted">{{ __('catalogue.coop_status') }} : {{ __('dashboard.status_'.$cooperative->status->value) }}</p></div>
@can('update', $cooperative)<a class="button" href="{{ route('backoffice.cooperatives.edit', $cooperative) }}">{{ __('catalogue.coop_edit') }}</a>@endcan<a class="button button-secondary" href="{{ route('backoffice.dashboard') }}">{{ __('catalogue.coop_back_dashboard') }}</a></div>
<section class="card">
    <h2>{{ __('catalogue.coop_management') }}</h2>
    <div class="actions">
        @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)
            <a class="button button-secondary" href="{{ route('backoffice.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_catalogs') }}</a>
        @endcan
        @can('viewAny', \App\Domains\Categories\Models\Category::class)
            <a class="button button-secondary" href="{{ route('backoffice.categories.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_categories') }}</a>
        @endcan
        @can('viewAny', \App\Domains\Products\Models\Product::class)
            <a class="button button-secondary" href="{{ route('backoffice.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_products') }}</a>
        @endcan
        @can('viewAny', \App\Domains\Identity\Users\Models\User::class)
            <a class="button button-secondary" href="{{ route('backoffice.users.index') }}">{{ __('navigation.users') }}</a>
        @endcan
        @if(auth()->user()->hasPermission('inventory.stock.view'))
            <a class="button button-secondary" href="{{ route('backoffice.inventory.index') }}">{{ __('navigation.inventory') }}</a>
        @endif
        @if(auth()->user()->hasRole('cooperative_admin') || auth()->user()->hasRole('super_admin'))
            <a class="button button-secondary" href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('navigation.all_orders') }}</a>
        @endif
        @can('finance.invoices.view')
            <a class="button button-secondary" href="{{ route('backoffice.finance.invoices.index') }}">{{ __('finance.invoices') }}</a>
        @endcan
    </div>
</section>
<section class="card cooperative-information-card" aria-labelledby="cooperative-information-title">
    <div class="cooperative-information-heading">
        <div>
            <h2 id="cooperative-information-title">{{ __('catalogue.coop_details') }}</h2>
            <p class="muted">{{ __('catalogue.coop_details_note') }}</p>
        </div>
        <span class="cooperative-status-badge cooperative-status-{{ $cooperative->status->value }}">
            @switch($cooperative->status->value)
                @case('pending') {{ __('catalogue.coop_pending') }} @break
                @case('active') {{ __('catalogue.coop_active') }} @break
                @case('inactive') {{ __('catalogue.coop_inactive') }} @break
                @case('suspended') {{ __('catalogue.coop_suspended') }} @break
                @case('archived') {{ __('catalogue.coop_archived') }} @break
                @default {{ __('dashboard.status_'.$cooperative->status->value) }}
            @endswitch
        </span>
    </div>

    <div class="cooperative-information-table-wrap">
        <table class="cooperative-information-table">
            <caption class="sr-only">{{ __('catalogue.coop_information', ['name' => $cooperative->localized_name]) }}</caption>
            <tbody>
                <tr class="cooperative-information-section">
                    <th colspan="2" scope="colgroup">{{ __('catalogue.coop_contact') }}</th>
                </tr>
                <tr>
                    <th scope="row">{{ __('catalogue.coop_name') }}</th>
                    <td>{{ $cooperative->localized_name }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('catalogue.coop_email') }}</th>
                    <td>
                        @if($cooperative->email)
                            <a href="mailto:{{ $cooperative->email }}">{{ $cooperative->email }}</a>
                        @else
                            <span class="cooperative-information-empty">{{ __('catalogue.coop_not_provided') }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th scope="row">{{ __('catalogue.coop_phone') }}</th>
                    <td>
                        @if($cooperative->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $cooperative->phone) }}">{{ $cooperative->phone }}</a>
                        @else
                            <span class="cooperative-information-empty">{{ __('catalogue.coop_not_provided_m') }}</span>
                        @endif
                    </td>
                </tr>
                <tr class="cooperative-information-section">
                    <th colspan="2" scope="colgroup">{{ __('catalogue.coop_address') }}</th>
                </tr>
                <tr>
                    <th scope="row">{{ __('catalogue.coop_full_address') }}</th>
                    <td>
                        @if($cooperative->address)
                            <address class="cooperative-information-address">
                                {{ trim(($cooperative->address->number ? $cooperative->address->number.' ' : '').$cooperative->address->street) }}
                                @if($cooperative->address->address_line_2), {{ $cooperative->address->address_line_2 }}@endif
                                <br>
                                {{ $cooperative->address->city }}
                                @if($cooperative->address->postal_code) — {{ $cooperative->address->postal_code }}@endif
                                @if($cooperative->address->region), {{ $cooperative->address->region ? __( 'catalogue.'.match($cooperative->address->region) {'Tanger-Tétouan-Al Hoceïma' => 'region_tanger_tetouan_al_hoceima', "L'Oriental" => 'region_oriental', 'Fès-Meknès' => 'region_fes_meknes', 'Rabat-Salé-Kénitra' => 'region_rabat_sale_kenitra', 'Béni Mellal-Khénifra' => 'region_beni_mellal_khenifra', 'Casablanca-Settat' => 'region_casablanca_settat', 'Marrakech-Safi' => 'region_marrakech_safi', 'Drâa-Tafilalet' => 'region_draa_tafilalet', 'Souss-Massa' => 'region_souss_massa', 'Guelmim-Oued Noun' => 'region_guelmim_oued_noun', 'Laâyoune-Sakia El Hamra' => 'region_laayoune_sakia_el_hamra', 'Dakhla-Oued Ed-Dahab' => 'region_dakhla_oued_ed_dahab', default => 'coop_not_provided'}) : '' }}@endif
                                @if($cooperative->address->country), {{ $cooperative->address->country->name }}@endif
                            </address>
                        @else
                            <span class="cooperative-information-empty">{{ __('catalogue.coop_not_provided') }}</span>
                        @endif
                    </td>
                </tr>
                <tr class="cooperative-information-section">
                    <th colspan="2" scope="colgroup">{{ __('catalogue.coop_admin_info') }}</th>
                </tr>
                <tr>
                    <th scope="row">{{ __('catalogue.coop_rc') }}</th>
                    <td>{{ $cooperative->rc ?: __('catalogue.coop_not_provided_m') }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ __('catalogue.coop_ice') }}</th>
                    <td>{{ $cooperative->ice ?: __('catalogue.coop_not_provided_m') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<style>
    .cooperative-information-card { overflow: hidden; }
    .cooperative-information-heading { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
    .cooperative-information-heading h2 { margin:0; }
    .cooperative-information-heading .muted { margin:.35rem 0 0; }
    .cooperative-information-table-wrap { width:100%; overflow-x:auto; border:1px solid #e2e8e3; border-radius:12px; }
    .cooperative-information-table { width:100%; border-collapse:collapse; text-align:left; }
    .cooperative-information-table th, .cooperative-information-table td { padding: .9rem 1rem; border-bottom:1px solid #e8eee9; vertical-align:middle; }
    .cooperative-information-table th[scope="row"] { width:34%; color:#52645a; font-weight:600; background:#fbfdfb; }
    .cooperative-information-table td { color:#183d2d; overflow-wrap:anywhere; }
    .cooperative-information-table tr:last-child th, .cooperative-information-table tr:last-child td { border-bottom:0; }
    .cooperative-information-table .cooperative-information-section th { padding:.7rem 1rem; color:#24543b; background:#edf4ee; font-size:.76rem; font-weight:800; letter-spacing:.07em; text-transform:uppercase; }
    .cooperative-information-table a { color:#236b45; font-weight:600; text-decoration:none; }
    .cooperative-information-table a:hover { text-decoration:underline; }
    .cooperative-information-address { margin:0; font-style:normal; line-height:1.7; }
    .cooperative-information-empty { color:#829087; font-style:italic; }
    .cooperative-status-badge { display:inline-flex; align-items:center; padding:.4rem .75rem; border-radius:999px; background:#edf4ee; color:#24543b; font-size:.78rem; font-weight:700; white-space:nowrap; }
    .cooperative-status-suspended, .cooperative-status-inactive { background:#fff3df; color:#8a5715; }
    .cooperative-status-archived { background:#f1f2f1; color:#59635d; }
    @media (max-width:640px) {
        .cooperative-information-heading { align-items:flex-start; flex-direction:column; }
        .cooperative-information-table, .cooperative-information-table tbody, .cooperative-information-table tr, .cooperative-information-table th[scope="row"], .cooperative-information-table td { display:block; width:100%; }
        .cooperative-information-table tr:not(.cooperative-information-section) { padding:.65rem 0; }
        .cooperative-information-table th[scope="row"] { padding:.45rem 1rem .1rem; border:0; background:#fff; font-size:.78rem; }
        .cooperative-information-table td { padding:.15rem 1rem .55rem; border:0; }
        .cooperative-information-table .cooperative-information-section th { padding:.75rem 1rem; }
    }
</style>

@if(auth()->user()->hasAnyRole(['super_admin_root', 'super_admin']) && auth()->user()->hasPermission('cooperatives.update'))
<div class="actions">
    @if($cooperative->status->value === 'pending')
        @foreach(['activate' => __('catalogue.coop_activate'), 'archive' => __('catalogue.coop_archive')] as $action => $label)
            <form method="POST" action="{{ route('backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'active')
        @foreach(['deactivate' => __('catalogue.coop_deactivate'), 'suspend' => __('catalogue.coop_suspend')] as $action => $label)
            <form method="POST" action="{{ route('backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'suspended')
        @foreach(['activate' => __('catalogue.coop_activate'), 'deactivate' => __('catalogue.coop_deactivate'), 'archive' => __('catalogue.coop_archive')] as $action => $label)
            <form method="POST" action="{{ route('backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'inactive')
        @foreach(['activate' => __('catalogue.coop_activate'), 'archive' => __('catalogue.coop_archive')] as $action => $label)
            <form method="POST" action="{{ route('backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'archived')
        @foreach(['activate' => __('catalogue.coop_reactivate'), 'deactivate' => __('catalogue.coop_reactivate_inactive')] as $action => $label)
            <form method="POST" action="{{ route('backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @endif
</div>
@endif
@can('delete', $cooperative)
<form method="POST" action="{{ route('backoffice.cooperatives.destroy', $cooperative) }}" onsubmit="return confirm(@json(__('catalogue.coop_delete_confirm')));">@csrf @method('DELETE')<button class="button button-danger" type="submit">{{ __('catalogue.coop_delete') }}</button></form>
@endcan
</div>
@endsection
