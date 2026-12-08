@extends(auth()->user()->hasRole('delivery_carrier') ? 'layouts.carrier' : (auth()->user()->hasRole('customer') ? 'layouts.customer' : (auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))))

@section('title', __('notifications.page_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('notifications.page_title') }}</h1>
            <p class="muted">{{ __('notifications.unread_count', ['count' => $unreadCount]) }}</p>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="button button-secondary" type="submit">{{ __('notifications.mark_all_read') }}</button>
            </form>
        @endif
    </div>

    <section class="card">
        @forelse($notifications as $notification)
            @php
                $title = data_get($notification->data, 'title', data_get($notification->data, 'message', class_basename($notification->type)));
                $message = data_get($notification->data, 'message', data_get($notification->data, 'body', data_get($notification->data, 'description')));
            @endphp
            <article class="notification-row {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                <div class="notification-content">
                    <strong>{{ $title }}</strong>
                    @if($url = data_get($notification->data, 'url'))
                        <a href="{{ route('notifications.open', $notification->getKey()) }}" class="notification-destination">{{ __('notifications.view') }}</a>
                    @endif
                    @if($message)<p>{{ $message }}</p>@endif
                    <small class="muted">{{ $notification->created_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</small>
                </div>
                @if(!$notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification->getKey()) }}">
                        @csrf
                        <button class="button button-secondary button-small" type="submit">{{ __('notifications.mark_read') }}</button>
                    </form>
                @else
                    <span class="badge">{{ __('notifications.read') }}</span>
                @endif
            </article>
        @empty
            <p class="empty">{{ __('notifications.empty') }}</p>
        @endforelse
        <div class="pagination">{{ $notifications->links() }}</div>
    </section>
@endsection

@push('styles')
<style>
.notification-row{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 0;border-bottom:1px solid #e8eeeb}
.notification-row.is-unread{border-left:3px solid #176b57;padding-left:13px}
.notification-content{min-width:0;overflow-wrap:anywhere}
.notification-content p{margin:7px 0}
.notification-destination{display:inline-block;margin-top:7px;color:#176b57;font-weight:600}
.notification-content small{display:block}
@media(max-width:600px){.notification-row{align-items:flex-start;flex-direction:column;width:100%}.notification-row form{width:100%}.notification-row form button{min-height:44px}}
</style>
@endpush
