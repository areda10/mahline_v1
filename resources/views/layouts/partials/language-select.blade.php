@php
    $languageSelectId = $id ?? 'mahline-language';
    $languageLabelKey = $labelKey ?? 'navigation.language';
    $languageNames = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];
@endphp
<style>
    .mahline-language-form{display:inline-flex;align-items:center;margin:0}
    .mahline-language-select{width:auto!important;min-width:112px!important;max-width:160px!important;min-height:40px!important;padding:7px 28px 7px 10px;border:1px solid #cbd8d1;border-radius:8px;background:#fff;color:#24483b;font:inherit;font-size:14px;cursor:pointer}
    .mahline-language-select--dark{border-color:rgba(255,255,255,.55);background:#153d34;color:#fff}
    .mahline-language-select:focus-visible{outline:3px solid rgba(201,166,107,.55);outline-offset:2px}
    .mahline-language-sr-only{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}
</style>
@if (!empty($preferenceAction))
    <form method="POST" action="{{ $preferenceAction }}" class="mahline-language-form">
        @csrf
        @method('PATCH')
        <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
        <label class="mahline-language-sr-only" for="{{ $languageSelectId }}">{{ __($languageLabelKey) }}</label>
        <select id="{{ $languageSelectId }}" class="mahline-language-select{{ !empty($dark) ? ' mahline-language-select--dark' : '' }}" name="locale" aria-label="{{ __($languageLabelKey) }}" onchange="this.form.submit()">
            @foreach ($languageNames as $locale => $name)
                <option value="{{ $locale }}" lang="{{ $locale }}" @selected(app()->getLocale() === $locale)>{{ $name }}</option>
            @endforeach
        </select>
    </form>
@else
    <label class="mahline-language-sr-only" for="{{ $languageSelectId }}">{{ __($languageLabelKey) }}</label>
    <select id="{{ $languageSelectId }}" class="mahline-language-select{{ !empty($dark) ? ' mahline-language-select--dark' : '' }}" aria-label="{{ __($languageLabelKey) }}" onchange="if (this.value) { window.location.assign(this.value); }">
        @foreach (($options ?? []) as $locale => $url)
            <option value="{{ $url }}" lang="{{ $locale }}" @selected(app()->getLocale() === $locale)>{{ $languageNames[$locale] ?? $locale }}</option>
        @endforeach
    </select>
@endif
