@extends('layouts.root')

@section('title', __('user_management.title'))

@section('content')
@push('styles')
<style>
.root-users-filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px;align-items:end}
.root-users-filter-grid .field{min-width:0}
.root-users-filter-grid .actions{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:8px}
.root-users-table{width:100%;border-collapse:collapse}
.root-users-table th,.root-users-table td{padding:12px;vertical-align:top;text-align:start;overflow-wrap:anywhere}
.root-users-table td:last-child form,.root-users-table td:last-child .actions{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0}
@media(max-width:680px){
 .root-users-table-wrap{overflow:visible}
 .root-users-table{display:block;width:100%;min-width:0!important}
 .root-users-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
 .root-users-table tbody{display:grid;gap:12px}
 .root-users-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;padding:14px;border:1px solid #e2eae5;border-radius:12px;background:#fff}
 .root-users-table tbody td{display:grid;grid-template-columns:minmax(0,34%) minmax(0,1fr);gap:8px;padding:4px 0;border:0;min-width:0}
 .root-users-table tbody td:before{content:attr(data-label);font-size:12px;font-weight:700;color:#65776d}
 .root-users-table tbody td:last-child{display:flex;flex-direction:column;align-items:stretch;border-top:1px solid #e2eae5;padding-top:10px}
 .root-users-table tbody td:last-child:before{margin-bottom:4px}
 .root-users-table tbody td:last-child form,.root-users-table tbody td:last-child .actions{display:flex;flex-direction:column;width:100%;margin:0}
 .root-users-table tbody td:last-child button,.root-users-table tbody td:last-child a.button{width:100%;min-height:44px}
 .root-users-filter-grid .actions{display:grid;grid-template-columns:1fr}
 .root-users-filter-grid .actions>*{width:100%}
}
</style>
@endpush


<div class="page-header">
    <div>
        <h1>{{ __('user_management.title') }}</h1>
        <p class="muted">{{ __('user_management.root_index_intro') }}</p>
    </div>
    @can('create', \App\Domains\Identity\Users\Models\User::class)
        <a class="button" href="{{ route('root.backoffice.users.create') }}">{{ __('user_management.create_user') }}</a>
    @endcan
</div>

<section class="card" aria-labelledby="users-filters-heading">
    <h2 id="users-filters-heading">{{ __('user_management.search_filters') }}</h2>

    <form method="GET" action="{{ route('root.backoffice.users.index') }}" class="root-users-filter-grid">
        <div class="field">
            <label for="search">{{ __('user_management.search') }}</label>
            <input
                id="search"
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                placeholder="{{ __('user_management.search_placeholder') }}"
            >
        </div>

        <div class="field">
            <label for="role">{{ __('user_management.role') }}</label>
            <select id="role" name="role">
                <option value="">{{ __('user_management.all_roles') }}</option>
                @foreach($roles as $role)
                    <option value="{{ $role->slug }}" @selected($filters['role'] === $role->slug)>
                        {{ __('identity.roles.'.$role->slug) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="deleted">{{ __('user_management.account_information') }}</label>
            <select id="deleted" name="deleted">
                <option value="0" @selected($filters['deleted'] === '0')>{{ __('user_management.active_accounts') }}</option>
                <option value="1" @selected($filters['deleted'] === '1')>{{ __('user_management.deleted_accounts') }}</option>
            </select>
        </div>

        <div class="field">
            <label for="status">{{ __('user_management.status') }}</label>
            <select id="status" name="status">
                <option value="">{{ __('user_management.all_statuses') }}</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                        {{ __('identity.statuses.'.$status->value) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="actions">
            <button class="button" type="submit">{{ __('user_management.filter') }}</button>
            <a class="button button-secondary" href="{{ route('root.backoffice.users.index') }}">{{ __('user_management.reset') }}</a>
        </div>
    </form>
</section>

<section class="card" aria-labelledby="users-list-heading">
    <div class="page-header">
        <h2 id="users-list-heading">{{ $filters['deleted'] === '1' ? __('user_management.deleted_accounts') : __('user_management.accessible_users') }}</h2>
        <span class="muted">{{ trans_choice('user_management.results', $users->total(), ['count' => $users->total()]) }}</span>
    </div>

    @if($users->isEmpty())
        <div class="empty">{{ __('user_management.no_results') }}</div>
    @else
        <div class="table-wrap root-users-table-wrap">
            <table class="root-users-table">
                <thead>
                    <tr>
                        <th>{{ __('user_management.user') }}</th>
                        <th>{{ __('user_management.email') }}</th>
                        <th>{{ __('user_management.email_verification') }}</th>
                        <th>{{ __('user_management.telephone') }}</th>
                        <th>{{ __('user_management.roles') }}</th>
                        <th>{{ __('user_management.cooperative') }}</th>
                        <th>{{ __('user_management.status') }}</th>
                        <th>{{ __('user_management.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td data-label="{{ __('user_management.user') }}">
                                @if($user->trashed())
                                    <strong>{{ $user->display_name }}</strong>
                                    <div class="muted">{{ $user->first_name }} {{ $user->last_name }}</div>
                                    <div class="muted">{{ __('user_management.root_deleted_on') }} {{ $user->deleted_at?->format('d/m/Y H:i') }}</div>
                                @else
                                    <a href="{{ route('root.backoffice.users.show', $user) }}">
                                        <strong>{{ $user->display_name }}</strong>
                                    </a>
                                    <div class="muted">{{ $user->first_name }} {{ $user->last_name }}</div>
                                @endif
                            </td>
                            <td data-label="{{ __('user_management.email') }}">{{ $user->email }}</td>
                            <td data-label="{{ __('user_management.email_verification') }}">
                                @if($user->email_verified_at !== null)
                                    <span class="badge">{{ __('user_management.root_email_verified') }}</span>
                                @else
                                    <span class="badge">{{ __('user_management.root_email_pending') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('user_management.telephone') }}">{{ $user->telephone }}</td>
                            <td data-label="{{ __('user_management.roles') }}">
                                @forelse($user->roles as $role)
                                    <span class="badge">{{ __('identity.roles.'.$role->slug) }}</span>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td data-label="{{ __('user_management.cooperative') }}">{{ $user->cooperative?->name ?? __('user_management.no_cooperative') }}</td>
                            <td data-label="{{ __('user_management.status') }}"><span class="badge">{{ __('identity.statuses.'.$user->status->value) }}</span></td>
                            <td data-label="{{ __('user_management.action') }}">
                                @can('activateAndVerify', $user)
                                    <form method="POST" action="{{ route('root.backoffice.users.activate-and-verify', $user) }}"
                                          onsubmit="return confirm(__('user_management.root_activate_verify_confirm'));">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button" type="submit">{{ __('user_management.root_activate_verify') }}</button>
                                    </form>
                                @endcan
                                @can('activateAndVerify', $user)
                                    <form method="POST" action="{{ route('root.backoffice.users.activate-and-verify-genpass', $user) }}"
                                          onsubmit="return confirm(__('user_management.root_genpass_confirm'));">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-secondary" type="submit">{{ __('user_management.root_genpass') }}</button>
                                    </form>
                                @endcan
                                @if($user->roles->contains('slug', 'customer'))
                                    @can('activate', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.activate', $user) }}"
                                              onsubmit="return confirm(__('user_management.root_customer_reactivate_confirm'));">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button" type="submit">{{ __('user_management.root_customer_reactivate') }}</button>
                                        </form>
                                    @endcan
                                @endif
                                @if($user->roles->contains('slug', 'customer'))
                                    @can('archive', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.archive', $user) }}"
                                              onsubmit="return confirm('Archiver ce compte client ? Ses sessions et ses jetons seront révoqués.');">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button button-secondary" type="submit">{{ __('user_management.archive') }}</button>
                                        </form>
                                    @endcan
                                    @can('restore', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.restore', $user) }}"
                                              onsubmit="return confirm('Restaurer ce compte client en attente ? Une nouvelle activation sera nécessaire.');">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button" type="submit">{{ __('user_management.restore_account') }}</button>
                                        </form>
                                    @endcan
                                @endif
                                @can('deactivate', $user)
                                    <form method="POST" action="{{ route('root.backoffice.users.deactivate', $user) }}"
                                          onsubmit="return confirm(__('user_management.confirm_deactivate'));">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-secondary" type="submit">{{ __('user_management.root_disable') }}</button>
                                    </form>
                                @endcan
                                @can('suspend', $user)
                                    <form method="POST" action="{{ route('root.backoffice.users.suspend', $user) }}"
                                          onsubmit="return confirm(__('user_management.confirm_suspend'));">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-secondary" type="submit">{{ __('user_management.suspend') }}</button>
                                    </form>
                                @endcan
                                @if($user->trashed())
                                    @can('restoreDeleted', $user)
                                        <form method="POST" action="{{ route('root.backoffice.users.restore-deleted', $user->getKey()) }}"
                                              onsubmit="return confirm(__('user_management.restore_confirmation'));">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button" type="submit">{{ __('user_management.restore') }}</button>
                                        </form>
                                    @endcan
                                @elseif($user->roles->contains('slug', 'super_admin_root'))
                                    <span class="muted">{{ __('user_management.root_protected') }}</span>
                                @elseif($user->roles->contains('slug', 'customer'))
                                    <span class="muted">{{ __('user_management.root_read_only') }}</span>
                                @else
                                    <div class="actions">
                                        <a class="button button-secondary" href="{{ route('root.backoffice.users.show', $user) }}">{{ __('user_management.view') }}</a>
                                        @if($user->roles->contains('slug', 'super_admin'))
                                            @can('viewAssignments', $user)
                                                <a class="button" href="{{ route('root.backoffice.users.cooperatives.index', ['superAdmin' => $user]) }}">{{ __('user_management.root_assign_coops') }}</a>
                                            @endcan
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $users->links() }}
        </div>
    @endif
</section>
@endsection
