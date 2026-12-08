@extends('layouts.root')

@section('title', __('delivery.carrier_company'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('delivery.carrier_company') }}</h1>
        <p class="muted">{{ __('delivery.carrier_setup_description') }}</p>
    </div>
</div>

@if($carrier)
    <div class="card">
        <h2>{{ __('delivery.carrier_configured') }}</h2>
        <p><strong>{{ __('delivery.carrier_company_label') }} :</strong> {{ $carrier->name }}</p>
        <p><strong>{{ __('delivery.carrier_login_account') }} :</strong> {{ $carrier->contact_email }}</p>
        <p><strong>{{ __('delivery.carrier_state') }} :</strong> {{ $carrier->is_active ? __('delivery.carrier_active') : __('delivery.carrier_disabled') }}</p>
        <p class="muted">{{ __('delivery.carrier_login_help') }} <a href="{{ route('authentication.login') }}">{{ __('delivery.carrier_professional_login') }}</a></p>
    </div>
@else
    <div class="card">
        <h2>{{ __('delivery.carrier_create_v1') }}</h2>
        <p>{{ __('delivery.carrier_create_description') }}</p>
        @if($errors->any())
            <div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('root.backoffice.delivery-carrier.store') }}">
            @csrf
            <div class="form-grid">
                <label>{{ __('delivery.carrier_company_name') }}
                    <input type="text" name="name" maxlength="160" required value="{{ old('name') }}">
                </label>
                <label>{{ __('delivery.carrier_login_email') }}
                    <input type="email" name="email" maxlength="255" required value="{{ old('email') }}">
                </label>
                <label>{{ __('delivery.carrier_telephone') }}
                    <input type="text" name="telephone" maxlength="40" required value="{{ old('telephone') }}">
                </label>
                <label>{{ __('delivery.carrier_temporary_password') }}
                    <input type="password" name="password" minlength="12" maxlength="128" required autocomplete="new-password">
                </label>
            </div>
            <button class="button" type="submit">{{ __('delivery.carrier_create_submit') }}</button>
        </form>
    </div>
@endif
@endsection
