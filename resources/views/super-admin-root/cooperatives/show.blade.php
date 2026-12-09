@extends('layouts.root')
@section('title', $cooperative->localized_name)
@section('content')
<div class="page-header"><div><h1>{{ $cooperative->localized_name }}</h1><p class="muted">{{ __('catalogue.coop_status') }} : {{ match($cooperative->status->value) {'pending' => __('catalogue.coop_pending'), 'active' => __('catalogue.coop_active'), 'inactive' => __('catalogue.coop_inactive'), 'suspended' => __('catalogue.coop_suspended'), 'archived' => __('catalogue.coop_archived'), default => $cooperative->status->value} }}</p></div>
@can('update', $cooperative)<a class="button" href="{{ route('root.backoffice.cooperatives.edit', $cooperative) }}">{{ __('catalogue.coop_edit') }}</a>@endcan
@can('viewAny', \\App\\Domains\\Categories\\Models\\Category::class)
<a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.categories.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_categories') }}</a>
@endcan
@can('viewAny', \\App\\Domains\\Catalog\\Models\\Catalog::class)
<a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_catalogs') }}</a>
@endcan
@can('viewAny', \\App\\Domains\\Products\\Models\\Product::class)
<a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_products') }}</a>
@endcan<a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">{{ __('catalogue.coop_back_dashboard') }}</a></div>
<div class="card"><dl>
<dt>{{ __('catalogue.coop_email') }}</dt><dd>{{ $cooperative->email ?? '—' }}</dd>
<dt>{{ __('catalogue.coop_phone') }}</dt><dd>{{ $cooperative->phone ?? '—' }}</dd>
<dt>{{ __('catalogue.coop_address') }}</dt>
<dd>
    @if($cooperative->address)
        {{ trim(($cooperative->address->number ? $cooperative->address->number.' ' : '').$cooperative->address->street) }}
        — {{ $cooperative->address->city }}
        — {{ __('catalogue.coop_morocco') }}
        — {{ $cooperative->address->postal_code }}
        — {{ $cooperative->address->region ? __('catalogue.'.match($cooperative->address->region) {'Tanger-Tétouan-Al Hoceïma' => 'region_tanger_tetouan_al_hoceima', "L'Oriental" => 'region_oriental', 'Fès-Meknès' => 'region_fes_meknes', 'Rabat-Salé-Kénitra' => 'region_rabat_sale_kenitra', 'Béni Mellal-Khénifra' => 'region_beni_mellal_khenifra', 'Casablanca-Settat' => 'region_casablanca_settat', 'Marrakech-Safi' => 'region_marrakech_safi', 'Drâa-Tafilalet' => 'region_draa_tafilalet', 'Souss-Massa' => 'region_souss_massa', 'Guelmim-Oued Noun' => 'region_guelmim_oued_noun', 'Laâyoune-Sakia El Hamra' => 'region_laayoune_sakia_el_hamra', 'Dakhla-Oued Ed-Dahab' => 'region_dakhla_oued_ed_dahab', default => 'coop_not_provided'}) : '—' }}
    @else
        —
    @endif
</dd>
<dt>{{ __('catalogue.coop_rc') }}</dt><dd>{{ $cooperative->rc ?? '—' }}</dd>
<dt>{{ __('catalogue.coop_ice') }}</dt><dd>{{ $cooperative->ice ?? '—' }}</dd>
</dl>
@if(auth()->user()->hasAnyRole(['super_admin_root', 'super_admin']) && auth()->user()->hasPermission('cooperatives.update'))
<div class="actions">
    @if($cooperative->status->value === 'pending')
        @foreach(['activate' => __('catalogue.coop_activate'), 'archive' => __('catalogue.coop_archive')] as $action => $label)
            <form method="POST" action="{{ route('root.backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'active')
        @foreach(['deactivate' => __('catalogue.coop_deactivate'), 'suspend' => __('catalogue.coop_suspend')] as $action => $label)
            <form method="POST" action="{{ route('root.backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'suspended')
        @foreach(['activate' => __('catalogue.coop_activate'), 'deactivate' => __('catalogue.coop_deactivate'), 'archive' => __('catalogue.coop_archive')] as $action => $label)
            <form method="POST" action="{{ route('root.backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'inactive')
        @foreach(['activate' => __('catalogue.coop_activate'), 'archive' => __('catalogue.coop_archive')] as $action => $label)
            <form method="POST" action="{{ route('root.backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @elseif($cooperative->status->value === 'archived')
        @foreach(['activate' => __('catalogue.coop_reactivate'), 'deactivate' => __('catalogue.coop_reactivate_inactive')] as $action => $label)
            <form method="POST" action="{{ route('root.backoffice.cooperatives.'.$action, $cooperative) }}">@csrf @method('PATCH')<button class="button button-secondary" type="submit">{{ $label }}</button></form>
        @endforeach
    @endif
</div>
@endif
@can('delete', $cooperative)
<form method="POST" action="{{ route('root.backoffice.cooperatives.destroy', $cooperative) }}" onsubmit="return confirm(@json(__('catalogue.coop_delete_confirm')));">@csrf @method('DELETE')<button class="button button-danger" type="submit">{{ __('catalogue.coop_delete') }}</button></form>
@endcan
</div>
@endsection
