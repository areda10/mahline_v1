@extends('layouts.root')

@section('title', __('catalogue.cat_title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('catalogue.cat_title') }}</h1>
        <p class="muted">{{ __('catalogue.cat_scope_note', ['name' => $cooperative->localized_name]) }}</p>
    </div>

    @can('create', \App\Domains\Categories\Models\Category::class)
        <a class="button"
           href="{{ route('root.backoffice.cooperatives.categories.create', ['cooperative' => $cooperative->getKey()]) }}">
            {{ __('catalogue.cat_create') }}
        </a>
    @endcan
</div>

<div class="card">
    @if($categories->isEmpty())
        <div class="empty">{{ __('catalogue.cat_none') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('catalogue.cat_name') }}</th>
                        <th>{{ __('catalogue.cat_scope') }}</th>
                        <th>{{ __('catalogue.cat_parent') }}</th>
                        <th>{{ __('catalogue.cat_state') }}</th>
                        <th>{{ __('catalogue.cat_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $category)
                        <tr>
                            <td>
                                <strong>{{ $category->localized_name }}</strong>
                                @if($category->description)
                                    <div class="muted">{{ $category->description }}</div>
                                @endif
                            </td>
                            <td>
                                @if($category->isGlobal())
                                    <span class="badge">{{ __('catalogue.cat_global') }}</span>
                                @else
                                    <span class="badge">{{ __('catalogue.cat_local') }}</span>
                                @endif
                            </td>
                            <td>{{ $category->parent?->localized_name ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $category->is_active ? '' : 'badge-inactive' }}">
                                    {{ $category->is_active ? __('catalogue.cat_active') : __('catalogue.cat_inactive') }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    @can('update', $category)
                                        <a class="button button-secondary button-small"
                                           href="{{ route('root.backoffice.cooperatives.categories.edit', ['cooperative' => $cooperative->getKey(), 'category' => $category->getKey()]) }}">
                                            {{ __('catalogue.cat_edit') }}
                                        </a>
                                    @endcan

                                    @can('delete', $category)
                                        <form method="POST" class="inline-form"
                                              action="{{ route('root.backoffice.cooperatives.categories.destroy', ['cooperative' => $cooperative->getKey(), 'category' => $category->getKey()]) }}"
                                              onsubmit="return confirm(__('catalogue.cat_delete_confirm'));">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button button-danger button-small" type="submit">
                                                {{ __('catalogue.cat_delete') }}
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

        <div class="pagination">{{ $categories->links() }}</div>
    @endif
</div>
@endsection