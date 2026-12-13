@extends('layouts.root')

@section('title', __('user_management.edit_title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('user_management.edit_title') }}</h1>
        <p class="muted">{{ $user->display_name }} — {{ __('user_management.edit_intro') }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">{{ __('user_management.back_dashboard') }}</a>
</div>

<section class="card">
    <form method="POST" action="{{ route('root.backoffice.users.update', $user) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <label>{{ __('user_management.first_name') }}
                <input name="first_name" required maxlength="255" value="{{ old('first_name', $user->first_name) }}">
            </label>
            <label>{{ __('user_management.last_name') }}
                <input name="last_name" required maxlength="255" value="{{ old('last_name', $user->last_name) }}">
            </label>
            <label>{{ __('user_management.email_address') }}
                <input type="email" name="email" required maxlength="255" value="{{ old('email', $user->email) }}">
            </label>
            <label>{{ __('user_management.telephone') }}
                <input name="telephone" required maxlength="255" value="{{ old('telephone', $user->telephone) }}">
            </label>
            <label>{{ __('user_management.role') }}
                <select id="role_slug" name="role_slug" required>
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}" @selected(old('role_slug', $user->roles->first()?->slug) === $role->slug)>{{ __('identity.roles.'.$role->slug) }}</option>
                    @endforeach
                </select>
            </label>
            <label id="cooperative-field">{{ __('user_management.cooperative') }}
                <select id="cooperative_id" name="cooperative_id">
                    <option value="">{{ __('user_management.select_cooperative') }}</option>
                    @foreach($cooperatives as $cooperative)
                        <option value="{{ $cooperative->id }}" @selected((string) old('cooperative_id', $user->cooperative_id) === (string) $cooperative->id)>{{ $cooperative->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        @foreach($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
        <div class="actions">
            <button class="button" type="submit">{{ __('user_management.save_changes') }}</button>
            <a class="button button-secondary" href="{{ route('root.backoffice.users.show', $user) }}">{{ __('user_management.cancel') }}</a>
        </div>
    </form>
</section>

<script>
(() => {
    const role = document.getElementById('role_slug');
    const field = document.getElementById('cooperative-field');
    const cooperative = document.getElementById('cooperative_id');
    const refresh = () => {
        const required = role.value !== 'super_admin';
        field.hidden = !required;
        cooperative.required = required;
        if (!required) cooperative.value = '';
    };
    role.addEventListener('change', refresh);
    refresh();
})();
</script>
@endsection
