@php
    $isCooperativeAdmin = auth()->user()->hasRole('cooperative_admin');
    $isCreating = ! $cooperative->exists;
    $address = $cooperative->address;
@endphp
<div class="form-grid">
    @if($cooperative->exists && auth()->user()->hasRole('super_admin_root'))
        <label>Statut de la coopérative
            <select name="status" required>
                @foreach(\App\Domains\Cooperatives\Enums\CooperativeStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $cooperative->status?->value) === $status->value)>{{ ucfirst($status->value) }}</option>
                @endforeach
            </select>
        </label>
    @endif
    @unless($isCooperativeAdmin)
        <label>Nom <input name="name" required maxlength="255" value="{{ old('name', $cooperative->name) }}"></label>
        <label>RIB <input name="rib" required maxlength="255" value="{{ old('rib', $cooperative->rib) }}"></label>
        <label>Identifiant fiscal <input name="tax_id" maxlength="255" value="{{ old('tax_id', $cooperative->tax_id) }}"></label>
        <label>RC <input name="rc" maxlength="255" value="{{ old('rc', $cooperative->rc) }}"></label>
        <label>ICE <input name="ice" required maxlength="255" value="{{ old('ice', $cooperative->ice) }}"></label>
    @endunless
    <label>Téléphone <input name="phone" required maxlength="255" value="{{ old('phone', $cooperative->phone) }}"></label>
    <label>Email <input type="email" name="email" required maxlength="255" value="{{ old('email', $cooperative->email) }}"></label>
    @if($isCreating)
        <fieldset class="form-fieldset">
            <legend>{{ __('catalogue.coop_address') }}</legend>
            <label>Numéro <input name="number" maxlength="50" value="{{ old('number') }}"></label>
            <label>Rue / adresse <input name="street" required maxlength="255" value="{{ old('street') }}"></label>
            <label>Appartement / étage <input name="floor" maxlength="50" value="{{ old('floor') }}"></label>
            <label>Ville <input name="city" required maxlength="120" value="{{ old('city') }}"></label>
            <label>Région
                <select name="region">
                    <option value="">{{ __('catalogue.coop_select_region') }}</option>
                    @foreach($regions as $region)
                        <option value="{{ $region }}" @selected(old('region') === $region)>{{ $region }}</option>
                    @endforeach
                </select>
            </label>
            <label>Code postal <input name="postal_code" maxlength="20" value="{{ old('postal_code') }}"></label>
            <p>Pays : Maroc</p>
        </fieldset>
    @else
        <fieldset class="form-fieldset">
            <legend>{{ __('catalogue.coop_address') }}</legend>
            <label>Numéro <input name="number" maxlength="50" value="{{ old('number', $address?->number) }}"></label>
            <label>Rue / adresse <input name="street" required maxlength="255" value="{{ old('street', $address?->street) }}"></label>
            <label>Appartement / étage <input name="floor" maxlength="50" value="{{ old('floor', $address?->floor) }}"></label>
            <label>Ville <input name="city" required maxlength="120" value="{{ old('city', $address?->city) }}"></label>
            <label>Région
                <select name="region">
                    <option value="">{{ __('catalogue.coop_select_region') }}</option>
                    @foreach($regions as $region)
                        <option value="{{ $region }}" @selected(old('region', $address?->region) === $region)>{{ $region }}</option>
                    @endforeach
                </select>
            </label>
            <label>Code postal <input name="postal_code" maxlength="20" value="{{ old('postal_code', $address?->postal_code) }}"></label>
            <p>Pays : Maroc</p>
        </fieldset>
    @endif
</div>
@foreach($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
<div class="actions"><button class="button" type="submit">{{ $submitLabel }}</button><a class="button button-secondary" href="{{ $cooperative->exists ? route('root.backoffice.cooperatives.show', $cooperative) : route('root.backoffice.cooperatives.index') }}">Annuler</a></div>
