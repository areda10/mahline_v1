@extends('layouts.admin')

@section('title', __('dashboard.backoffice_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('dashboard.backoffice_title') }}</h1>
            <p class="muted">{{ __('dashboard.global_view') }}</p>
        </div>
        <div class="actions">
            <a class="button" href="{{ route('backoffice.cooperatives.index') }}">{{ __('dashboard.manage_coops') }}</a>
            <a class="button button-secondary" href="{{ route('backoffice.users.index') }}">{{ __('dashboard.manage_users') }}</a>
        </div>
    </div>

    <section class="dashboard-grid" aria-label="{{ __('dashboard.global_indicators') }}">
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.coops_total') }}</span>
            <strong>{{ $cooperativeTotal }}</strong>
            <small>{{ __('dashboard.active_label') }} : {{ $cooperativeStatuses['active'] ?? 0 }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.users_total') }}</span>
            <strong>{{ $userTotal }}</strong>
            <small>{{ __('dashboard.emails_to_verify') }} : {{ $unverifiedUsers }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.catalogues_total') }}</span>
            <strong>{{ $catalogTotal }}</strong>
            <small>{{ __('dashboard.active_label') }} : {{ $activeCatalogTotal }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.products_total') }}</span>
            <strong>{{ $productTotal }}</strong>
            <small>{{ __('dashboard.active_label') }} : {{ $activeProductTotal }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.categories_total') }}</span>
            <strong>{{ $categoryTotal }}</strong>
            <small>{{ __('dashboard.global_categories_total') }} : {{ $globalCategoryTotal }} · {{ __('dashboard.local_categories_total') }} : {{ $localCategoryTotal }}</small>
        </article>
    </section>

    <div class="dashboard-columns">
        <section class="card">
            <h2>{{ __('dashboard.coops_by_status') }}</h2>
            <table><tbody>
                @foreach($cooperativeStatuses as $status => $count)
                    <tr><th>{{ match($status) {'pending' => __('dashboard.status_pending'), 'active' => __('dashboard.status_active'), 'inactive' => __('dashboard.status_inactive'), 'suspended' => __('dashboard.status_suspended'), 'archived' => __('dashboard.status_archived'), default => $status} }}</th><td>{{ $count }}</td></tr>
                @endforeach
            </tbody></table>
        </section>
        <section class="card">
            <h2>{{ __('dashboard.users_by_status') }}</h2>
            <table><tbody>
                @foreach($userStatuses as $status => $count)
                    <tr><th>{{ __('identity.statuses.'.$status) }}</th><td>{{ $count }}</td></tr>
                @endforeach
            </tbody></table>
        </section>
        <section class="card">
            <h2>{{ __('dashboard.users_by_role') }}</h2>
            <table><tbody>
                @foreach($usersByRole as $role => $count)
                    <tr><th>{{ __('identity.roles.'.$role) }}</th><td>{{ $count }}</td></tr>
                @endforeach
            </tbody></table>
        </section>
    </div>

    <section class="card">
        <h2>{{ __('dashboard.recent_activity') }}</h2>
        @if($recentActivities->isEmpty())
            <p class="empty">{{ __('dashboard.no_recent_activity') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('dashboard.event_label') }}</th><th>{{ __('dashboard.actor_label') }}</th><th>{{ __('dashboard.subject_label') }}</th><th>{{ __('dashboard.date_label') }}</th></tr></thead>
                    <tbody>
                        @foreach($recentActivities as $activity)
                            <tr>
                                <td>{{ $activity->event_key }}</td>
                                <td>{{ $activity->actor_id ?? __('dashboard.system_actor') }}</td>
                                <td>{{ $activity->subject_id ?? '—' }}</td>
                                <td>{{ $activity->occurred_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@push('styles')
<style>
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:14px}
.dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0}
.dashboard-card strong{font-size:30px;color:#153d34}
.dashboard-card small{color:#65737e}
.dashboard-columns{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:4px 14px;margin-top:18px}
.dashboard-columns .card{margin-bottom:10px}
</style>
@endpush
