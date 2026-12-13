@extends(auth()->user()->hasRole('customer')
    ? 'layouts.customer'
    : (auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin')))

@section('title', __('identity.security_title').' — '.__('identity.change_password_heading'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('identity.security_title') }}</h1>
            <p class="muted">{{ __('identity.security_intro') }}</p>
        </div>
    </div>

    <section class="card" style="max-width:680px">
        <h2>{{ __('identity.change_password_heading') }}</h2>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ auth()->user()->hasRole('customer')
            ? route('customer.password.force-change.update')
            : route('password.force-change.update') }}">
            @csrf
            @method('PUT')

            @if(!auth()->user()->must_change_password)
                <div class="field">
                    <label for="current_password">{{ __('identity.current_password') }}</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                </div>
            @else
                <p class="alert alert-error">{{ __('identity.temporary_password_warning') }}</p>
            @endif

            <div class="field">
                <label for="password">{{ __('identity.new_password') }}</label>
                <input id="password" name="password" type="password" required minlength="12" maxlength="128" autocomplete="new-password">
            </div>

            <div class="field">
                <label for="password_confirmation">{{ __('identity.confirm_new_password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="128" autocomplete="new-password">
            </div>

            <p class="muted">{{ __('identity.password_policy') }}</p>

            <button class="button" type="submit">{{ __('identity.save_new_password') }}</button>
        </form>

        @if(auth()->user()->must_change_password)
            <form method="POST" action="{{ auth()->user()->hasRole('customer')
                ? route('customer.logout')
                : route('authentication.logout') }}" style="margin-top:16px">
                @csrf
                <button class="button button-secondary" type="submit">{{ __('identity.logout') }}</button>
            </form>
        @endif
    </section>
@endsection
