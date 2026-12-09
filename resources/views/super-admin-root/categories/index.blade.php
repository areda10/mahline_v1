@extends('layouts.root')

@section('title', __('catalogue.global_cat_title_mahline'))

@section('content')
<div class="page-header">
    <div><h1>{{ __('catalogue.global_cat_title') }}</h1><p class="muted">{{ __('catalogue.global_cat_intro') }}</p></div>
    @can('create', \\App\\Domains\\Categories\\Models\\Category::class)
        <a class="button" href="{{ route('root.backoffice.categories.create') }}">{{ __('catalogue.global_cat_create') }}</a>
    @endcan
</div>
<div class="card">
    @if($categories->isEmpty())
        <div class="empty">{{ __('catalogue.global_cat_none') }}</div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>{{ __('catalogue.cat_name') }}</th><th>{{ __('catalogue.cat_parent') }}</th><th>{{ __('catalogue.cat_state') }}</th><th>{{ __('catalogue.cat_actions') }}</th></tr></thead>
            <tbody>
            @foreach($categories as $category)
                <tr>
                    <td><strong>{{ $category->localized_name }}</strong>@if($category->description)<div class="muted">{{ $category->localized_description }}</div>@endif</td>
                    <td>{{ $category->parent?->localized_name ?? '—' }}</td>
                    <td><span class="badge {{ $category->is_active ? '' : 'badge-inactive' }}">{{ $category->is_active ? __('catalogue.cat_active') : __('catalogue.cat_inactive') }}</span></td>
                    <td><div class="actions">
                        @can('update', $category)
                            <a class="button button-secondary button-small" href="{{ route('root.backoffice.categories.edit', $category) }}">{{ __('catalogue.cat_edit') }}</a>
                        @endcan
                        @can('delete', $category)
                            <form method="POST" class="inline-form" action="{{ route('root.backoffice.categories.destroy', $category) }}" onsubmit="return confirm(@json(__('catalogue.global_cat_delete_confirm')));">
                                @csrf @method('DELETE')
                                <button class="button button-danger button-small" type="submit">{{ __('catalogue.cat_delete') }}</button>
                            </form>
                        @endcan
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="pagination">{{ $categories->links() }}</div>
    @endif
</div>
@endsection
