@extends('layouts.root')
@section('title', $cooperative->name)
@section('content')
<div class="page-header"><div><h1>{{ $cooperative->name }}</h1><p class="muted">{{ __('catalogue.coop_status') }} : {{ match($cooperative->status->value) {'pending' => __('catalogue.coop_pending'), 'active' => __('catalogue.coop_active'), 'inactive' => __('catalogue.coop_inactive'), 'suspended' => __('catalogue.coop_suspended'), 'archived' => __('catalogue.coop_archived'), default => $cooperative->status->value} }}</p></div>
@can('update', $cooperative)<a class="button" href="{{ route('root.backoffice.cooperatives.edit', $cooperative) }}">{{ __('catalogue.coop_edit') }}</a>@endcan
<a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.categories.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_categories') }}</a>
<a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_catalogs') }}</a>
<a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_products') }}</a><a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">{{ __('catalogue.coop_back_dashboard') }}</a></div>
<div class="card"><dl>
<dt>{{ __('catalogue.coop_email') }}</dt><dd>{{ $cooperative->email ?? '—' }}</dd>
<dt>{{ __('catalogue.coop_phone') }}</dt><dd>{{ $cooperative->phone ?? '—' }}</dd>
<dt>{{ __('catalogue.coop_address') }}</dt>
<dd>
    @if($cooperative->address)
        {{ trim(($cooperative->address->number ? $cooperative->address->number.' ' : '').$cooperative->address->street) }}
        — {{ $cooperative->address->city }}
        — {{ $cooperative->address->country?->name ?? '—' }}
        — {{ $cooperative->address->postal_code }}
        — {{ $cooperative->address->region }}
    @else
        —
    @endif
</dd>
<dt>RC</dt><dd>{{ $cooperative->rc ?? '—' }}</dd>
<dt>ICE</dt><dd>{{ $cooperative->ice ?? '—' }}</dd>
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
