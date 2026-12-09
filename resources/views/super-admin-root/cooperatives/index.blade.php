@extends('layouts.root')

@section('title', __('catalogue.coop_list'))

@section('content')
<div class="page-header">
    <div><h1>{{ __('catalogue.coop_list') }}</h1><p class="muted">{{ __('catalogue.coop_access_note') }}</p></div>
    @can('create', \App\Domains\Cooperatives\Models\Cooperative::class)
        <a class="button" href="{{ route('root.backoffice.cooperatives.create') }}">{{ __('catalogue.coop_create') }}</a>
    @endcan
</div>
<div class="card">
    @if($cooperatives->isEmpty())
        <div class="empty">{{ __('catalogue.coop_none_access') }}</div>
    @else
    <div class="table-wrap"><table><thead><tr><th>{{ __('catalogue.coop_name_label') }}</th><th>{{ __('catalogue.coop_email_label') }}</th><th>{{ __('catalogue.coop_phone') }}</th><th>{{ __('catalogue.coop_status') }}</th><th>{{ __('catalogue.coop_actions') }}</th></tr></thead><tbody>
    @foreach($cooperatives as $cooperative)
        <tr>
            <td><strong>{{ $cooperative->localized_name }}</strong></td><td>{{ $cooperative->email ?? '—' }}</td><td>{{ $cooperative->phone ?? '—' }}</td><td>{{ match($cooperative->status->value) {'pending' => __('catalogue.coop_pending'), 'active' => __('catalogue.coop_active'), 'inactive' => __('catalogue.coop_inactive'), 'suspended' => __('catalogue.coop_suspended'), 'archived' => __('catalogue.coop_archived'), default => $cooperative->status->value} }}</td>
            <td class="actions"><a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.show', $cooperative) }}">{{ __('catalogue.coop_view') }}</a>
            @can('viewAny', \\App\\Domains\\Catalog\\Models\\Catalog::class)
                <a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.coop_catalogs') }}</a>
            @endcan
            @can('update', $cooperative)<a class="button button-secondary button-small" href="{{ route('root.backoffice.cooperatives.edit', $cooperative) }}">{{ __('storefront.manage_cooperative_storefront') }}</a>@endcan
            @if($cooperative->status->value === 'active' && $cooperative->marketplace_published_at)
                <a class="button button-secondary button-small" href="{{ route('storefront.cooperatives.show', ['locale' => app()->getLocale(), 'cooperative' => $cooperative]) }}">{{ __('storefront.view_cooperative_storefront') }}</a>
            @else
                <span class="muted">{{ __('storefront.storefront_not_published') }}</span>
            @endif</td>
        </tr>
    @endforeach
    </tbody></table></div><div class="pagination">{{ $cooperatives->links() }}</div>
    @endif
</div>
@endsection
