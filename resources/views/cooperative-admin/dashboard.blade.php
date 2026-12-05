@extends('layouts.admin')

@section('title', __('dashboard.cooperative_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('dashboard.cooperative_welcome') }}</h1>
            <p class="muted">{{ __('dashboard.cooperative_intro') }}</p>
        </div>
    </div>

    <section class="card workspace-actions" aria-labelledby="workspace-actions-heading">
        <h2 id="workspace-actions-heading">{{ __('dashboard.quick_access') }}</h2>
        <p class="muted">{{ __('dashboard.management_tasks') }}</p>
        <div class="actions">
            <a class="button" href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('dashboard.process_orders') }}</a>
            <a class="button button-secondary" href="{{ route('backoffice.cooperatives.index') }}">{{ __('dashboard.my_coop') }}</a>
            <a class="button button-secondary" href="{{ route('backoffice.users.index') }}">{{ __('dashboard.consult_users') }}</a>
            <a class="button button-secondary" href="{{ route('backoffice.inventory.index') }}">{{ __('dashboard.manage_stock') }}</a>
            @can('finance.invoices.view')
                <a class="button button-secondary" href="{{ route('backoffice.finance.invoices.index') }}">{{ __('finance.invoices') }}</a>
            @endcan
        </div>
        <p class="muted workspace-note">{{ __('dashboard.access_policy_note') }}</p>
    </section>

    <section class="dashboard-grid" aria-label="Indicateurs de votre périmètre">
        <article class="card dashboard-card">
            <span class="muted">{{ $cooperativeTotal === 1 ? __('dashboard.my_coop') : __('dashboard.accessible_coops') }}</span>
            <strong>{{ $cooperativeTotal }}</strong>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('navigation.users') }}</span>
            <strong>{{ $userTotal }}</strong>
            <small>{{ __('dashboard.unverified_emails') }} : {{ $unverifiedUsers }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.catalogues') }}</span>
            <strong>{{ $catalogTotal }}</strong>
            <small>{{ __('dashboard.active') }} : {{ $activeCatalogTotal }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.products') }}</span>
            <strong>{{ $productTotal }}</strong>
            <small>{{ __('dashboard.active') }} : {{ $activeProductTotal }}</small>
        </article>
        <article class="card dashboard-card">
            <span class="muted">{{ __('dashboard.categories_available') }}</span>
            <strong>{{ $categoryTotal }}</strong>
            <small>{{ __('dashboard.active_categories') }} : {{ $activeCategoryTotal }}</small>
        </article>
    </section>

    <section class="card">
        <h2>{{ $cooperativeTotal === 1 ? __('dashboard.my_coop') : __('dashboard.my_accessible_coops') }}</h2>
        @if($cooperatives->isEmpty())
            <p class="empty">{{ __('dashboard.no_coops_associated') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('dashboard.cooperative') }}</th><th>{{ __('dashboard.status') }}</th><th>{{ __('dashboard.access') }}</th></tr></thead>
                    <tbody>
                        @foreach($cooperatives as $cooperative)
                            <tr>
                                <td>{{ $cooperative->name }}</td>
                                <td><span class="badge">{{ $cooperative->status->value }}</span></td>
                                <td><a href="{{ route('backoffice.cooperatives.show', $cooperative) }}">{{ __('dashboard.open_profile') }}</a></td>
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
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:14px}
.dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0;min-width:0}
.dashboard-card strong{font-size:clamp(25px,3vw,30px);color:#153d34;overflow-wrap:anywhere}
.dashboard-card small{color:#65737e}
.workspace-actions{margin-bottom:18px}
.workspace-note{margin:14px 0 0;font-size:13px}
</style>
@endpush
