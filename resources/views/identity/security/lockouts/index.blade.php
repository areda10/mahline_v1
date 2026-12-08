@extends('layouts.root')

@section('title', __('identity.lockouts_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('identity.unlock_access') }}</h1>
            <p class="muted">{{ __('identity.unlock_intro') }}</p>
        </div>
    </div>

    <section class="card" aria-labelledby="lockout-warning">
        <h2 id="lockout-warning">{{ __('identity.operation_scope') }}</h2>
        <p>{{ __('identity.clear_three_counters') }}</p>
        <ul>
            <li>{{ __('identity.email_counter') }}</li>
            <li>{{ __('identity.ip_counter') }}</li>
            <li>{{ __('identity.pair_counter') }}</li>
        </ul>
        <p><strong>Attention :</strong> effacer le compteur IP partagé déverrouille cette adresse IP pour tous les comptes qui l'utilisent. Le motif est obligatoire et l'action est inscrite au journal d'audit.</p>
    </section>

    <section class="card" aria-labelledby="emergency-lock-heading">
        <h2 id="emergency-lock-heading">{{ __('identity.emergency_lock') }}</h2>
        <p>{{ __('identity.emergency_lock_note') }}</p>
        <form method="POST" action="{{ route('root.backoffice.security.authentication-lockouts.emergency-lock') }}">
            @csrf
            <label>{{ __('identity.account_email') }}
                <input type="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="off">
                @error('email')<span class="error">{{ $message }}</span>@enderror
            </label>
            <label class="field" style="margin-top:18px">{{ __('identity.lock_reason') }}
                <textarea name="reason" rows="3" minlength="10" maxlength="500" required>{{ old('reason') }}</textarea>
                @error('reason')<span class="error">{{ $message }}</span>@enderror
            </label>
            <div class="actions" style="margin-top:18px">
                <button class="button button-danger" type="submit" onclick="return confirm(__('identity.lock_confirm'))">{{ __('identity.lock_now') }}</button>
            </div>
        </form>
    </section>

    <section class="card" aria-labelledby="emergency-unlock-heading">
        <h2 id="emergency-unlock-heading">{{ __('identity.emergency_unlock') }}</h2>
        <p>{{ __('identity.emergency_unlock_note') }}</p>
        <form method="POST" action="{{ route('root.backoffice.security.authentication-lockouts.emergency-unlock') }}">
            @csrf
            <label>{{ __('identity.account_email') }}
                <input type="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="off">
            </label>
            <label class="field" style="margin-top:18px">{{ __('identity.unlock_reason') }}
                <textarea name="reason" rows="3" minlength="10" maxlength="500" required></textarea>
            </label>
            <div class="actions" style="margin-top:18px">
                <button class="button" type="submit" onclick="return confirm(__('identity.emergency_unlock_confirm'))">{{ __('identity.unlock') }}</button>
            </div>
        </form>
    </section>

    <section class="card" aria-labelledby="lockout-form-heading">
        <h2 id="lockout-form-heading">{{ __('identity.unlock_blocks') }}</h2>
        <form method="POST" action="{{ route('root.backoffice.security.authentication-lockouts.unlock') }}">
            @csrf
            <div class="form-grid">
                <label>
                    {{ __('identity.account_email') }}
                    <input type="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="off">
                    @error('email')<span class="error">{{ $message }}</span>@enderror
                </label>
                <label>
                    {{ __('identity.ip_address') }}
                    <input type="text" name="ip_address" value="{{ old('ip_address') }}" required inputmode="text" placeholder="Ex. : 203.0.113.10">
                    @error('ip_address')<span class="error">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="field" style="margin-top:18px">
                {{ __('identity.admin_reason') }}
                <textarea name="reason" rows="4" minlength="10" maxlength="500" required>{{ old('reason') }}</textarea>
                @error('reason')<span class="error">{{ $message }}</span>@enderror
            </label>
            <div class="actions" style="margin-top:18px">
                <button class="button button-danger" type="submit" onclick="return confirm(__('identity.unlock_all_confirm'))">{{ __('identity.unlock_confirm') }}</button>
            </div>
        </form>
    </section>
@endsection
