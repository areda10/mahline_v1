@extends('layouts.admin')

@section('title', __('user_management.profile_title').' — '.$user->display_name)

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('user_management.profile_title') }}</h1>
        <p class="muted">{{ __('user_management.profile_intro') }}</p>
    </div>

    <div class="actions">
        @can('update', $user)
            <a class="button" href="{{ route('backoffice.users.edit', $user) }}">{{ __('user_management.edit_profile') }}</a>
        @endcan
        <a class="button button-secondary" href="{{ route('backoffice.dashboard') }}">{{ __('user_management.back_dashboard') }}</a>
        @if($canViewAssignments)
            <a class="button button-secondary" href="{{ route('backoffice.super-admins.cooperatives.index', $user) }}">{{ __('user_management.manage_assignments') }}</a>
        @endif
    </div>

    <div class="actions">

        @can('resendInvitation', $user)
            <form method="POST"
                action="{{ route('backoffice.users.resend-invitation', $user) }}"
                onsubmit="return confirm(@json(__('user_management.confirm_resend_invitation')));">
                @csrf
                <button class="button" type="submit">
                    {{ __('user_management.resend_invitation') }}
                </button>
            </form>
        @endcan

        @can('sendPasswordReset', $user)
            <form method="POST" action="{{ route('backoffice.users.send-password-reset', $user) }}"
                  onsubmit="return confirm(@json(__('user_management.confirm_password_reset')));">
                @csrf
                <button class="button button-secondary" type="submit">{{ __('user_management.send_password_reset') }}</button>
            </form>
        @endcan

        @can('activate', $user)
            <form method="POST" action="{{ route('backoffice.users.activate', $user) }}"
                  onsubmit="return confirm(@json(__('user_management.confirm_activate')));">
                @csrf
                @method('PATCH')
                <button class="button" type="submit">{{ __('user_management.activate') }}</button>
            </form>
        @endcan

        @can('deactivate', $user)
            <form method="POST" action="{{ route('backoffice.users.deactivate', $user) }}"
                  onsubmit="return confirm(@json(__('user_management.confirm_deactivate')));">
                @csrf
                @method('PATCH')
                <button class="button button-danger" type="submit">{{ __('user_management.deactivate') }}</button>
            </form>
        @endcan

        @can('suspend', $user)
            <form method="POST" action="{{ route('backoffice.users.suspend', $user) }}"
                  onsubmit="return confirm(@json(__('user_management.confirm_suspend')));">
                @csrf
                @method('PATCH')
                <button class="button button-danger" type="submit">{{ __('user_management.suspend') }}</button>
            </form>
        @endcan

        @can('archive', $user)
            <form method="POST" action="{{ route('backoffice.users.archive', $user) }}"
                  onsubmit="return confirm(@json(__('user_management.confirm_archive')));">
                @csrf
                @method('PATCH')
                <button class="button button-danger" type="submit">{{ __('user_management.archive') }}</button>
            </form>
        @endcan

        @can('restore', $user)
            <form method="POST" action="{{ route('backoffice.users.restore', $user) }}"
                  onsubmit="return confirm(@json(__('user_management.confirm_restore')));">
                @csrf
                @method('PATCH')
                <button class="button" type="submit">{{ __('user_management.restore_account') }}</button>
            </form>
        @endcan

        @can('delete', $user)
            <form method="POST" action="{{ route('backoffice.users.destroy', $user) }}"
                  onsubmit="return confirm(@json(__('user_management.confirm_delete')));">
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

@unless(auth()->user()?->hasRole('cooperative_admin'))
@can('updateUserAddress', $user)
<section class="card" aria-labelledby="personal-address-heading">
    <h2 id="personal-address-heading">{{ __('user_management.personal_address') }}</h2>
    <p class="muted">{{ __('user_management.address_policy_help') }}</p>
    <form method="POST" action="{{ route('backoffice.users.address.update', $user) }}">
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
@endunless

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
                                <td>{{ ucfirst($cooperative->status->value) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endif
@endsection
