@extends('layouts.admin')

@section('title', $catalog->name)

@section('content')
<div class="page-header">
    <div>
        <h1>{{ $catalog->name }}</h1>
        <p class="muted">{{ $catalog->description }}</p>
    </div>

    <div class="actions">
        @can('downloadPdf', $catalog)
            <a class="button button-secondary" href="{{ route('backoffice.catalogs.pdf', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">{{ __('catalogue.catalog_pdf') }}</a>
        @endcan
        <a class="button button-secondary"
           href="{{ route('backoffice.dashboard') }}">
            {{ __('catalogue.catalog_back') }}
        </a>

        @can('update', $catalog)
            <a class="button"
               href="{{ route('backoffice.catalogs.edit', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">
                {{ __('catalogue.catalog_edit') }}
            </a>
        @endcan
    </div>
</div>

<div class="card">
    <p><strong>{{ __('catalogue.catalog_slug') }} :</strong> {{ $catalog->slug }}</p>
    <p><strong>{{ __('catalogue.catalog_state') }} :</strong> {{ $catalog->is_active ? __('catalogue.catalog_active') : __('catalogue.catalog_inactive') }}</p>
</div>

<div class="card">
    <div class="page-header">
        <h2>{{ __('catalogue.catalog_associated_products') }}</h2>
    </div>

    @can('update', $catalog)
        @if($catalog->is_active)
            <form method="POST"
                  action="{{ route('backoffice.catalogs.products.store', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">
                @csrf
                <div class="field">
                    <label for="product_id">{{ __('catalogue.catalog_add_product_label') }}</label>
                    <input id="product_id" name="product_id" type="text"
                           maxlength="26" value="{{ old('product_id') }}" required>
                    @error('product_id') <div class="error">{{ $message }}</div> @enderror
                </div>
                <button class="button" type="submit">{{ __('catalogue.catalog_add_product') }}</button>
            </form>
        @endif
    @endcan

    <div class="table-wrap" style="margin-top:20px">
        <table>
            <thead>
                <tr>
                    <th>{{ __('catalogue.catalog_product') }}</th>
                    <th>{{ __('catalogue.catalog_state') }}</th>
                    <th>{{ __('catalogue.catalog_action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($catalog->products as $product)
                    <tr>
                        <td>
                            @can('view', $product)
                                <a href="{{ route('backoffice.products.show', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">
                                    {{ $product->localized_name }}
                                </a>
                            @else
                                {{ $product->localized_name }}
                            @endcan
                        </td>
                        <td>{{ $product->is_active ? __('catalogue.catalog_active') : __('catalogue.catalog_inactive') }}</td>
                        <td>
                            @can('update', $catalog)
                                <form method="POST" class="inline-form"
                                      action="{{ route('backoffice.catalogs.products.destroy', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey(), 'product' => $product->getKey()]) }}"
                                      onsubmit="return confirm(__('catalogue.catalog_remove_confirm'));">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button-danger button-small" type="submit">
                                        {{ __('catalogue.catalog_remove_product') }}
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">{{ __('catalogue.catalog_no_product') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection