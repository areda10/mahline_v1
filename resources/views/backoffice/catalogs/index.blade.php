@extends('layouts.admin')

@section('title', __('catalogue.catalog_list'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('catalogue.catalog_list') }}</h1>
        <p class="muted">{{ __('catalogue.catalog_for', ['name' => $cooperative->localized_name]) }}</p>
    </div>

    @can('create', [\App\Domains\Catalog\Models\Catalog::class, (string) $cooperative->getKey()])
        <a class="button" href="{{ route('backoffice.catalogs.create', ['cooperative' => $cooperative->getKey()]) }}">
            {{ __('catalogue.catalog_create') }}
        </a>
    @endcan
</div>

<div class="card">
    @if($catalogs->isEmpty())
        <div class="empty">
            {{ __('catalogue.catalog_none') }}
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('catalogue.catalog_name') }}</th>
                        <th>{{ __('catalogue.catalog_slug') }}</th>
                        <th>{{ __('catalogue.catalog_products') }}</th>
                        <th>{{ __('catalogue.catalog_state') }}</th>
                        <th>{{ __('catalogue.catalog_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($catalogs as $catalog)
                        <tr>
                            <td>
                                <strong>{{ $catalog->name }}</strong>
                                @if($catalog->description)
                                    <div class="muted">{{ $catalog->description }}</div>
                                @endif
                            </td>
                            <td>{{ $catalog->slug }}</td>
                            <td>{{ $catalog->products()->count() }}</td>
                            <td>
                                <span class="badge {{ $catalog->is_active ? '' : 'badge-inactive' }}">
                                    {{ $catalog->is_active ? __('catalogue.catalog_active') : __('catalogue.catalog_inactive') }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    @can('view', $catalog)
                                        <a class="button button-secondary button-small"
                                           href="{{ route('backoffice.catalogs.show', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">
                                            {{ __('catalogue.catalog_view') }}
                                        </a>
                                    @endcan

                                    @can('update', $catalog)
                                        <a class="button button-secondary button-small"
                                           href="{{ route('backoffice.catalogs.edit', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">
                                            {{ __('catalogue.catalog_edit') }}
                                        </a>
                                    @endcan

                                    @can('delete', $catalog)
                                        <form class="inline-form"
                                              method="POST"
                                              action="{{ route('backoffice.catalogs.destroy', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}"
                                              onsubmit="return confirm(__('catalogue.catalog_delete_confirm'));">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button button-danger button-small" type="submit">
                                                {{ __('catalogue.catalog_delete') }}
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">{{ $catalogs->links() }}</div>
    @endif
</div>
@endsection