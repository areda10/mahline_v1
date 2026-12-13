@extends('layouts.root')
@section('title', $catalog->name)
@section('content')
<div class="page-header">
<div><h1>{{ $catalog->name }}</h1><p class="muted">{{ $catalog->description }}</p></div>
<div class="actions">
        @can('downloadPdf', $catalog)
            <a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.catalogs.pdf', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">{{ __('catalogue.catalog_pdf') }}</a>
        @endcan
<a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.catalogs.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.catalog_back') }}</a>
@can('update', $catalog)<a class="button" href="{{ route('root.backoffice.cooperatives.catalogs.edit', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}">{{ __('catalogue.catalog_edit') }}</a>@endcan
</div>
</div>
<div class="card">
<p><strong>{{ __('catalogue.catalog_cooperative') }} :</strong> {{ $cooperative->localized_name }}</p>
<p><strong>Slug :</strong> {{ $catalog->slug }}</p>
<p><strong>{{ __('catalogue.catalog_state') }} :</strong> {{ $catalog->is_active ? __('catalogue.catalog_active') : __('catalogue.catalog_inactive') }}</p>
</div>
<div class="card">
<div class="page-header"><h2>{{ __('catalogue.catalog_associated_products') }}</h2></div>
@can('update', $catalog)
@if($catalog->is_active && $availableProducts->isNotEmpty())
<form method="POST" action="{{ route('root.backoffice.cooperatives.catalogs.products.store', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey()]) }}" class="actions">
    @csrf
    <div class="field">
        <label for="product_id">{{ __('catalogue.catalog_add_product_label') }}</label>
        <select id="product_id" name="product_id" required>
            <option value="">{{ __('catalogue.catalog_select_product') }}</option>
            @foreach($availableProducts as $product)
                <option value="{{ $product->getKey() }}" @selected(old('product_id') == $product->getKey())>{{ $product->name }}</option>
            @endforeach
        </select>
        @error('product_id') <div class="error">{{ $message }}</div> @enderror
    </div>
    <button class="button" type="submit">{{ __('catalogue.catalog_add_product') }}</button>
</form>
@elseif(!$catalog->is_active)
<p class="muted">{{ __('catalogue.catalog_inactive_no_add') }}</p>
@else
<p class="muted">{{ __('catalogue.catalog_no_other_product') }}</p>
@endif
@endcan
<div class="table-wrap"><table>
<thead><tr><th>{{ __('catalogue.catalog_product') }}</th><th>{{ __('catalogue.catalog_state') }}</th><th>{{ __('catalogue.catalog_action') }}</th></tr></thead>
<tbody>
@forelse($catalog->products as $product)
<tr>
<td>{{ $product->name }}</td>
<td>{{ $product->is_active ? __('catalogue.catalog_active') : __('catalogue.catalog_inactive') }}</td>
<td>
@can('update', $catalog)
<form method="POST" action="{{ route('root.backoffice.cooperatives.catalogs.products.destroy', ['cooperative' => $cooperative->getKey(), 'catalog' => $catalog->getKey(), 'product' => $product->getKey()]) }}" onsubmit="return confirm(__('catalogue.catalog_remove_confirm'));">
@csrf @method('DELETE')
<button class="button button-danger button-small" type="submit">{{ __('catalogue.catalog_remove_product') }}</button>
</form>
@endcan
</td>
</tr>
@empty
<tr><td colspan="3" class="empty">{{ __('catalogue.catalog_no_product') }}</td></tr>
@endforelse
</tbody></table></div>
</div>
@endsection
