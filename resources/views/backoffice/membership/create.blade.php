@extends('layouts.admin')

@section('title', __('membership.add_member'))

@section('content')
<div class="page-header">
    <div><h1>{{ __('membership.add_member') }}</h1><p class="muted">{{ __('membership.create_help') }}</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.membership.index') }}">{{ __('membership.back_to_list') }}</a>
</div>

<section class="card">
    <form method="POST" action="{{ route('backoffice.membership.store') }}">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="member_number">{{ __('membership.member_number') }} *</label>
                <input id="member_number" name="member_number" type="text" maxlength="40" value="{{ old('member_number') }}" required>
                @error('member_number')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="requested_on">{{ __('membership.requested_on') }}</label>
                <input id="requested_on" name="requested_on" type="date" value="{{ old('requested_on') }}">
                @error('requested_on')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="first_name">{{ __('membership.first_name') }} *</label>
                <input id="first_name" name="first_name" type="text" maxlength="120" value="{{ old('first_name') }}" required>
                @error('first_name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="last_name">{{ __('membership.last_name') }} *</label>
                <input id="last_name" name="last_name" type="text" maxlength="120" value="{{ old('last_name') }}" required>
                @error('last_name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="telephone">{{ __('membership.telephone') }}</label>
                <input id="telephone" name="telephone" type="text" maxlength="40" value="{{ old('telephone') }}">
                @error('telephone')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="email">{{ __('membership.email') }}</label>
                <input id="email" name="email" type="email" maxlength="255" value="{{ old('email') }}">
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="field">
            <label for="address">{{ __('membership.address') }}</label>
            <textarea id="address" name="address">{{ old('address') }}</textarea>
            @error('address')<div class="error">{{ $message }}</div>@enderror
        </div>
        <p class="muted">{{ __('membership.new_member_pending_notice') }}</p>
        <div class="form-actions"><button class="button" type="submit">{{ __('membership.save') }}</button></div>
    </form>
</section>
@endsection
