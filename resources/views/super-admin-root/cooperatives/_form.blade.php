@php
    $regionTranslationKeys = ['Tanger-Tétouan-Al Hoceïma' => 'region_tanger_tetouan_al_hoceima', "L'Oriental" => 'region_oriental', 'Fès-Meknès' => 'region_fes_meknes', 'Rabat-Salé-Kénitra' => 'region_rabat_sale_kenitra', 'Béni Mellal-Khénifra' => 'region_beni_mellal_khenifra', 'Casablanca-Settat' => 'region_casablanca_settat', 'Marrakech-Safi' => 'region_marrakech_safi', 'Drâa-Tafilalet' => 'region_draa_tafilalet', 'Souss-Massa' => 'region_souss_massa', 'Guelmim-Oued Noun' => 'region_guelmim_oued_noun', 'Laâyoune-Sakia El Hamra' => 'region_laayoune_sakia_el_hamra', 'Dakhla-Oued Ed-Dahab' => 'region_dakhla_oued_ed_dahab'];
    $isCooperativeAdmin = auth()->user()->hasRole('cooperative_admin');
    $isCreating = ! $cooperative->exists;
    $address = $cooperative->address;
    $contentTranslations = old('translations', $cooperative->translations ?? []);
@endphp
<div class="form-grid">
    @if($cooperative->exists && auth()->user()->hasRole('super_admin_root'))
        <label>{{ __('catalogue.coop_status_label') }}
            <select name="status" required>
                @foreach(\App\Domains\Cooperatives\Enums\CooperativeStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $cooperative->status?->value) === $status->value)>{{ __('catalogue.coop_'.$status->value) }}</option>
                @endforeach
            </select>
        </label>
    @endif
    @unless($isCooperativeAdmin)
        <label>{{ __('catalogue.coop_name') }} <input name="name" required maxlength="255" value="{{ old('name', $cooperative->name) }}"></label>
        <label>RIB <input name="rib" required maxlength="255" value="{{ old('rib', $cooperative->rib) }}"></label>
        <label>{{ __('catalogue.coop_tax_id') }} <input name="tax_id" maxlength="255" value="{{ old('tax_id', $cooperative->tax_id) }}"></label>
        <label>{{ __('catalogue.coop_rc') }} <input name="rc" maxlength="255" value="{{ old('rc', $cooperative->rc) }}"></label>
        <label>{{ __('catalogue.coop_ice') }} <input name="ice" required maxlength="255" value="{{ old('ice', $cooperative->ice) }}"></label>
    @endunless
    <fieldset class="form-fieldset">
        <legend>{{ __('storefront.coop_about_heading') }}</legend>
        <p>{{ __('storefront.coop_intro_help') }}</p>
        <label>{{ __('storefront.intro_fr') }} <textarea name="translations[fr][introduction]" maxlength="2000">{{ old('translations.fr.introduction', data_get($contentTranslations, 'fr.introduction')) }}</textarea></label>
        <label>{{ __('storefront.intro_ar') }} <textarea name="translations[ar][introduction]" maxlength="2000">{{ old('translations.ar.introduction', data_get($contentTranslations, 'ar.introduction')) }}</textarea></label>
        <label>{{ __('storefront.intro_en') }} <textarea name="translations[en][introduction]" maxlength="2000">{{ old('translations.en.introduction', data_get($contentTranslations, 'en.introduction')) }}</textarea></label>
    </fieldset>
    <label>{{ __('catalogue.coop_phone') }} <input name="phone" required maxlength="255" value="{{ old('phone', $cooperative->phone) }}"></label>
    <label>{{ __('catalogue.coop_email') }} <input type="email" name="email" required maxlength="255" value="{{ old('email', $cooperative->email) }}"></label>
    @if($isCreating)
        <fieldset class="form-fieldset">
            <legend>{{ __('catalogue.coop_address') }}</legend>
            <label>{{ __('catalogue.coop_number') }} <input name="number" maxlength="50" value="{{ old('number') }}"></label>
            <label>{{ __('catalogue.coop_street') }} <input name="street" required maxlength="255" value="{{ old('street') }}"></label>
            <label>{{ __('catalogue.coop_floor') }} <input name="floor" maxlength="50" value="{{ old('floor') }}"></label>
            <label>{{ __('catalogue.coop_city') }} <input name="city" required maxlength="120" value="{{ old('city') }}"></label>
            <label>{{ __('catalogue.coop_region') }}
                <select name="region">
                    <option value="">{{ __('catalogue.coop_select_region') }}</option>
                    @foreach($regions as $region)
                        <option value="{{ $region }}" @selected(old('region') === $region)>{{ __('catalogue.'.$regionTranslationKeys[$region]) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('catalogue.coop_postal') }} <input name="postal_code" maxlength="20" value="{{ old('postal_code') }}"></label>
            <p>{{ __('catalogue.coop_country') }} : {{ __('catalogue.coop_morocco') }}</p>
        </fieldset>
    @else
        <fieldset class="form-fieldset">
            <legend>{{ __('catalogue.coop_address') }}</legend>
            <label>{{ __('catalogue.coop_number') }} <input name="number" maxlength="50" value="{{ old('number', $address?->number) }}"></label>
            <label>{{ __('catalogue.coop_street') }} <input name="street" required maxlength="255" value="{{ old('street', $address?->street) }}"></label>
            <label>{{ __('catalogue.coop_floor') }} <input name="floor" maxlength="50" value="{{ old('floor', $address?->floor) }}"></label>
            <label>{{ __('catalogue.coop_city') }} <input name="city" required maxlength="120" value="{{ old('city', $address?->city) }}"></label>
            <label>{{ __('catalogue.coop_region') }}
                <select name="region">
                    <option value="">{{ __('catalogue.coop_select_region') }}</option>
                    @foreach($regions as $region)
                        <option value="{{ $region }}" @selected(old('region', $address?->region) === $region)>{{ __('catalogue.'.$regionTranslationKeys[$region]) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('catalogue.coop_postal') }} <input name="postal_code" maxlength="20" value="{{ old('postal_code', $address?->postal_code) }}"></label>
            <p>{{ __('catalogue.coop_country') }} : {{ __('catalogue.coop_morocco') }}</p>
        </fieldset>
    @endif
</div>
@foreach($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
<div class="actions"><button class="button" type="submit">{{ $submitLabel }}</button><a class="button button-secondary" href="{{ $cooperative->exists ? route('root.backoffice.cooperatives.show', $cooperative) : route('root.backoffice.cooperatives.index') }}">{{ __('catalogue.coop_cancel') }}</a></div>
