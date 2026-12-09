@extends(auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin')
@section('title', __('identity.profile_title'))
@section('content')
<div class="page-header"><div><h1>{{ __('identity.profile_title') }}</h1><p class="muted">{{ __('identity.profile_intro') }}</p></div></div>
<section class="card profile-photo-card">
    <h2>{{ __('identity.profile_photo') }}</h2>
    <div class="profile-photo-layout">
        @if ($user->profileImage)
            <img class="profile-photo-preview" src="{{ route('media.private', $user->profileImage) }}?variant=thumbnail" alt="{{ __('identity.profile_photo') }}" width="120" height="120">
        @else
            <div class="profile-photo-placeholder" aria-label="{{ __('identity.no_profile_photo') }}">{{ mb_strtoupper(mb_substr($user->first_name ?: 'U', 0, 1)) }}</div>
        @endif
        <div>
            <form method="POST" action="{{ route('backoffice.profile.photo.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label for="profile-photo-file">{{ __('identity.choose_photo') }}</label>
                    <input id="profile-photo-file" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                    @error('file') <p class="error">{{ $message }}</p> @enderror
                </div>
                <button class="button" type="submit">{{ $user->profileImage ? __('identity.replace_photo') : __('identity.add_photo') }}</button>
            </form>
            @if ($user->profileImage)
                <form method="POST" action="{{ route('backoffice.profile.photo.destroy') }}" class="profile-photo-delete">
                    @csrf
                    @method('DELETE')
                    <button class="button button-danger" type="submit">{{ __('identity.remove_photo') }}</button>
                </form>
            @endif
        </div>
    </div>
</section>
<section class="card">
    <h2>{{ __('identity.personal_information') }}</h2>
    <form method="POST" action="{{ route('backoffice.profile.update') }}">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <label for="first_name">{{ __('identity.first_name') }}
                <input id="first_name" name="first_name" type="text" maxlength="100" autocomplete="given-name" required value="{{ old('first_name', $user->first_name) }}">
                @error('first_name') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="last_name">{{ __('identity.last_name') }}
                <input id="last_name" name="last_name" type="text" maxlength="100" autocomplete="family-name" required value="{{ old('last_name', $user->last_name) }}">
                @error('last_name') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="telephone">{{ __('identity.telephone') }}
                <input id="telephone" name="telephone" type="tel" maxlength="30" autocomplete="tel" required value="{{ old('telephone', $user->telephone) }}">
                @error('telephone') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="email">{{ __('identity.email') }}
                <input id="email" type="email" value="{{ $user->email }}" readonly>
                <small class="muted">{{ __('identity.email_change_note') }}</small>
            </label>
        </div>
        <div class="actions"><button class="button" type="submit">{{ __('identity.save_information') }}</button></div>
    </form>
</section>
<section class="card">
    <h2>{{ __('identity.personal_address') }}</h2>
    <p class="muted">{{ __('identity.personal_address_note') }}</p>
    <form method="POST" action="{{ route('backoffice.profile.address.update') }}">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <label for="number">{{ __('identity.number') }}
                <input id="number" name="number" maxlength="50" value="{{ old('number', $address?->number) }}">
                @error('number') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="street">{{ __('identity.street') }}
                <input id="street" name="street" maxlength="255" required value="{{ old('street', $address?->street) }}">
                @error('street') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="floor">{{ __('identity.floor') }}
                <input id="floor" name="floor" maxlength="50" value="{{ old('floor', $address?->floor) }}">
                @error('floor') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="city">{{ __('identity.city') }}
                <input id="city" name="city" maxlength="120" required value="{{ old('city', $address?->city) }}">
                @error('city') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="region">{{ __('identity.region') }}
                <select id="region" name="region" required>
                    <option value="">{{ __('identity.select_region') }}</option>
                    @foreach ($regions as $region)
                        <option value="{{ __('identity.region_names.'.$region) }}" @selected(old('region', $address?->region) === $region)>{{ __('identity.region_names.'.$region) }}</option>
                    @endforeach
                </select>
                @error('region') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="postal_code">{{ __('identity.postal_code') }}
                <input id="postal_code" name="postal_code" maxlength="20" value="{{ old('postal_code', $address?->postal_code) }}">
                @error('postal_code') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label for="country">{{ __('identity.country') }}<input id="country" type="text" value="{{ __('identity.morocco') }}" readonly></label>
        </div>
        <div class="actions"><button class="button" type="submit">{{ __('identity.save_address') }}</button></div>
    </form>
</section>
@endsection
@push('styles')
<style>
.profile-photo-layout{display:flex;align-items:flex-start;gap:22px;flex-wrap:wrap}
.profile-photo-preview,.profile-photo-placeholder{width:120px;height:120px;border-radius:50%;object-fit:cover;border:2px solid #dce8e2}
.profile-photo-placeholder{display:flex;align-items:center;justify-content:center;background:#e8efec;color:#153d34;font-size:42px;font-weight:700}
.profile-photo-delete{margin-top:12px}
</style>
@endpush
