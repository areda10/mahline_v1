@php
    $user = auth()->user();
    $isCustomer = $user->hasRole('customer');
    $isRoot = $user->hasRole('super_admin_root');
    $baseRoute = $isCustomer
        ? 'customer.security.devices'
        : ($isRoot ? 'root.backoffice.security.devices' : 'backoffice.security.devices');
    $layout = $isCustomer ? 'layouts.customer' : ($isRoot ? 'layouts.root' : ($user->hasRole('user') ? 'layouts.user' : 'layouts.admin'));
@endphp

@extends($layout)

@section('title', __('identity.devices_title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('identity.my_devices') }}</h1>
        <p class="muted">{{ __('identity.devices_intro') }}</p>
    </div>
    <span>{{ $trustedCount }} / 5 {{ __('identity.trusted_count') }}</span>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->has('device'))
    <div class="alert alert-danger">{{ $errors->first('device') }}</div>
@endif

@if($securityNotifications->isNotEmpty())
    <section class="card" aria-labelledby="device-notifications-heading">
        <h2 id="device-notifications-heading">{{ __('identity.security_notifications') }}</h2>
        @foreach($securityNotifications as $notification)
            <p>
                {{ __('identity.revoke') }} : {{ $notification->data['device'] ?? __('identity.unknown_device') }}
                — {{ isset($notification->data['revoked_at']) ? \Illuminate\Support\Carbon::parse($notification->data['revoked_at'])->locale(app()->getLocale())->translatedFormat('d M Y H:i') : '—' }}
            </p>
        @endforeach
    </section>
@endif

<section class="card">
    <h2>{{ __('identity.registered_devices') }}</h2>
    @if($devices->isEmpty())
        <p class="empty">{{ __('identity.no_registered_devices') }}</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('identity.device') }}</th>
                        <th>{{ __('identity.browser') }}</th>
                        <th>{{ __('identity.last_ip') }}</th>
                        <th>{{ __('identity.last_activity') }}</th>
                        <th>{{ __('identity.state') }}</th>
                        <th>{{ __('identity.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($devices as $device)
                        @php
                            $isCurrent = (string) $currentDeviceId === (string) $device->getKey();
                            $status = $device->status->value;
                        @endphp
                        <tr>
                            <td>
                                {{ $device->device ?: __('identity.unknown_device') }}
                                @if($isCurrent) <strong>({{ __('identity.this_device') }})</strong> @endif
                            </td>
                            <td>{{ $device->browser ?: '—' }}</td>
                            <td>{{ $device->last_ip_address ?: '—' }}</td>
                            <td>{{ $device->last_seen_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                            <td>
                                @if($status === 'trusted')
                                    {{ __('identity.trusted') }}
                                @elseif($status === 'pending')
                                    {{ __('identity.pending_until', ['date' => $device->pending_until?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—']) }}
                                @else
                                    {{ __('identity.untrusted_revoked') }}
                                @endif
                            </td>
                            <td>
                                @if($status !== 'non_trusted')
                                    <form method="POST"
                                          action="{{ route($baseRoute.'.destroy', $device) }}"
                                          onsubmit="return confirm(__('identity.revoke_device_confirm'));">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-danger button-small" type="submit">{{ __('identity.revoke') }}</button>
                                    </form>
                                @endif

                                @if($isCurrent && $status === 'pending' && $trustedCount >= 5)
                                    <p class="muted">{{ __('identity.trust_replace_note') }}</p>
                                    @foreach($devices->filter(fn ($knownDevice) => $knownDevice->isTrusted()) as $trustedDevice)
                                        <form method="POST"
                                              action="{{ route($baseRoute.'.replace', $trustedDevice) }}"
                                              onsubmit="return confirm(__('identity.replace_device_confirm'));">
                                            @csrf
                                            <button class="button button-secondary button-small" type="submit">
                                                {{ __('identity.replace_device', ['device' => $trustedDevice->device ?: __('identity.device')]) }}
                                            </button>
                                        </form>
                                    @endforeach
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
