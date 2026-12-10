@extends('layouts.admin')

@section('title', __('dashboard.cooperative_title'))

@section('content')
    <section class="coop-welcome">
        <div>
            <span class="coop-eyebrow">MAHLINE · {{ __('navigation.cooperative_admin_navigation') }}</span>
            <h1>{{ __('dashboard.cooperative_welcome') }}</h1>
            <p>{{ __('dashboard.cooperative_intro') }}</p>
        </div>
        <a class="button coop-primary-action" href="{{ route('backoffice.orders.cooperative.index') }}">{{ __('dashboard.process_orders') }} <span aria-hidden="true">→</span></a>
    </section>

    <section class="coop-stats-section" aria-labelledby="coop-stats-heading">
        <h2 id="coop-stats-heading" class="coop-stats-heading">{{ __('dashboard.scope_indicators') }}</h2>
        <div class="coop-stats" aria-label="{{ __('dashboard.scope_indicators') }}">
        @if($user->cooperative && $user->can('view', $user->cooperative))
            <a class="coop-stat-card coop-stat-link" href="{{ route('backoffice.cooperatives.show', auth()->user()->cooperative_id) }}" aria-label="{{ __('dashboard.my_coop') }} — {{ __('dashboard.open_profile') }}">
                <span class="coop-stat-icon" aria-hidden="true">⌂</span>
                <span class="coop-stat-label">{{ __('dashboard.my_coop') }}</span>
                <strong>{{ $cooperativeTotal }}</strong>
                <small>{{ __('dashboard.my_accessible_coops') }}</small>
                <span class="coop-stat-action">{{ __('dashboard.open_profile') }} →</span>
            </a>
        @elseif(auth()->user()->can('viewAny', \App\Domains\Cooperatives\Models\Cooperative::class))
            <a class="coop-stat-card coop-stat-link" href="{{ route('backoffice.cooperatives.index') }}">
                <span class="coop-stat-icon" aria-hidden="true">⌂</span>
                <span class="coop-stat-label">{{ __('dashboard.accessible_coops') }}</span>
                <strong>{{ $cooperativeTotal }}</strong>
                <small>{{ __('dashboard.my_accessible_coops') }}</small>
                <span class="coop-stat-action">{{ __('dashboard.view') }} →</span>
            </a>
        @else
            <article class="coop-stat-card coop-stat-card-static"><span class="coop-stat-icon" aria-hidden="true">⌂</span><span class="coop-stat-label">{{ __('dashboard.my_coop') }}</span><strong>{{ $cooperativeTotal }}</strong><small>{{ __('dashboard.my_accessible_coops') }}</small></article>
        @endif
        @can('viewAny', \App\Domains\Identity\Users\Models\User::class)
            <a class="coop-stat-card coop-stat-link" href="{{ route('backoffice.users.index') }}" aria-label="{{ __('navigation.users') }} — {{ __('user_management.accessible_users') }}">
                <span class="coop-stat-icon" aria-hidden="true">♙</span>
                <span class="coop-stat-label">{{ __('navigation.users') }}</span>
                <strong>{{ $userTotal }}</strong>
                <small>{{ __('dashboard.unverified_emails') }} : {{ $unverifiedUsers }}</small>
                <small>{{ __('dashboard.user_directory_scope_notice') }}</small>
                <span class="coop-stat-action">{{ __('user_management.accessible_users') }} →</span>
            </a>
        @else
            <article class="coop-stat-card coop-stat-card-static" aria-label="{{ __('dashboard.user_count_card_aria') }}">
                <span class="coop-stat-icon" aria-hidden="true">♙</span>
                <span class="coop-stat-label">{{ __('navigation.users') }}</span>
                <strong>{{ $userTotal }}</strong>
                <small>{{ __('dashboard.unverified_emails') }} : {{ $unverifiedUsers }}</small>
                <small>{{ __('dashboard.user_directory_scope_notice') }}</small>
            </article>
        @endcan
        @can('viewAny', \App\Domains\Catalog\Models\Catalog::class)
        <a class="coop-stat-card coop-stat-link" href="{{ route('backoffice.catalogs.index', ['cooperative' => auth()->user()->cooperative_id]) }}">
            <span class="coop-stat-icon" aria-hidden="true">▤</span>
            <span class="coop-stat-label">{{ __('dashboard.catalogues') }}</span>
            <strong>{{ $catalogTotal }}</strong>
            <small>{{ __('dashboard.active') }} : {{ $activeCatalogTotal }}</small>
            <span class="coop-stat-action">{{ __('dashboard.view_catalogues') }} →</span>
        </a>
        @endcan
        @can('viewAny', \App\Domains\Products\Models\Product::class)
        <a class="coop-stat-card coop-stat-link" href="{{ route('backoffice.products.index', ['cooperative' => auth()->user()->cooperative_id]) }}">
            <span class="coop-stat-icon" aria-hidden="true">◇</span>
            <span class="coop-stat-label">{{ __('dashboard.products') }}</span>
            <strong>{{ $productTotal }}</strong>
            <small>{{ __('dashboard.active') }} : {{ $activeProductTotal }}</small>
            <span class="coop-stat-action">{{ __('dashboard.view_products') }} →</span>
        </a>
        @endcan
        @can('viewAny', \App\Domains\Categories\Models\Category::class)
        <a class="coop-stat-card coop-stat-link" href="{{ route('backoffice.categories.index', ['cooperative' => auth()->user()->cooperative_id]) }}">
            <span class="coop-stat-icon" aria-hidden="true">▦</span>
            <span class="coop-stat-label">{{ __('dashboard.categories_available') }}</span>
            <strong>{{ $categoryTotal }}</strong>
            <small>{{ __('dashboard.active_categories') }} : {{ $activeCategoryTotal }}</small>
            <span class="coop-stat-action">{{ __('dashboard.view_categories') }} →</span>
        </a>
        @endcan
        </div>
    </section>

    <section class="coop-workspace-section">
        <div class="coop-section-heading">
            <div>
                <h2>{{ __('dashboard.quick_access') }}</h2>
                <p>{{ __('dashboard.management_tasks') }}</p>
            </div>
        </div>
        <div class="coop-shortcuts">
            @if($user->cooperative && $user->can('update', $user->cooperative))
            <a class="coop-shortcut" href="{{ route('backoffice.cooperatives.edit', auth()->user()->cooperative_id) }}">
                <span class="coop-shortcut-icon" aria-hidden="true">✎</span>
                <span><strong>{{ __('dashboard.manage_own_storefront') }}</strong><small>{{ __('dashboard.edit_storefront_information') }}</small></span>
                <span class="coop-arrow" aria-hidden="true">→</span>
            </a>
            @endif
            @if(auth()->user()->cooperative_id && auth()->user()->can('view', auth()->user()->cooperative))
            <a class="coop-shortcut" href="{{ route('backoffice.cooperatives.show', auth()->user()->cooperative_id) }}">
                <span class="coop-shortcut-icon" aria-hidden="true">⌂</span>
                <span><strong>{{ __('dashboard.my_coop') }}</strong><small>{{ __('navigation.cooperative_sheet') }}</small></span>
                <span class="coop-arrow" aria-hidden="true">→</span>
            </a>
            @endif
            @can('viewAny', \App\Domains\Identity\Users\Models\User::class)
                <a class="coop-shortcut" href="{{ route('backoffice.users.index') }}">
                    <span class="coop-shortcut-icon" aria-hidden="true">♙</span>
                    <span><strong>{{ __('navigation.users') }}</strong><small>{{ __('user_management.accessible_users') }}</small></span>
                    <span class="coop-arrow" aria-hidden="true">→</span>
                </a>
            @endcan
            @can('viewAny', \App\Domains\Products\Models\Product::class)
            <a class="coop-shortcut" href="{{ route('backoffice.products.index', ['cooperative' => auth()->user()->cooperative_id]) }}">
                <span class="coop-shortcut-icon" aria-hidden="true">◇</span>
                <span><strong>{{ __('dashboard.products') }}</strong><small>{{ __('navigation.products') }}</small></span>
                <span class="coop-arrow" aria-hidden="true">→</span>
            </a>
            @endcan
            @if(auth()->user()->hasPermission('inventory.stock.view'))
            <a class="coop-shortcut" href="{{ route('backoffice.inventory.index') }}">
                <span class="coop-shortcut-icon" aria-hidden="true">▤</span>
                <span><strong>{{ __('dashboard.manage_stock') }}</strong><small>{{ __('navigation.inventory') }}</small></span>
                <span class="coop-arrow" aria-hidden="true">→</span>
            </a>
            @endif
            @if(auth()->user()->hasPermission('inventory.security_reports.view'))
            <a class="coop-shortcut" href="{{ route('inventory.security-reports.index') }}">
                <span class="coop-shortcut-icon" aria-hidden="true">⚑</span>
                <span><strong>{{ __('dashboard.stock_security_reports') }}</strong><small>{{ __('dashboard.view_available_reports') }}</small></span>
                <span class="coop-arrow" aria-hidden="true">→</span>
            </a>
            @endif
            <a class="coop-shortcut" href="{{ route('backoffice.orders.cooperative.index') }}">
                <span class="coop-shortcut-icon" aria-hidden="true">▣</span>
                <span><strong>{{ __('dashboard.process_orders') }}</strong><small>{{ __('navigation.all_orders') }}</small></span>
                <span class="coop-arrow" aria-hidden="true">→</span>
            </a>
            @can('finance.invoices.view')
                <a class="coop-shortcut" href="{{ route('backoffice.finance.invoices.index') }}">
                    <span class="coop-shortcut-icon" aria-hidden="true">▧</span>
                    <span><strong>{{ __('finance.invoices') }}</strong><small>{{ __('navigation.invoices') }}</small></span>
                    <span class="coop-arrow" aria-hidden="true">→</span>
                </a>
            @endcan
        </div>
    </section>

    <section class="coop-workspace-section coop-cooperatives-section">
        <div class="coop-section-heading">
            <div>
                <h2>{{ $cooperativeTotal === 1 ? __('dashboard.my_coop') : __('dashboard.my_accessible_coops') }}</h2>
                <p>{{ __('dashboard.access_policy_note') }}</p>
            </div>
            @can('viewAny', \App\Domains\Cooperatives\Models\Cooperative::class)
            <a class="coop-text-link" href="{{ route('backoffice.cooperatives.index') }}">{{ __('dashboard.open_profile') }} →</a>
            @endcan
        </div>
        @if($cooperatives->isEmpty())
            <div class="coop-empty-state">{{ __('dashboard.no_coops_associated') }}</div>
        @else
            <div class="coop-table-wrap">
                <table>
                    <thead><tr><th>{{ __('dashboard.cooperative') }}</th><th>{{ __('dashboard.status') }}</th><th>{{ __('dashboard.access') }}</th><th>{{ __('storefront.view_cooperative_storefront') }}</th></tr></thead>
                    <tbody>
                        @foreach($cooperatives as $cooperative)
                            <tr>
                                <td><strong>{{ $cooperative->localized_name }}</strong></td>
                                <td><span class="badge">{{ __('dashboard.status_'.$cooperative->status->value) }}</span></td>
                                <td>
                                    @can('view', $cooperative)
                                        <a class="coop-text-link" href="{{ route('backoffice.cooperatives.show', $cooperative) }}">{{ __('dashboard.open_profile') }} →</a>
                                    @else
                                        <span class="muted">—</span>
                                    @endcan
                                </td>
                                <td>
                                    @if($cooperative->status->value === 'active' && $cooperative->marketplace_published_at)
                                        <a class="coop-text-link" href="{{ route('storefront.cooperatives.show', ['locale' => app()->getLocale(), 'cooperative' => $cooperative]) }}">{{ __('storefront.view_cooperative_storefront') }} →</a>
                                    @else
                                        <span class="muted">{{ __('storefront.storefront_not_published') }}</span>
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

@push('styles')
<style>
.coop-welcome{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:25px;padding:26px 28px;border:1px solid #e3eee7;border-radius:15px;background:linear-gradient(115deg,#fff 0%,#f0faf3 100%)}
.coop-eyebrow{display:block;margin-bottom:9px;color:#16834b;font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase}
.coop-welcome h1{font-size:clamp(25px,3vw,32px);font-weight:750;letter-spacing:-.7px}
.coop-welcome p,.coop-section-heading p{margin:7px 0 0;color:#697780;font-size:14px}
.coop-primary-action{display:inline-flex;align-items:center;gap:12px;white-space:nowrap;padding:12px 17px}
.coop-stats-section{margin-bottom:25px}
.coop-stats-heading{margin:0 0 13px;color:#263b31;font-size:18px;font-weight:750}
.coop-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:15px;margin-bottom:25px}
.coop-stat-card{position:relative;display:flex;min-width:0;min-height:155px;flex-direction:column;align-items:flex-start;gap:8px;padding:19px;border:1px solid #e7ecef;border-radius:13px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.025)}
.coop-stat-link{color:inherit;text-decoration:none;transition:transform .15s,border-color .15s,box-shadow .15s}
.coop-stat-link:hover,.coop-stat-link:focus-visible{transform:translateY(-2px);border-color:#a8d9bb;box-shadow:0 7px 18px rgba(15,23,42,.07);text-decoration:none;outline-offset:3px}
.coop-stat-card-static{cursor:default}
.coop-stat-action{margin-top:auto;color:#16834b;font-size:12px;font-weight:750}
.coop-stat-icon,.coop-shortcut-icon{display:grid;width:36px;height:36px;place-items:center;border-radius:10px;background:#eaf8f0;color:#16934e;font-size:20px}
.coop-stat-label{color:#62707a;font-size:13px}
.coop-stat-card strong{color:#182b23;font-size:29px;line-height:1.1}
.coop-stat-card small{color:#7b8790;font-size:12px}
.coop-workspace-section{margin-bottom:23px;padding:22px;border:1px solid #e7ecef;border-radius:14px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.025)}
.coop-section-heading{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:17px}
.coop-section-heading h2{margin:0;color:#182b23;font-size:18px;font-weight:750}
.coop-shortcuts{display:grid;grid-template-columns:repeat(auto-fit,minmax(225px,1fr));gap:13px}
.coop-shortcut{display:flex;align-items:flex-start;gap:13px;min-width:0;min-height:112px;padding:17px;border:1px solid #e8eef0;border-radius:13px;background:#fff;color:#25342e;text-decoration:none;transition:transform .15s,background .15s,border-color .15s,box-shadow .15s}
.coop-shortcut:hover,.coop-shortcut:focus-visible{transform:translateY(-2px);border-color:#a8d9bb;background:#f7fcf8;box-shadow:0 7px 18px rgba(15,23,42,.06);text-decoration:none;outline:3px solid rgba(22,131,75,.14);outline-offset:2px}
.coop-shortcut>span:nth-child(2){display:flex;min-width:0;flex:1;flex-direction:column;gap:7px;padding-top:2px}
.coop-shortcut strong{font-size:14px}
.coop-shortcut small{color:#75818a;font-size:12px}
.coop-arrow{color:#16934e;font-size:18px}
.coop-text-link{color:#16834b;font-size:13px;font-weight:700}
.coop-empty-state{padding:30px;text-align:center;color:#75818a;background:#f8faf9;border-radius:10px}
.coop-table-wrap{max-width:100%;overflow-x:auto}
.coop-table-wrap table{width:100%;border-collapse:collapse}
.coop-table-wrap th,.coop-table-wrap td{padding:13px 12px;border-bottom:1px solid #edf0f2;text-align:left}
.coop-table-wrap th{background:#f8faf9;color:#697780;font-size:12px;font-weight:700}
.coop-table-wrap td{font-size:13px}
@media(max-width:1100px){.coop-stats{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:768px){.coop-welcome{align-items:flex-start;flex-direction:column;padding:20px}.coop-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.coop-workspace-section{padding:16px}}
@media(max-width:480px){.coop-stats{gap:9px}.coop-stat-card{min-height:135px;padding:13px}.coop-stat-card strong{font-size:25px}.coop-shortcuts{grid-template-columns:minmax(0,1fr)}.coop-section-heading{align-items:flex-start;flex-direction:column}}
</style>
@endpush
