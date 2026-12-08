@php
    $selectedType = old('product_type', $product->exists ? ($product->product_type ?? 'simple') : 'simple');
    $selectedCategories = collect(old('category_ids', $product->exists ? $product->categories->modelKeys() : []))->map(fn ($id) => (string) $id)->all();
    $selectedCatalogs = collect(old('catalog_ids', $product->exists ? $product->catalogs->modelKeys() : []))->map(fn ($id) => (string) $id)->all();
    $variantRows = old('variants', [['name' => '', 'price' => '', 'unit_id' => '', 'reference_value' => '', 'sku' => '']]);
@endphp

@if(!$product->exists)
<div class="field">
    <label>{{ __('catalogue.prod_type') }} *</label>
    <div class="check">
        <input id="type_simple" type="radio" name="product_type" value="simple" @checked($selectedType === 'simple')>
        <label for="type_simple">{{ __('catalogue.prod_simple') }}</label>
    </div>
    <div class="check">
        <input id="type_variant" type="radio" name="product_type" value="variant" @checked($selectedType === 'variant')>
        <label for="type_variant">{{ __('catalogue.prod_variant') }}</label>
    </div>
    @error('product_type') <div class="error">{{ $message }}</div> @enderror
    <small class="muted">{{ __('catalogue.prod_type_final') }}</small>
</div>
@else
<div class="field">
    <label>{{ __('catalogue.prod_type') }}</label>
    <p class="muted">{{ ($product->product_type ?? 'simple') === 'variant' ? __('catalogue.prod_variant') : __('catalogue.prod_simple') }} — {{ __('catalogue.prod_type_locked') }}</p>
</div>
@endif

<div class="field">
    <label for="name">{{ __('catalogue.prod_name') }} *</label>
    <input id="name" name="name" type="text" maxlength="180" value="{{ old('name', $product->name) }}" required>
    @error('name') <div class="error">{{ $message }}</div> @enderror
</div>

@php($contentTranslations = old('translations', $product->translations ?? []))
<fieldset class="card" style="margin-bottom:16px">
    <legend>{{ __('catalogue.product_translations') }}</legend>
    <p class="muted">{{ __('catalogue.source_language_note') }}</p>
    <div class="field">
        <label for="translations_ar_name">{{ __('catalogue.arabic_name') }}</label>
        <input id="translations_ar_name" name="translations[ar][name]" maxlength="180" value="{{ data_get($contentTranslations, 'ar.name') }}">
    </div>
    <div class="field">
        <label for="translations_ar_description">{{ __('catalogue.arabic_description') }}</label>
        <textarea id="translations_ar_description" name="translations[ar][description]">{{ data_get($contentTranslations, 'ar.description') }}</textarea>
    </div>
    <div class="field">
        <label for="translations_en_name">{{ __('catalogue.english_name') }}</label>
        <input id="translations_en_name" name="translations[en][name]" maxlength="180" value="{{ data_get($contentTranslations, 'en.name') }}">
    </div>
    <div class="field">
        <label for="translations_en_description">{{ __('catalogue.english_description') }}</label>
        <textarea id="translations_en_description" name="translations[en][description]">{{ data_get($contentTranslations, 'en.description') }}</textarea>
    </div>
</fieldset>

<div id="simple-fields" @if($selectedType === 'variant') hidden @endif>
    @if(!$product->exists || $selectedType === 'simple')
    <div class="field">
        <label for="price">{{ __('catalogue.prod_price') }} *</label>
        <input id="price" name="price" type="number" min="0.01" step="0.01" value="{{ old('price', $product->price) }}">
        @error('price') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="unit_id">{{ __('catalogue.prod_unit') }} *</label>
        <select id="unit_id" name="unit_id">
            <option value="">{{ __('catalogue.prod_select_unit') }}</option>
            @foreach($productUnits as $unit)
                <option value="{{ $unit->getKey() }}" @selected((string) old('unit_id', $product->unit_id) === (string) $unit->getKey())>{{ $unit->localized_label }}</option>
            @endforeach
        </select>
        @error('unit_id') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="reference_value">{{ __('catalogue.prod_reference') }} *</label>
        <input id="reference_value" name="reference_value" type="number" min="1" max="999999999" step="1" value="{{ old('reference_value', $product->reference_value !== null ? rtrim(rtrim((string) $product->reference_value, '0'), '.') : '') }}" required>
        <small class="muted">{{ __('catalogue.prod_reference_integer_note') }}</small>
        <small class="muted">{{ __('catalogue.prod_reference_lock_note') }}</small>
        @error('reference_value') <div class="error">{{ $message }}</div> @enderror
    </div>
    @endif
</div>

<div id="variant-fields" @if($selectedType !== 'variant') hidden @endif>
    <p class="muted">{{ __('catalogue.prod_parent_variant_note') }}</p>
    @if(!$product->exists)
    <div id="variant-rows">
        @foreach($variantRows as $index => $variant)
            <fieldset class="card variant-row" style="margin-bottom:12px">
                <legend>{{ __('catalogue.prod_variant_column') }} <span class="variant-number">{{ $index + 1 }}</span></legend>
                <div class="field">
                    <label>{{ __('catalogue.prod_variant_label') }} *</label>
                    <input name="variants[{{ $index }}][name]" value="{{ $variant['name'] ?? '' }}" maxlength="180">
                </div>
                <div class="field">
                    <label>{{ __('catalogue.prod_price_short') }} (MAD) *</label>
                    <input type="number" min="0.01" step="0.01" name="variants[{{ $index }}][price]" value="{{ $variant['price'] ?? '' }}">
                </div>
                <div class="field">
                    <label>{{ __('catalogue.prod_stock_unit') }} *</label>
                    <select name="variants[{{ $index }}][unit_id]">
                        <option value="">{{ __('catalogue.prod_select_unit') }}</option>
                        @foreach($productUnits as $unit)
                            <option value="{{ $unit->getKey() }}" @selected((string) ($variant['unit_id'] ?? '') === (string) $unit->getKey())>{{ $unit->localized_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('catalogue.prod_reference') }} *</label>
                    <input type="number" min="1" max="999999999" step="1" name="variants[{{ $index }}][reference_value]" value="{{ $variant['reference_value'] ?? '' }}" required>
                    @error('variants.'.$index.'.reference_value') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label>{{ __('catalogue.variant_sku') }}</label>
                    <input name="variants[{{ $index }}][sku]" maxlength="100" value="{{ $variant['sku'] ?? '' }}">
                </div>
                @if(!$product->exists)
                    <button type="button" class="button button-secondary remove-variant">{{ __('catalogue.prod_remove_variant') }}</button>
                @endif
            </fieldset>
        @endforeach
    </div>
        <button type="button" class="button button-secondary" id="add-variant">{{ __('catalogue.prod_add_variant') }}</button>
    @else
        <p class="muted">{{ __('catalogue.prod_variant_manage') }}</p>
    @endif
    @error('variants') <div class="error">{{ $message }}</div> @enderror
    @foreach($errors->getMessages() as $key => $messages)
        @if(str_starts_with($key, 'variants.'))
            <div class="error">{{ implode(' ', $messages) }}</div>
        @endif
    @endforeach
</div>

<div class="field">
    <label for="description">{{ __('catalogue.prod_description') }}</label>
    <textarea id="description" name="description">{{ old('description', $product->description) }}</textarea>
    @error('description') <div class="error">{{ $message }}</div> @enderror
</div>

<fieldset class="card" style="margin-bottom:16px">
    <legend>{{ __('catalogue.prod_assignments') }}</legend>
<div class="field">
    <label for="category_ids">{{ __('catalogue.prod_categories') }} *</label>
    <select id="category_ids" name="category_ids[]" multiple required>
        @foreach($categories as $category)
            <option value="{{ $category->getKey() }}" @selected(in_array((string) $category->getKey(), $selectedCategories, true))>{{ $category->isGlobal() ? __('catalogue.cat_global').' — ' : __('catalogue.cat_local').' — ' }}{{ $category->localized_name }}</option>
        @endforeach
    </select>
    <small class="muted">{{ __('catalogue.prod_select_multiple') }} — {{ __('catalogue.prod_categories_required') }}</small>
    @error('category_ids') <div class="error">{{ $message }}</div> @enderror
    @error('category_ids.*') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="catalog_ids">{{ __('catalogue.prod_catalogues') }}</label>
    <select id="catalog_ids" name="catalog_ids[]" multiple>
        @foreach($catalogs as $catalog)
            <option value="{{ $catalog->getKey() }}" @selected(in_array((string) $catalog->getKey(), $selectedCatalogs, true))>{{ $catalog->name }}</option>
        @endforeach
    </select>
    @error('catalog_ids') <div class="error">{{ $message }}</div> @enderror
    @error('catalog_ids.*') <div class="error">{{ $message }}</div> @enderror
</div>
</fieldset>

<div class="field">
    <input type="hidden" name="is_active" value="0">
    <div class="check">
        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))>
        <label for="is_active">{{ __('catalogue.prod_active') }}</label>
    </div>
    @error('is_active') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.products.index', ['cooperative' => $cooperative->getKey()]) }}">{{ __('catalogue.prod_cancel') }}</a>
</div>

@if(!$product->exists)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const simple = document.getElementById('simple-fields');
    const variants = document.getElementById('variant-fields');
    const rows = document.getElementById('variant-rows');
    const categories = document.getElementById('category_ids');
    const syncMode = () => {
        const isVariant = document.getElementById('type_variant').checked;
        simple.hidden = isVariant;
        variants.hidden = !isVariant;
        simple.querySelectorAll('input,select').forEach((el) => {
            el.required = !isVariant && el.name !== '';
            el.disabled = isVariant;
        });
        variants.querySelectorAll('input,select').forEach((el) => {
            el.required = isVariant && !el.name.endsWith('[sku]');
            el.disabled = !isVariant;
        });
        categories.required = true;
    };
    document.querySelectorAll('input[name="product_type"]').forEach((el) => el.addEventListener('change', syncMode));
    let nextIndex = rows.querySelectorAll('.variant-row').length;
    document.getElementById('add-variant').addEventListener('click', () => {
        const template = rows.querySelector('.variant-row').cloneNode(true);
        template.querySelectorAll('input').forEach((el) => {
            el.value = '';
            el.name = el.name.replace(/variants\[\d+\]/, 'variants[' + nextIndex + ']');
        });
        template.querySelectorAll('select').forEach((el) => {
            el.selectedIndex = 0;
            el.name = el.name.replace(/variants\[\d+\]/, 'variants[' + nextIndex + ']');
        });
        template.querySelector('.variant-number').textContent = nextIndex + 1;
        rows.appendChild(template);
        nextIndex++;
    });
    rows.addEventListener('click', (event) => {
        if (event.target.classList.contains('remove-variant') && rows.querySelectorAll('.variant-row').length > 1) {
            event.target.closest('.variant-row').remove();
        }
    });
    syncMode();
});
</script>
@endif
