@php
    $regionTranslationKeys = [
        'Tanger-Tétouan-Al Hoceïma' => 'region_tanger_tetouan_al_hoceima',
        "L'Oriental" => 'region_oriental',
        'Fès-Meknès' => 'region_fes_meknes',
        'Rabat-Salé-Kénitra' => 'region_rabat_sale_kenitra',
        'Béni Mellal-Khénifra' => 'region_beni_mellal_khenifra',
        'Casablanca-Settat' => 'region_casablanca_settat',
        'Marrakech-Safi' => 'region_marrakech_safi',
        'Drâa-Tafilalet' => 'region_draa_tafilalet',
        'Souss-Massa' => 'region_souss_massa',
        'Guelmim-Oued Noun' => 'region_guelmim_oued_noun',
        'Laâyoune-Sakia El Hamra' => 'region_laayoune_sakia_el_hamra',
        'Dakhla-Oued Ed-Dahab' => 'region_dakhla_oued_ed_dahab',
    ];
    $isCooperativeAdmin = auth()->user()->hasRole('cooperative_admin');
    $isCreating = ! $cooperative->exists;
    $address = $cooperative->address;
    $contentTranslations = old('translations', $cooperative->translations ?? []);
@endphp

<div class="cooperative-edit">
    @unless($isCooperativeAdmin)
        <section class="cooperative-edit-section" aria-labelledby="cooperative-edit-identity">
            <div class="cooperative-edit-section-heading">
                <div>
                    <h2 id="cooperative-edit-identity">{{ __('catalogue.coop_identity') }}</h2>
                    <p>{{ __('catalogue.coop_identity_note') }}</p>
                </div>
            </div>
            <div class="cooperative-edit-table-wrap">
                <table class="cooperative-edit-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="cooperative-name">{{ __('catalogue.coop_name') }}</label></th>
                            <td><input id="cooperative-name" name="name" required maxlength="255" value="{{ old('name', $cooperative->name) }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-name-ar">{{ __('catalogue.coop_name_ar') }}</label></th>
                            <td><input id="cooperative-name-ar" name="translations[ar][name]" maxlength="255" value="{{ data_get($contentTranslations, 'ar.name') }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-name-en">{{ __('catalogue.coop_name_en') }}</label></th>
                            <td><input id="cooperative-name-en" name="translations[en][name]" maxlength="255" value="{{ data_get($contentTranslations, 'en.name') }}"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="cooperative-edit-hint">{{ __('catalogue.cooperative_name_fallback') }}</p>
        </section>

        <section class="cooperative-edit-section" aria-labelledby="cooperative-edit-legal">
            <div class="cooperative-edit-section-heading">
                <div>
                    <h2 id="cooperative-edit-legal">{{ __('catalogue.coop_legal') }}</h2>
                    <p>{{ __('catalogue.coop_legal_note') }}</p>
                </div>
            </div>
            <div class="cooperative-edit-table-wrap">
                <table class="cooperative-edit-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="cooperative-rib">RIB</label></th>
                            <td><input id="cooperative-rib" name="rib" required maxlength="255" value="{{ old('rib', $cooperative->rib) }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-tax-id">{{ __('catalogue.coop_tax_id') }}</label></th>
                            <td><input id="cooperative-tax-id" name="tax_id" maxlength="255" value="{{ old('tax_id', $cooperative->tax_id) }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-rc">{{ __('catalogue.coop_rc') }}</label></th>
                            <td><input id="cooperative-rc" name="rc" maxlength="255" value="{{ old('rc', $cooperative->rc) }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-ice">{{ __('catalogue.coop_ice') }}</label></th>
                            <td><input id="cooperative-ice" name="ice" required maxlength="255" value="{{ old('ice', $cooperative->ice) }}"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endunless

    <section class="cooperative-edit-section" aria-labelledby="cooperative-public-intro">
        <div class="cooperative-edit-section-heading">
            <div>
                <h2 id="cooperative-public-intro">{{ __('storefront.coop_about_heading') }}</h2>
                <p>{{ __('storefront.coop_intro_help') }}</p>
            </div>
        </div>
        <div class="cooperative-edit-table-wrap">
            <table class="cooperative-edit-table">
                <tbody>
                    <tr><th scope="row"><label for="cooperative-intro-fr">{{ __('storefront.intro_fr') }}</label></th><td><textarea id="cooperative-intro-fr" name="translations[fr][introduction]" maxlength="2000">{{ old('translations.fr.introduction', data_get($contentTranslations, 'fr.introduction')) }}</textarea></td></tr>
                    <tr><th scope="row"><label for="cooperative-intro-ar">{{ __('storefront.intro_ar') }}</label></th><td><textarea id="cooperative-intro-ar" name="translations[ar][introduction]" maxlength="2000">{{ old('translations.ar.introduction', data_get($contentTranslations, 'ar.introduction')) }}</textarea></td></tr>
                    <tr><th scope="row"><label for="cooperative-intro-en">{{ __('storefront.intro_en') }}</label></th><td><textarea id="cooperative-intro-en" name="translations[en][introduction]" maxlength="2000">{{ old('translations.en.introduction', data_get($contentTranslations, 'en.introduction')) }}</textarea></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="cooperative-edit-section" aria-labelledby="cooperative-edit-contact">
        <div class="cooperative-edit-section-heading">
            <div>
                <h2 id="cooperative-edit-contact">{{ __('catalogue.coop_contact') }}</h2>
                <p>{{ __('catalogue.coop_contact_note') }}</p>
            </div>
        </div>
        <div class="cooperative-edit-table-wrap">
            <table class="cooperative-edit-table">
                <tbody>
                    <tr>
                        <th scope="row"><label for="cooperative-phone">{{ __('catalogue.coop_phone') }}</label></th>
                        <td><input id="cooperative-phone" type="tel" name="phone" required maxlength="255" value="{{ old('phone', $cooperative->phone) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-email">{{ __('catalogue.coop_email') }}</label></th>
                        <td><input id="cooperative-email" type="email" name="email" required maxlength="255" value="{{ old('email', $cooperative->email) }}"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="cooperative-edit-section" aria-labelledby="cooperative-edit-address">
        <div class="cooperative-edit-section-heading">
            <div>
                <h2 id="cooperative-edit-address">{{ __('catalogue.coop_address') }}</h2>
                <p>{{ __('catalogue.coop_address_note') }}</p>
            </div>
        </div>
        <div class="cooperative-edit-table-wrap">
            <table class="cooperative-edit-table">
                <tbody>
                    <tr>
                        <th scope="row"><label for="cooperative-number">{{ __('catalogue.coop_number') }}</label></th>
                        <td><input id="cooperative-number" name="number" maxlength="50" value="{{ old('number', $address?->number) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-street">{{ __('catalogue.coop_street') }}</label></th>
                        <td><input id="cooperative-street" name="street" required maxlength="255" value="{{ old('street', $address?->street) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-floor">{{ __('catalogue.coop_floor') }}</label></th>
                        <td><input id="cooperative-floor" name="floor" maxlength="50" value="{{ old('floor', $address?->floor) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-city">{{ __('catalogue.coop_city') }}</label></th>
                        <td><input id="cooperative-city" name="city" required maxlength="120" value="{{ old('city', $address?->city) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-region">{{ __('catalogue.coop_region') }}</label></th>
                        <td>
                            <select id="cooperative-region" name="region">
                                <option value="">{{ __('catalogue.coop_select_region') }}</option>
                                @foreach($regions as $region)
                                    <option value="{{ $region }}" @selected(old('region', $address?->region) === $region)>{{ __((isset($regionTranslationKeys[$region]) ? 'catalogue.'.$regionTranslationKeys[$region] : 'catalogue.coop_select_region')) }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-postal-code">{{ __('catalogue.coop_postal') }}</label></th>
                        <td><input id="cooperative-postal-code" name="postal_code" maxlength="20" value="{{ old('postal_code', $address?->postal_code) }}"></td>
                    </tr>
                    <tr>
                        <td colspan="2"><span class="cooperative-edit-country">{{ __('catalogue.coop_country') }} : {{ __('catalogue.coop_morocco') }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

@foreach($errors->all() as $error)
    <p class="error" role="alert">{{ $error }}</p>
@endforeach

<div class="actions cooperative-edit-actions">
    <button class="button" type="submit">{{ $submitLabel }}</button>
    <a class="button button-secondary" href="{{ $cooperative->exists ? route('backoffice.cooperatives.show', $cooperative) : route('backoffice.cooperatives.index') }}">{{ __('catalogue.coop_cancel') }}</a>
</div>

<style>
    .cooperative-edit { display:grid; gap:20px; }
    .cooperative-edit-section { min-width:0; overflow:hidden; border:1px solid #e1eae6; border-radius:13px; background:#fff; }
    .cooperative-edit-section-heading { padding:17px 20px; background:#f2f7f4; border-bottom:1px solid #e1eae6; }
    .cooperative-edit-section-heading h2 { margin:0; color:#174638; font-size:16px; }
    .cooperative-edit-section-heading p { margin:5px 0 0; color:#718078; font-size:13px; }
    .cooperative-edit-table-wrap { width:100%; overflow-x:auto; }
    .cooperative-edit-table { width:100%; border-collapse:collapse; }
    .cooperative-edit-table th,.cooperative-edit-table td { padding:12px 18px; border-bottom:1px solid #edf1ee; vertical-align:middle; text-align:left; }
    .cooperative-edit-table tr:last-child th,.cooperative-edit-table tr:last-child td { border-bottom:0; }
    .cooperative-edit-table th { width:32%; background:#fbfdfb; color:#43594d; font-size:13px; font-weight:700; }
    .cooperative-edit-table th label { margin:0; font-size:13px; }
    .cooperative-edit-table td { min-width:0; }
    .cooperative-edit-table input,.cooperative-edit-table select { width:100%; min-height:42px; border:1px solid #d8e2dc; border-radius:8px; padding:9px 11px; background:#fff; color:#1b3027; font:inherit; }
    .cooperative-edit-table input:focus,.cooperative-edit-table select:focus { outline:3px solid rgba(35,112,77,.13); border-color:#39845f; }
    .cooperative-edit-hint { margin:10px 20px 15px; color:#718078; font-size:12px; }
    .cooperative-edit-country { display:inline-flex; padding:6px 11px; border-radius:7px; background:#edf4ef; color:#24543b; font-weight:700; font-size:13px; }
    .cooperative-edit-actions { margin-top:20px; }
    @media(max-width:640px) {
        .cooperative-edit-section-heading { padding:14px; }
        .cooperative-edit-table,.cooperative-edit-table tbody,.cooperative-edit-table tr,.cooperative-edit-table th,.cooperative-edit-table td { display:block; width:100%; }
        .cooperative-edit-table tr { padding:9px 12px; border-bottom:1px solid #edf1ee; }
        .cooperative-edit-table tr:last-child { border-bottom:0; }
        .cooperative-edit-table th,.cooperative-edit-table td { padding:4px 0; border:0; background:transparent; }
        .cooperative-edit-table th { font-size:12px; }
        .cooperative-edit-table th label { font-size:12px; }
        .cooperative-edit-table td { min-width:0; }
    }
</style>
