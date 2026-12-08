@extends(auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('identity.sessions_title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('identity.my_connected_devices') }}</h1>
        <p class="muted">{{ __('identity.sessions_intro') }}</p>
    </div>
    <a class="button button-secondary" href="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.devices.index' : 'backoffice.security.devices.index') }}">{{ __('identity.manage_devices') }}</a>
    <a class="button button-secondary" href="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.api-tokens.index' : 'backoffice.security.api-tokens.index') }}">{{ __('identity.manage_api') }}</a>
</div>
<div class="page-actions">
    <form method="POST"
          action="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.sessions.logout-everywhere' : 'backoffice.security.sessions.logout-everywhere') }}"
          onsubmit="return confirm(__('identity.logout_all_confirm'));">
        @csrf
        <button class="button button-danger" type="submit">{{ __('identity.logout_all_devices') }}</button>
    </form>
</div>
<section class="card" aria-labelledby="sessions-heading">
    <h2 id="sessions-heading">{{ __('identity.active_sessions') }}</h2>
    @if($sessions->isEmpty())
        <div class="empty">{{ __('identity.no_connected_devices') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>{{ __('identity.device') }}</th><th>{{ __('identity.browser') }}</th><th>{{ __('identity.ip_address') }}</th><th>{{ __('identity.connected_at') }}</th><th>{{ __('identity.last_activity') }}</th><th>{{ __('identity.state') }}</th><th>{{ __('identity.action') }}</th></tr></thead>
                <tbody>
                    @foreach($sessions as $session)
                        <tr>
                            <td>{{ $session->device ?: __('identity.unknown_device') }}</td>
                            <td>{{ $session->browser ?: '—' }}</td>
                            <td>{{ $session->ip_address ?: '—' }}</td>
                            <td>{{ $session->authenticated_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                            <td>{{ $session->last_activity_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                            <td>{{ $session->is_current ? __('identity.current_device') : __('identity.connected') }}</td>
                            <td>
                                <form method="POST" action="{{ route(auth()->user()->hasRole('super_admin_root') ? 'root.backoffice.security.sessions.destroy' : 'backoffice.security.sessions.destroy', $session) }}" onsubmit="return confirm(__('identity.revoke_session_confirm'));">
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
    @endif
</section>
@endsection
