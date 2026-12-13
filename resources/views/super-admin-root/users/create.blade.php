@extends('layouts.root')

@section('title', __('user_management.create_title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('user_management.create_title') }}</h1>
        <p class="muted">{{ __('user_management.create_intro') }}</p>
    </div>

    <div class="actions">
        <a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">{{ __('user_management.back_dashboard') }}</a>
    </div>
</div>

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

<section class="card" aria-labelledby="user-create-heading">
    <h2 id="user-create-heading">{{ __('user_management.account_information') }}</h2>

    <form method="POST" action="{{ route('root.backoffice.users.store') }}">
        @csrf

        <div class="field">
            <label for="first_name">{{ __('user_management.first_name') }}</label>
            <input
                id="first_name"
                name="first_name"
                type="text"
                value="{{ old('first_name') }}"
                maxlength="255"
                autocomplete="given-name"
                required
            >
            @error('first_name')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="last_name">{{ __('user_management.last_name') }}</label>
            <input
                id="last_name"
                name="last_name"
                type="text"
                value="{{ old('last_name') }}"
                maxlength="255"
                autocomplete="family-name"
                required
            >
            @error('last_name')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="email">{{ __('user_management.email_address') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                maxlength="255"
                autocomplete="email"
                required
            >
            @error('email')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="telephone">{{ __('user_management.telephone') }}</label>
            <input
                id="telephone"
                name="telephone"
                type="tel"
                value="{{ old('telephone') }}"
                maxlength="255"
                autocomplete="tel"
                required
            >
            @error('telephone')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="role_slug">{{ __('user_management.role') }}</label>
            <select id="role_slug" name="role_slug" required>
                <option value="">{{ __('user_management.select_role') }}</option>
                @foreach($roles as $role)
                    <option
                        value="{{ $role->slug }}"
                        @selected(old('role_slug') === $role->slug)
                    >
                        {{ __('identity.roles.'.$role->slug) }}
                    </option>
                @endforeach
            </select>
            @error('role_slug')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <input type="hidden" name="status" value="pending">

        <div class="field" id="cooperative-field">
            <label for="cooperative_id">{{ __('user_management.cooperative') }}</label>
            <select id="cooperative_id" name="cooperative_id">
                <option value="">{{ __('user_management.select_cooperative') }}</option>
                @foreach($cooperatives as $cooperative)
                    <option
                        value="{{ $cooperative->id }}"
                        @selected(old('cooperative_id') === $cooperative->id)
                    >
                        {{ $cooperative->name }}
                    </option>
                @endforeach
            </select>
            @error('cooperative_id')
                <div class="field-error">{{ $message }}</div>
            @enderror
            @if($cooperatives->isEmpty())
                <p class="muted">{{ __('user_management.no_cooperative_available') }}</p>
            @endif
        </div>

        <p class="muted">
            L'utilisateur recevra un lien sécurisé valable 60 minutes pour définir son mot de passe et vérifier son adresse e-mail.
            Le compte restera en attente jusqu’à l’acceptation de l’invitation. Aucun mot de passe temporaire ne sera communiqué à l'administrateur.
        </p>

        <div class="actions">
            <button class="button" type="submit">{{ __('user_management.create_send_invitation') }}</button>
            <a class="button button-secondary" href="{{ route('root.backoffice.users.index') }}">{{ __('user_management.cancel') }}</a>
        </div>
    </form>
</section>

<script>
    (() => {
        const roleSelect = document.getElementById('role_slug');
        const cooperativeField = document.getElementById('cooperative-field');
        const cooperativeSelect = document.getElementById('cooperative_id');

        if (!roleSelect || !cooperativeField || !cooperativeSelect) {
            return;
        }

        const updateCooperativeField = () => {
            const requiresCooperative = ['cooperative_admin', 'user'].includes(roleSelect.value);

            cooperativeField.hidden = !requiresCooperative;
            cooperativeSelect.required = requiresCooperative;

            if (!requiresCooperative) {
                cooperativeSelect.value = '';
            }
        };

        roleSelect.addEventListener('change', updateCooperativeField);
        updateCooperativeField();
    })();
</script>
@endsection
