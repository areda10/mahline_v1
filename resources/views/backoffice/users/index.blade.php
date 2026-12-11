@extends(auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : 'layouts.admin')

@section('title', __('user_management.title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('user_management.title') }}</h1>
        <p class="muted">{{ __('user_management.index_intro') }}</p>
    </div>
    @can('create', \App\Domains\Identity\Users\Models\User::class)
        <a class="button" href="{{ route('backoffice.users.create') }}">{{ __('user_management.create_user') }}</a>
    @endcan
</div>

<section class="card" aria-labelledby="users-filters-heading">
    <h2 id="users-filters-heading">{{ __('user_management.search_filters') }}</h2>

    <form method="GET" action="{{ route('backoffice.users.index') }}">
        <div class="users-filter-grid">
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

        </div>
        <div class="actions users-filter-actions">
            <button class="button" type="submit">{{ __('user_management.filter') }}</button>
            <a class="button button-secondary" href="{{ route('backoffice.users.index') }}">{{ __('user_management.reset') }}</a>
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
        <div class="table-wrap">
            <table>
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
                            <td>
                                @if($user->trashed())
                                    <strong>{{ $user->display_name }}</strong>
                                    <div class="muted">{{ $user->first_name }} {{ $user->last_name }}</div>
                                    <div class="muted">{{ __('user_management.deleted_at') }} {{ $user->deleted_at?->format('d/m/Y H:i') }}</div>
                                @else
                                    <a href="{{ route('backoffice.users.show', $user) }}">
                                        <strong>{{ $user->display_name }}</strong>
                                    </a>
                                    <div class="muted">{{ $user->first_name }} {{ $user->last_name }}</div>
                                @endif
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if($user->email_verified_at !== null)
                                    <span class="badge">{{ __('user_management.verified') }}</span>
                                @else
                                    <span class="badge">{{ __('user_management.unverified') }}</span>
                                @endif
                            </td>
                            <td>{{ $user->telephone }}</td>
                            <td>
                                @forelse($user->roles as $role)
                                    <span class="badge">{{ __('identity.roles.'.$role->slug) }}</span>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>{{ $user->cooperative?->name ?? __('user_management.no_cooperative') }}</td>
                            <td><span class="badge">{{ __('identity.statuses.'.$user->status->value) }}</span></td>
                            <td>
                                @if($user->trashed())
                                    @can('restoreDeleted', $user)
                                        <form method="POST" action="{{ route('backoffice.users.restore-deleted', $user->getKey()) }}"
                                              onsubmit="return confirm(@json(__('user_management.restore_confirmation')));">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button" type="submit">{{ __('user_management.restore') }}</button>
                                        </form>
                                    @endcan
                                @else
                                    <a class="button button-secondary" href="{{ route('backoffice.users.show', $user) }}">{{ __('user_management.view') }}</a>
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

@push('styles')
<style>
.users-filter-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;align-items:end}
.users-filter-grid .field{min-width:0;margin:0}
.users-filter-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
@media(max-width:760px){.users-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
@media(max-width:520px){.users-filter-grid{grid-template-columns:minmax(0,1fr)}.users-filter-actions>*{flex:1 1 auto}}
</style>
@endpush
