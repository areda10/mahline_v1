<div class="field">
    <label for="name">{{ __('catalogue.variant_label') }}</label>
    <input id="name" name="name" type="text" maxlength="180" required value="{{ old('name', $variant->label) }}">
    @error('name') <div class="error">{{ $message }}</div> @enderror
</div>
<div class="field">
    <label for="price">{{ __('catalogue.variant_price') }}</label>
    <input id="price" name="price" type="number" min="0.01" step="0.01" required value="{{ old('price', $variant->price) }}">
    @error('price') <div class="error">{{ $message }}</div> @enderror
</div>
<div class="field">
    <label for="unit_id">{{ __('catalogue.variant_unit') }}</label>
    <select id="unit_id" name="unit_id" required>
        <option value="">{{ __('catalogue.prod_select_unit') }}</option>
        @foreach($productUnits as $unit)
            <option value="{{ $unit->getKey() }}" @selected((string) old('unit_id', $variant->unit_id) === (string) $unit->getKey())>{{ $unit->localized_label }}{{ !$unit->is_active ? __('catalogue.variant_inactive_preserved') : '' }}</option>
        @endforeach
    </select>
    @error('unit_id') <div class="error">{{ $message }}</div> @enderror
</div>
<div class="field">
    <label for="reference_value">{{ __('catalogue.variant_reference') }}</label>
    <input id="reference_value" name="reference_value" type="number" min="1" max="999999999" step="1" required value="{{ old('reference_value', $variant->reference_value !== null ? rtrim(rtrim((string) $variant->reference_value, '0'), '.') : '') }}">
    <small class="muted">{{ __('catalogue.variant_reference_help') }}</small>
    @error('reference_value') <div class="error">{{ $message }}</div> @enderror
</div>
<div class="field">
    <small class="muted">{{ __('catalogue.variant_unit_change') }}</small>
</div>
<div class="field">
    <label for="sku">{{ __('catalogue.variant_sku') }}</label>
    <input id="sku" name="sku" type="text" maxlength="100" value="{{ old('sku', $variant->sku) }}">
    @error('sku') <div class="error">{{ $message }}</div> @enderror
</div>
<div class="field">
    <input type="hidden" name="is_active" value="0">
    <div class="check">
        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $variant->exists ? $variant->is_active : true))>
        <label for="is_active">{{ __('catalogue.variant_active') }}</label>
    </div>
    @error('is_active') <div class="error">{{ $message }}</div> @enderror
</div>
<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button button-secondary" href="{{ route('backoffice.products.show', ['cooperative' => $cooperative->getKey(), 'product' => $product->getKey()]) }}">{{ __('catalogue.variant_cancel') }}</a>
</div>
