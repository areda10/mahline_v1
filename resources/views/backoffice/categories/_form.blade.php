<div class="field">
    <label for="name">{{ __('catalogue.cat_name_required') }} *</label>
    <input id="name" name="name" type="text" maxlength="150"
           value="{{ old('name', $category->name) }}" required>
    @error('name') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="slug">{{ __('catalogue.cat_slug_optional') }}</label>
    <input id="slug" name="slug" type="text" maxlength="180"
           value="{{ old('slug', $category->slug) }}">
    @error('slug') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="description">{{ __('catalogue.cat_description') }}</label>
    <textarea id="description" name="description">{{ old('description', $category->description) }}</textarea>
    @error('description') <div class="error">{{ $message }}</div> @enderror
</div>

@php($contentTranslations = old('translations', $category->translations ?? []))
<fieldset class="card" style="margin-bottom:16px">
    <legend>{{ __('catalogue.category_translations') }}</legend>
    <p class="muted">{{ __('catalogue.source_language_note') }}</p>
    <div class="field">
        <label for="translations_ar_name">{{ __('catalogue.arabic_name') }}</label>
        <input id="translations_ar_name" name="translations[ar][name]" maxlength="150" value="{{ data_get($contentTranslations, 'ar.name') }}">
    </div>
    <div class="field">
        <label for="translations_ar_description">{{ __('catalogue.arabic_description') }}</label>
        <textarea id="translations_ar_description" name="translations[ar][description]">{{ data_get($contentTranslations, 'ar.description') }}</textarea>
    </div>
    <div class="field">
        <label for="translations_en_name">{{ __('catalogue.english_name') }}</label>
        <input id="translations_en_name" name="translations[en][name]" maxlength="150" value="{{ data_get($contentTranslations, 'en.name') }}">
    </div>
    <div class="field">
        <label for="translations_en_description">{{ __('catalogue.english_description') }}</label>
        <textarea id="translations_en_description" name="translations[en][description]">{{ data_get($contentTranslations, 'en.description') }}</textarea>
    </div>
</fieldset>

<div class="field">
    <label for="parent_id">{{ __('catalogue.cat_parent_label') }}</label>
    <select id="parent_id" name="parent_id">
        <option value="">{{ __('catalogue.cat_root_none') }}</option>
        @foreach($categories as $parent)
            <option value="{{ $parent->getKey() }}"
                @selected((string) old('parent_id', $category->parent_id) === (string) $parent->getKey())>
                {{ $parent->isGlobal() ? '[Globale] ' : '[Locale] ' }}{{ $parent->localized_name }}
            </option>
        @endforeach
    </select>
    @error('parent_id') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="sort_order">{{ __('catalogue.cat_sort') }}</label>
    <input id="sort_order" name="sort_order" type="number" min="0"
           value="{{ old('sort_order', $category->sort_order ?? 0) }}">
    @error('sort_order') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <input type="hidden" name="is_active" value="0">
    <div class="check">
        <input id="is_active" type="checkbox" name="is_active" value="1"
               @checked(old('is_active', $category->exists ? $category->is_active : true))>
        <label for="is_active">{{ __('catalogue.cat_active_label') }}</label>
    </div>
    @error('is_active') <div class="error">{{ $message }}</div> @enderror
</div>

<div class="actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button button-secondary"
       href="{{ route('backoffice.categories.index', ['cooperative' => $cooperative->getKey()]) }}">
        {{ __('catalogue.cat_cancel') }}
    </a>
</div>