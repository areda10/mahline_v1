@php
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
                    <h2 id="cooperative-edit-identity">Identité de la coopérative</h2>
                    <p>Nom officiel et appellations multilingues</p>
                </div>
            </div>
            <div class="cooperative-edit-table-wrap">
                <table class="cooperative-edit-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="cooperative-name">Nom de la coopérative</label></th>
                            <td><input id="cooperative-name" name="name" required maxlength="255" value="{{ old('name', $cooperative->name) }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-name-ar">Nom en arabe</label></th>
                            <td><input id="cooperative-name-ar" name="translations[ar][name]" maxlength="255" value="{{ data_get($contentTranslations, 'ar.name') }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-name-en">Nom en anglais</label></th>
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
                    <h2 id="cooperative-edit-legal">Informations juridiques et fiscales</h2>
                    <p>Identifiants administratifs de la coopérative</p>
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
                            <th scope="row"><label for="cooperative-tax-id">Identifiant fiscal</label></th>
                            <td><input id="cooperative-tax-id" name="tax_id" maxlength="255" value="{{ old('tax_id', $cooperative->tax_id) }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-rc">Registre de commerce (RC)</label></th>
                            <td><input id="cooperative-rc" name="rc" maxlength="255" value="{{ old('rc', $cooperative->rc) }}"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cooperative-ice">Identifiant commun de l’entreprise (ICE)</label></th>
                            <td><input id="cooperative-ice" name="ice" required maxlength="255" value="{{ old('ice', $cooperative->ice) }}"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endunless

    <section class="cooperative-edit-section" aria-labelledby="cooperative-edit-contact">
        <div class="cooperative-edit-section-heading">
            <div>
                <h2 id="cooperative-edit-contact">Coordonnées</h2>
                <p>Informations pour contacter la coopérative</p>
            </div>
        </div>
        <div class="cooperative-edit-table-wrap">
            <table class="cooperative-edit-table">
                <tbody>
                    <tr>
                        <th scope="row"><label for="cooperative-phone">Téléphone</label></th>
                        <td><input id="cooperative-phone" type="tel" name="phone" required maxlength="255" value="{{ old('phone', $cooperative->phone) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-email">Adresse e-mail</label></th>
                        <td><input id="cooperative-email" type="email" name="email" required maxlength="255" value="{{ old('email', $cooperative->email) }}"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="cooperative-edit-section" aria-labelledby="cooperative-edit-address">
        <div class="cooperative-edit-section-heading">
            <div>
                <h2 id="cooperative-edit-address">Adresse de la coopérative</h2>
                <p>Adresse physique et localisation au Maroc</p>
            </div>
        </div>
        <div class="cooperative-edit-table-wrap">
            <table class="cooperative-edit-table">
                <tbody>
                    <tr>
                        <th scope="row"><label for="cooperative-number">Numéro</label></th>
                        <td><input id="cooperative-number" name="number" maxlength="50" value="{{ old('number', $address?->number) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-street">Rue / adresse</label></th>
                        <td><input id="cooperative-street" name="street" required maxlength="255" value="{{ old('street', $address?->street) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-floor">Appartement / étage</label></th>
                        <td><input id="cooperative-floor" name="floor" maxlength="50" value="{{ old('floor', $address?->floor) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-city">Ville</label></th>
                        <td><input id="cooperative-city" name="city" required maxlength="120" value="{{ old('city', $address?->city) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-region">Région</label></th>
                        <td>
                            <select id="cooperative-region" name="region">
                                <option value="">Sélectionner une région</option>
                                @foreach($regions as $region)
                                    <option value="{{ $region }}" @selected(old('region', $address?->region) === $region)>{{ $region }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cooperative-postal-code">Code postal</label></th>
                        <td><input id="cooperative-postal-code" name="postal_code" maxlength="20" value="{{ old('postal_code', $address?->postal_code) }}"></td>
                    </tr>
                    <tr>
                        <th scope="row">Pays</th>
                        <td><span class="cooperative-edit-country">Pays : Maroc</span></td>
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
    <a class="button button-secondary" href="{{ $cooperative->exists ? route('backoffice.cooperatives.show', $cooperative) : route('backoffice.cooperatives.index') }}">Annuler</a>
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
