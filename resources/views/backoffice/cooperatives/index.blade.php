@extends(auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin')

@section('title', __('operations.cooperatives'))

@section('content')
<div class="page-header">
    <div><h1>{{ __('operations.cooperatives') }}</h1><p class="muted">{{ __('operations.cooperatives_intro') }}</p></div>
    @can('create', \App\Domains\Cooperatives\Models\Cooperative::class)
        <a class="button" href="{{ route('backoffice.cooperatives.create') }}">{{ __('operations.create_cooperative') }}</a>
    @endcan
</div>
<div class="card">

    @if($cooperatives->isEmpty())
        <div class="empty">{{ __('operations.no_cooperatives') }}</div>
    @else
    <div class="table-wrap"><table><thead><tr><th>{{ __('operations.name') }}</th><th>{{ __('operations.email') }}</th><th>{{ __('operations.telephone') }}</th><th>{{ __('operations.status') }}</th><th>{{ __('operations.actions') }}</th></tr></thead><tbody>
    @foreach($cooperatives as $cooperative)
        <tr>
            <td><strong>{{ $cooperative->localized_name }}</strong></td><td>{{ $cooperative->email ?? '—' }}</td><td>{{ $cooperative->phone ?? '—' }}</td><td>{{ __('dashboard.status_'.$cooperative->status->value) }}</td>
            <td class="actions"><a class="button button-secondary button-small" href="{{ route('backoffice.cooperatives.show', $cooperative) }}">{{ __('operations.view') }}</a>
            @can('update', $cooperative)<a class="button button-secondary button-small" href="{{ route('backoffice.cooperatives.edit', $cooperative) }}">{{ __('storefront.manage_cooperative_storefront') }}</a>@endcan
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
