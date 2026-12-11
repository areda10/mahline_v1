@extends(auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('identity.api_tokens_title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('identity.api_tokens_heading') }}</h1>
        <p class="muted">{{ __('identity.api_tokens_intro') }}</p>
    </div>
</div>

@if(session('new_api_token'))
    <section class="card" aria-labelledby="new-token-heading">
        <h2 id="new-token-heading">{{ __('identity.api_token_new') }}</h2>
        <p class="muted">{{ __('identity.api_token_once') }}</p>
        <textarea readonly rows="3" class="form-control" onclick="this.select()">{{ session('new_api_token') }}</textarea>
    </section>
@endif

@if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<section class="card" aria-labelledby="create-token-heading">
    <h2 id="create-token-heading">{{ __('identity.api_token_create') }}</h2>
    <form method="POST" action="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.api-tokens.store' : 'backoffice.security.api-tokens.store') }}">
        @csrf
        <label for="token-name">{{ __('identity.api_token_name') }}</label>
        <input id="token-name" name="name" type="text" maxlength="255" required value="{{ old('name') }}" autocomplete="off">
        <p class="muted">{{ __('identity.api_token_active_count') }} : {{ $activeTokenCount }} / {{ $tokenLimit }}. {{ __('identity.api_token_validity') }} : {{ __('identity.api_token_validity_days', ['days' => 90]) }}.</p>
        @if(count($availableAbilities) > 0)
            <fieldset>
                <legend>{{ __('identity.api_token_abilities') }}</legend>
                <p class="muted">{{ __('identity.api_token_abilities_note') }}</p>
                @foreach($availableAbilities as $ability)
                    <label class="checkbox-label" for="ability-{{ $loop->index }}">
                        <input id="ability-{{ $loop->index }}" type="checkbox" name="abilities[]" value="{{ $ability }}" @checked(in_array($ability, old('abilities', []), true))>
                        {{ $ability }}
                    </label>
                @endforeach
            </fieldset>
        @else
            <p class="muted">{{ __('identity.api_token_no_abilities') }}</p>
        @endif
        <button class="button" type="submit" @disabled($activeTokenCount >= $tokenLimit)>{{ __('identity.api_token_create') }}</button>
        @if($activeTokenCount >= $tokenLimit)
            <p class="muted">{{ __('identity.api_token_limit') }}</p>
        @endif
    </form>
</section>

<section class="card" aria-labelledby="tokens-heading">
    <div class="page-header">
        <h2 id="tokens-heading">{{ __('identity.api_token_history') }}</h2>
        @if($tokens->contains(fn ($token) => $token->revoked_at === null))
            <form method="POST" action="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.api-tokens.destroy-all' : 'backoffice.security.api-tokens.destroy-all') }}"
                  onsubmit="return confirm(__('identity.api_token_revoke_all_confirm'));">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">{{ __('identity.api_token_revoke_all') }}</button>
            </form>
        @endif
    </div>

    @if($tokens->isEmpty())
        <div class="empty">{{ __('identity.api_token_none') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>{{ __('identity.api_token_name') }}</th><th>{{ __('identity.created_at') }}</th><th>{{ __('identity.last_used') }}</th><th>{{ __('identity.expires_at') }}</th><th>{{ __('identity.state') }}</th><th>{{ __('identity.action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($tokens as $token)
                        @php
                            $active = $token->revoked_at === null
                                && $token->expires_at !== null
                                && $token->expires_at->isFuture();
                        @endphp
                        <tr>
                            <td>{{ $token->name }}</td>
                            <td>{{ $token->created_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                            <td>{{ $token->last_used_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? __('identity.never') }}</td>
                            <td>{{ $token->expires_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                            <td>{{ $active ? __('identity.statuses.active') : ($token->revoked_at ? __('identity.revoked') : __('identity.expired')) }}</td>
                            <td>
                                @if($token->revoked_at === null)
                                    <form method="POST"
                                          action="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.api-tokens.destroy' : 'backoffice.security.api-tokens.destroy', $token) }}"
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
@endsection
