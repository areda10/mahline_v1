@extends('layouts.root')

@section('title', __('user_management.profile_title').' — '.$user->display_name)

@section('content')

@if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

<div class="page-header">
    <div>
        <h1>{{ __('user_management.profile_title') }}</h1>
        <p class="muted">{{ __('user_management.profile_intro') }}</p>
    </div>

    <div class="actions">
        <a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">{{ __('user_management.back_dashboard') }}</a>
        @unless($user->roles->contains(fn ($role) => in_array($role->slug, ['super_admin_root', 'customer'], true)))
            @can('update', $user)
                <a class="button" href="{{ route('root.backoffice.users.edit', $user) }}">{{ __('user_management.edit_profile') }}</a>
            @endcan
        @endunless
        @if($canViewAssignments)
            <a class="button" href="{{ route('root.backoffice.users.cooperatives.index', $user) }}">{{ __('user_management.manage_assignments') }}</a>
        @endif
    </div>

    <div class="actions">

        @can('resendInvitation', $user)
            <form method="POST"
                action="{{ route('root.backoffice.users.resend-invitation', $user) }}"
                onsubmit="return confirm(__('user_management.confirm_resend_invitation'));">
                @csrf
                <button class="button" type="submit">
                    {{ __('user_management.resend_invitation') }}
                </button>
            </form>
        @endcan

        @can('sendPasswordReset', $user)
            <form method="POST" action="{{ route('root.backoffice.users.send-password-reset', $user) }}"
                  onsubmit="return confirm(__('user_management.confirm_password_reset'));">
                @csrf
                <button class="button button-secondary" type="submit">{{ __('user_management.send_password_reset') }}</button>
            </form>
        @endcan

        @can('activate', $user)
            <form method="POST" action="{{ route('root.backoffice.users.activate', $user) }}"
                  onsubmit="return confirm(__('identity.activate_invite_confirm'));">
                @csrf
                @method('PATCH')
                <button class="button" type="submit">{{ __('identity.activate_invite') }}</button>
            </form>

        @endcan

        @can('deactivate', $user)
            <form method="POST" action="{{ route('root.backoffice.users.deactivate', $user) }}"
                  onsubmit="return confirm(__('user_management.confirm_deactivate'));">
                @csrf
                @method('PATCH')
                <button class="button button-danger" type="submit">{{ __('user_management.deactivate') }}</button>
            </form>
        @endcan

        @can('suspend', $user)
            <form method="POST" action="{{ route('root.backoffice.users.suspend', $user) }}"
                  onsubmit="return confirm(__('user_management.confirm_suspend'));">
                @csrf
                @method('PATCH')
                <button class="button button-danger" type="submit">{{ __('user_management.suspend') }}</button>
            </form>
        @endcan

        @can('archive', $user)
            <form method="POST" action="{{ route('root.backoffice.users.archive', $user) }}"
                  onsubmit="return confirm(__('user_management.confirm_archive'));">
                @csrf
                @method('PATCH')
                <button class="button button-danger" type="submit">{{ __('user_management.archive') }}</button>
            </form>
        @endcan

        @can('restore', $user)
            <form method="POST" action="{{ route('root.backoffice.users.restore', $user) }}"
                  onsubmit="return confirm(__('user_management.confirm_restore'));">
                @csrf
                @method('PATCH')
                <button class="button" type="submit">{{ __('user_management.restore_account') }}</button>
            </form>
        @endcan



        @can('delete', $user)
            <form method="POST" action="{{ route('root.backoffice.users.destroy', $user) }}"
                  onsubmit="return confirm(__('user_management.confirm_delete'));">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">{{ __('user_management.delete_account') }}</button>
            </form>
        @endcan
    </div>
</div>

<section class="card" aria-labelledby="identity-heading">
    <h2 id="identity-heading">{{ __('user_management.identity_contact') }}</h2>

    <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <th>{{ __('user_management.display_name') }}</th>
                    <td>{{ $user->display_name }}</td>
                </tr>
                <tr>
                    <th>{{ __('user_management.first_name') }}</th>
                    <td>{{ $user->first_name }}</td>
                </tr>
                <tr>
                    <th>{{ __('user_management.last_name') }}</th>
                    <td>{{ $user->last_name }}</td>
                </tr>
                <tr>
                    <th>{{ __('user_management.email') }}</th>
                    <td>{{ $user->email }}</td>
                </tr>
                <tr>
                    <th>{{ __('user_management.telephone') }}</th>
                    <td>{{ $user->telephone }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

@can('updateUserAddress', $user)
<section class="card" aria-labelledby="personal-address-heading">
    <h2 id="personal-address-heading">{{ __('user_management.personal_address') }}</h2>
    <p class="muted">{{ __('user_management.address_policy_help') }}</p>
    <form method="POST" action="{{ route('root.backoffice.users.address.update', $user) }}">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <label>{{ __('user_management.number') }}<input name="number" maxlength="50" value="{{ old('number', $user->primaryAddress?->number) }}"></label>
            <label>{{ __('user_management.street') }}<input name="street" required maxlength="255" value="{{ old('street', $user->primaryAddress?->street) }}"></label>
            <label>{{ __('user_management.floor') }}<input name="floor" maxlength="50" value="{{ old('floor', $user->primaryAddress?->floor) }}"></label>
            <label>{{ __('user_management.city') }}<input name="city" required maxlength="120" value="{{ old('city', $user->primaryAddress?->city) }}"></label>
            <label>{{ __('user_management.region') }}
                <select name="region" required>
                    <option value="">{{ __('user_management.select_region') }}</option>
                    @foreach ($regions as $region)
                        <option value="{{ $region }}" @selected(old('region', $user->primaryAddress?->region) === $region)>{{ $region }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('user_management.postal_code') }}<input name="postal_code" maxlength="20" value="{{ old('postal_code', $user->primaryAddress?->postal_code) }}"></label>
            <label>{{ __('user_management.country') }}<input value="{{ __('user_management.morocco') }}" readonly></label>
        </div>
        <button class="button" type="submit">{{ __('user_management.save_address') }}</button>
    </form>
</section>
@endcan

<section class="card" aria-labelledby="account-heading">
    <h2 id="account-heading">{{ __('user_management.account_permissions') }}</h2>

    <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <th>{{ __('user_management.status') }}</th>
                    <td><span class="badge">{{ __('identity.statuses.'.$user->status->value) }}</span></td>
                </tr>
                <tr>
                    <th>{{ __('user_management.roles') }}</th>
                    <td>
                        @forelse($user->roles as $role)
                            <span class="badge">{{ __('identity.roles.'.$role->slug) }}</span>
                        @empty
                            —
                        @endforelse
                    </td>
                </tr>
                <tr>
                    <th>{{ __('user_management.primary_cooperative') }}</th>
                    <td>{{ $user->cooperative?->name ?? __('user_management.no_cooperative') }}</td>
                </tr>
                <tr>
                    <th>{{ __('user_management.created_at') }}</th>
                    <td>{{ $user->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
                <tr>
                    <th>{{ __('user_management.updated_at') }}</th>
                    <td>{{ $user->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

@if($sessions->isNotEmpty())
    <section class="card" aria-labelledby="sessions-heading">
        <h2 id="sessions-heading">{{ __('identity.my_connected_devices') }}</h2>
        <p class="muted">{{ __('identity.user_sessions_intro') }}</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>{{ __('identity.device') }}</th><th>{{ __('identity.browser') }}</th><th>{{ __('identity.ip_address') }}</th><th>{{ __('identity.last_activity') }}</th><th>{{ __('identity.state') }}</th><th>{{ __('identity.action') }}</th></tr></thead>
                <tbody>
                    @foreach($sessions as $session)
                        <tr>
                            <td>{{ $session->device ?: __('identity.unknown_device') }}</td>
                            <td>{{ $session->browser ?: '—' }}</td>
                            <td>{{ $session->ip_address ?: '—' }}</td>
                            <td>{{ $session->last_activity_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $session->is_current ? __('identity.session_current') : __('identity.connected') }}</td>
                            <td>
                                <form method="POST" action="{{ route('root.backoffice.users.sessions.destroy', ['user' => $user, 'session' => $session]) }}" onsubmit="return confirm(__('identity.revoke_session_confirm'));">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button-danger button-small" type="submit">{{ __('identity.revoke') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@else
    <section class="card" aria-labelledby="sessions-heading">
        <h2 id="sessions-heading">{{ __('identity.my_connected_devices') }}</h2>
        <div class="empty">{{ __('identity.no_active_sessions') }}</div>
    </section>
@endif

<section class="card" aria-labelledby="api-tokens-heading">
    @if(session('new_api_token'))
        <div class="alert alert-success" role="status">
            <p>{{ __('identity.api_token_copy_now') }}</p>
            <textarea rows="3" readonly onclick="this.select()">{{ session('new_api_token') }}</textarea>
        </div>
    @endif

    <div class="page-header">
        <div>
            <h2 id="api-tokens-heading">{{ __('identity.api_tokens_user') }}</h2>
            <p class="muted">{{ __('identity.api_tokens_user_intro') }}</p>
        </div>
        @if($apiTokens->contains(fn ($token) => $token->revoked_at === null))
            <form method="POST"
                  action="{{ route('root.backoffice.users.api-tokens.destroy-all', $user) }}"
                  onsubmit="return confirm(__('identity.api_token_revoke_all_user_confirm'));">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">{{ __('identity.api_token_revoke_all_user') }}</button>
            </form>
        @endif
    </div>

    @if($user->isAuthorized() && $activeApiTokenCount < $apiTokenLimit)
        <form method="POST" action="{{ route('root.backoffice.users.api-tokens.store', $user) }}" class="form-grid">
            @csrf
            <label>{{ __('identity.api_token_name_user') }}
                <input name="name" required maxlength="255" value="{{ old('name') }}" placeholder="{{ __('identity.api_token_example') }}">
            </label>
            <fieldset>
                <legend>{{ __('identity.api_token_abilities_user') }}</legend>
                @forelse($apiTokenAbilities as $ability)
                    <label>
                        <input type="checkbox" name="abilities[]" value="{{ $ability }}" @checked(in_array($ability, (array) old('abilities', []), true))>
                        {{ $ability }}
                    </label>
                @empty
                    <p class="muted">{{ __('identity.api_token_no_abilities_user') }}</p>
                @endforelse
            </fieldset>
            <p class="muted">{{ __('identity.api_token_active_count_user') }} : {{ $activeApiTokenCount }} / {{ $apiTokenLimit }}. {{ __('identity.api_token_validity') }} : 90 jours.</p>
            <button class="button" type="submit">{{ __('identity.api_token_create_user') }}</button>
        </form>
    @elseif($user->isAuthorized())
        <p class="muted">{{ __('identity.api_token_limit_reached_user', ['limit' => $apiTokenLimit]) }}</p>
    @else
        <p class="muted">{{ __('identity.api_token_create_requires_active') }}</p>
    @endif

    @if($apiTokens->isEmpty())
        <div class="empty">{{ __('identity.api_token_none_user') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>{{ __('user_management.last_name') }}</th><th>{{ __('identity.created_at') }}</th><th>{{ __('identity.last_used') }}</th><th>{{ __('identity.expires_at') }}</th><th>{{ __('identity.state') }}</th><th>{{ __('identity.action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($apiTokens as $token)
                        @php
                            $active = $token->revoked_at === null
                                && $token->expires_at !== null
                                && $token->expires_at->isFuture();
                        @endphp
                        <tr>
                            <td>{{ $token->name }}</td>
                            <td>{{ $token->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $token->last_used_at?->format('d/m/Y H:i') ?? __('identity.never') }}</td>
                            <td>{{ $token->expires_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $active ? __('identity.statuses.active') : ($token->revoked_at ? __('identity.revoked') : __('identity.expired')) }}</td>
                            <td>
                                @if($token->revoked_at === null)
                                    <form method="POST"
                                          action="{{ route('root.backoffice.users.api-tokens.destroy', ['user' => $user, 'token' => $token]) }}"
                                          onsubmit="return confirm(__('identity.revoke_one_confirm'));">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-danger button-small" type="submit">{{ __('identity.revoke') }}</button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@if($canViewAssignments)
    <section class="card" aria-labelledby="assignments-heading">
        <h2 id="assignments-heading">{{ __('user_management.cooperative_assignments') }}</h2>

        @if($user->cooperatives->isEmpty())
            <div class="empty">{{ __('user_management.no_cooperative_assignments') }}</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('user_management.cooperative') }}</th>
                            <th>{{ __('user_management.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->cooperatives as $cooperative)
                            <tr>
                                <td>{{ $cooperative->name }}</td>
                                <td>{{ match($cooperative->status->value) {'pending' => __('catalogue.coop_pending'), 'active' => __('catalogue.coop_active'), 'inactive' => __('catalogue.coop_inactive'), 'suspended' => __('catalogue.coop_suspended'), 'archived' => __('catalogue.coop_archived'), default => $cooperative->status->value} }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endif
@endsection
