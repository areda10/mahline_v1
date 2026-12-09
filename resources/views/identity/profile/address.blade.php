@extends($layout)

@section('title', __('identity.personal_address'))

@section('content')
<section class="card">
    <h1>{{ __('identity.personal_address') }}</h1>
    <p class="muted">{{ __('identity.personal_address_intro') }}</p>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>{{ __('identity.check_fields') }}</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route($user->hasRole('super_admin_root') ? 'root.backoffice.profile.address.update' : 'backoffice.profile.address.update') }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <label>{{ __('identity.number') }}
                <input name="number" maxlength="50" value="{{ old('number', $address?->number) }}">
            </label>
            <label>{{ __('identity.street') }}
                <input name="street" maxlength="255" required value="{{ old('street', $address?->street) }}">
            </label>
            <label>{{ __('identity.floor') }}
                <input name="floor" maxlength="50" value="{{ old('floor', $address?->floor) }}">
            </label>
            <label>{{ __('identity.city') }}
                <input name="city" maxlength="120" required value="{{ old('city', $address?->city) }}">
            </label>
            <label>{{ __('identity.region') }}
                <select name="region" required>
                    <option value="">{{ __('identity.select_region') }}</option>
                    @foreach ($regions as $region)
                        <option value="{{ __('identity.region_names.'.$region) }}" @selected(old('region', $address?->region) === $region)>{{ __('identity.region_names.'.$region) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('identity.postal_code') }}
                <input name="postal_code" maxlength="20" value="{{ old('postal_code', $address?->postal_code) }}">
            </label>
            <label>{{ __('identity.country') }}
                <input type="text" value="{{ __('identity.morocco') }}" readonly>
            </label>
        </div>

        <div class="actions">
            <button class="button" type="submit">{{ __('identity.save_address') }}</button>
        </div>
    </form>
</section>
@endsection
