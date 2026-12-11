@extends('layouts.customer')

@section('title', __('customer.profile_title'))

@section('content')
    <section class="card">
        <h1>{{ __('customer.profile_title') }}</h1>
        <p class="muted">{{ __('customer.profile_intro') }}</p>

        <section class="profile-photo" aria-labelledby="profile-photo-heading">
            <h2 id="profile-photo-heading">{{ __('customer.profile_photo') }}</h2>
            <div class="profile-photo-preview">
                @if ($user->profileImage)
                    <img
                        src="{{ route('media.private', $user->profileImage) }}?variant=thumbnail"
                        alt="{{ __('customer.profile_photo') }}"
                        width="120"
                        height="120"
                        loading="lazy"
                    >
                @else
                    <div class="profile-photo-placeholder" aria-label="{{ __('customer.no_profile_photo') }}"> {{ mb_strtoupper(mb_substr($user->first_name ?: 'C', 0, 1)) }} </div>
                @endif
            </div>
            <p class="muted">{{ __('customer.private_image_note') }} {{ __('customer.image_constraints') }}</p>
            <form method="POST" action="{{ route('customer.profile.photo.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-field">
                    <label for="profile_photo">{{ __('customer.choose_photo') }}</label>
                    <input
                        id="profile_photo"
                        name="file"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        required
                    >
                    @error('file')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit">{{ $user->profileImage ? __('customer.replace_photo') : __('customer.add_photo') }}</button>
            </form>
            @if ($user->profileImage)
                <form method="POST" action="{{ route('customer.profile.photo.destroy') }}" onsubmit="return confirm(@json(__('customer.delete_photo_confirm')));">
                    @csrf
                    @method('DELETE')
                    <button class="button-danger" type="submit">{{ __('customer.remove_photo') }}</button>
                </form>
            @endif
        </section>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <strong>{{ __('customer.check_fields') }}</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('customer.profile.update') }}">
            @csrf
            @method('PUT')

            <div class="form-field">
                <label for="first_name">{{ __('customer.first_name') }}</label>
                <input
                    id="first_name"
                    name="first_name"
                    type="text"
                    value="{{ old('first_name', $user->first_name) }}"
                    maxlength="100"
                    autocomplete="given-name"
                    required
                >
                @error('first_name')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="last_name">{{ __('customer.last_name') }}</label>
                <input
                    id="last_name"
                    name="last_name"
                    type="text"
                    value="{{ old('last_name', $user->last_name) }}"
                    maxlength="100"
                    autocomplete="family-name"
                    required
                >
                @error('last_name')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="telephone">{{ __('customer.telephone') }}</label>
                <input
                    id="telephone"
                    name="telephone"
                    type="tel"
                    value="{{ old('telephone', $user->telephone) }}"
                    maxlength="30"
                    autocomplete="tel"
                    required
                >
                @error('telephone')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="email">{{ __('customer.email') }}</label>
                <input id="email" type="email" value="{{ $user->email }}" readonly aria-describedby="email-help">
                <p id="email-help" class="muted">
                    {{ __('customer.email_change_help') }}
                </p>
            </div>

            <p class="muted">{{ __('customer.personal_address_note') }}</p>
            <button type="submit">{{ __('customer.save_personal') }}</button>
        </form>
        <section class="card">
            <h2 id="address-book">{{ __('customer.address_book') }}</h2>
            <p class="muted">{{ __('customer.address_book_intro') }}</p>
            @foreach($addresses as $savedAddress)
                @php($addressFormHasOldInput = (string) old('_address_form_id') === (string) $savedAddress->getKey())
                <article class="address-card">
                    <p>
                        {{ $savedAddress->number ? $savedAddress->number.' ' : '' }}{{ $savedAddress->street }},
                        {{ $savedAddress->city }} — {{ $savedAddress->region ?? __('customer.region_unspecified') }}
                        @if($savedAddress->postal_code) ({{ $savedAddress->postal_code }}) @endif
                    </p>
                    @if($addressFormHasOldInput)
                        <details open>
                    @else
                        <details>
                    @endif
                        <summary>{{ __('customer.edit_address') }}</summary>
                        <form method="POST" action="{{ route('customer.profile.addresses.update', $savedAddress) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_address_form_id" value="{{ $savedAddress->getKey() }}">
                            <div class="form-field">
                                <label for="address_{{ $savedAddress->id }}_number">{{ __('customer.number') }}</label>
                                <input id="address_{{ $savedAddress->id }}_number" name="number" maxlength="50" value="{{ $addressFormHasOldInput ? old('number', $savedAddress->number) : $savedAddress->number }}">
                            </div>
                            <div class="form-field">
                                <label for="address_{{ $savedAddress->id }}_street">{{ __('customer.street') }}</label>
                                <input id="address_{{ $savedAddress->id }}_street" name="street" maxlength="255" required value="{{ $addressFormHasOldInput ? old('street', $savedAddress->street) : $savedAddress->street }}">
                            </div>
                            <div class="form-field">
                                <label for="address_{{ $savedAddress->id }}_floor">{{ __('customer.floor') }}</label>
                                <input id="address_{{ $savedAddress->id }}_floor" name="floor" maxlength="50" value="{{ $addressFormHasOldInput ? old('floor', $savedAddress->floor) : $savedAddress->floor }}">
                            </div>
                            <div class="form-field">
                                <label for="address_{{ $savedAddress->id }}_city">{{ __('customer.city') }}</label>
                                <input id="address_{{ $savedAddress->id }}_city" name="city" maxlength="120" required value="{{ $addressFormHasOldInput ? old('city', $savedAddress->city) : $savedAddress->city }}">
                            </div>
                            <div class="form-field">
                                <label for="address_{{ $savedAddress->id }}_region">{{ __('customer.region') }}</label>
                                <select id="address_{{ $savedAddress->id }}_region" name="region">
                                    <option value="">{{ __('customer.select_region') }}</option>
                                    @foreach($regions as $region)
                                        <option value="{{ $region }}" @selected(($addressFormHasOldInput ? old('region', $savedAddress->region) : $savedAddress->region) === $region)>{{ $region }}</option>
                                    @endforeach
                                </select>
                                @if($addressFormHasOldInput && $errors->has('region'))<p class="field-error">{{ $errors->first('region') }}</p>@endif
                            </div>
                            <div class="form-field">
                                <label for="address_{{ $savedAddress->id }}_postal_code">{{ __('customer.postal_code') }}</label>
                                <input id="address_{{ $savedAddress->id }}_postal_code" name="postal_code" maxlength="20" value="{{ $addressFormHasOldInput ? old('postal_code', $savedAddress->postal_code) : $savedAddress->postal_code }}">
                            </div>
                            <button type="submit">{{ __('customer.save_this_address') }}</button>
                        </form>
                    </details>
                    @if($savedAddress->is_primary)
                        <strong>{{ __('customer.primary_address') }}</strong>
                    @else
                        <form method="POST" action="{{ route('customer.profile.addresses.primary', $savedAddress) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit">{{ __('customer.set_primary') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('customer.profile.addresses.destroy', $savedAddress) }}" onsubmit="return confirm(@json(__('customer.delete_address_confirm')));">
                        @csrf
                        @method('DELETE')
                        <button type="submit">{{ __('customer.delete') }}</button>
                    </form>
                </article>
            @endforeach
            <h3>{{ __('customer.add_address') }}</h3>
            <form method="POST" action="{{ route('customer.profile.addresses.store') }}">
                @csrf
                <div class="form-field"><label for="new_number">{{ __('customer.number') }}</label><input id="new_number" name="number" maxlength="50" value="{{ old('_address_form_id') ? '' : old('number') }}"></div>
                <div class="form-field"><label for="new_street">{{ __('customer.street') }}</label><input id="new_street" name="street" maxlength="255" required value="{{ old('_address_form_id') ? '' : old('street') }}"></div>
                <div class="form-field"><label for="new_floor">{{ __('customer.floor') }}</label><input id="new_floor" name="floor" maxlength="50" value="{{ old('_address_form_id') ? '' : old('floor') }}"></div>
                <div class="form-field"><label for="new_city">{{ __('customer.city') }}</label><input id="new_city" name="city" maxlength="120" required value="{{ old('_address_form_id') ? '' : old('city') }}"></div>
                <div class="form-field">
                    <label for="new_region">{{ __('customer.region') }}</label>
                    <select id="new_region" name="region">
                        <option value="">{{ __('customer.select_region') }}</option>
                        @foreach($regions as $region)
                            <option value="{{ $region }}" @selected(!old('_address_form_id') && old('region') === $region)>{{ $region }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field"><label for="new_postal_code">{{ __('customer.postal_code') }}</label><input id="new_postal_code" name="postal_code" maxlength="20" value="{{ old('_address_form_id') ? '' : old('postal_code') }}"></div>
                <button type="submit">{{ __('customer.add_address_action') }}</button>
            </form>
        </section>
    </section>

    <section class="card">
        <h2>{{ __('customer.change_email') }}</h2>
        <p class="muted">
            {{ __('customer.email_change_intro') }}
        </p>

        <form method="POST" action="{{ route('customer.profile.email.change') }}">
            @csrf

            <div class="form-field">
                <label for="new_email">{{ __('customer.new_email') }}</label>
                <input
                    id="new_email"
                    name="new_email"
                    type="email"
                    value="{{ old('new_email') }}"
                    maxlength="255"
                    autocomplete="email"
                    required
                >
                @error('new_email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="current_password">{{ __('customer.current_password') }}</label>
                <input
                    id="current_password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
                @error('current_password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit">{{ __('customer.send_confirmation') }}</button>
        </form>
    </section>

@endsection

@push('styles')
    <style>
        .address-card{padding:12px 0;border-bottom:1px solid #dce5df}.form-field{margin:18px 0}
        .profile-photo{display:flex;flex-direction:column;align-items:flex-start;gap:10px;margin:22px 0;padding:18px;border:1px solid #dce5df;border-radius:9px}
        .profile-photo-preview img,.profile-photo-placeholder{width:120px;height:120px;border-radius:50%;object-fit:cover}
        .profile-photo-placeholder{display:flex;align-items:center;justify-content:center;background:#e4eee8;color:#176b57;font-size:42px;font-weight:700}
        .button-danger{margin-top:12px;background:#8b2635!important}
        .form-field label{display:block;margin-bottom:7px;font-weight:600}
        .form-field input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd7d0;border-radius:7px;font:inherit}
        .form-field input[readonly]{background:#f4f7f5;color:#65736e}
        .field-error{color:#982d35;font-size:13px}
        button[type=submit]{padding:12px 18px;border:0;border-radius:7px;background:#176b57;color:#fff;font-weight:700;cursor:pointer}
    </style>
@endpush
