<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('identity.invitation_title') }} — MAHLINE</title>
    @include('layouts.partials.responsive-ui')
</head>
<body>
    @php($invitationRoute = request()->route()->getName())
    @php($invitationQuery = request()->only(['token']))
    @php($invitationOptions = [])
    @foreach (['fr', 'ar', 'en'] as $language)
        @php($invitationOptions[$language] = route($invitationRoute, array_merge($invitationQuery, ['locale' => $language])))
    @endforeach
    <div style="display:flex;justify-content:flex-end;margin:16px 0 0">
        @include('layouts.partials.language-select', ['id' => 'invitation-language', 'labelKey' => 'navigation.language', 'options' => $invitationOptions])
    </div>
    <main>
        <h1>{{ __('identity.invitation_welcome') }}</h1>

        <p>{{ __('identity.invitation_intro') }}</p>

        @if ($errors->any())
            <div role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('user-invitations.accept', ['locale' => app()->getLocale()]) }}">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="password">{{ __('identity.new_password') }}</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    minlength="12"
                    maxlength="128"
                    autocomplete="new-password"
                >
            </div>

            <div>
                <label for="password_confirmation">
                    {{ __('identity.confirm_password') }}
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    minlength="12"
                    maxlength="128"
                    autocomplete="new-password"
                >
            </div>

            <button type="submit">{{ __('identity.activate_account') }}</button>
        </form>
    </main>
@include('identity.partials.password-enhancements')
</body>
</html>