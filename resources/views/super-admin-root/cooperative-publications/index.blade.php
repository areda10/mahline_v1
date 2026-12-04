@extends('layouts.root')

@section('title', '{{ __('cooperative_publications.title') }}')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('cooperative_publications.title') }}</h1>
            <p class="muted">{{ __('cooperative_publications.intro') }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.index') }}">{{ __('cooperative_publications.manage_cooperatives') }}</a>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('root.backoffice.cooperative-publications.index') }}" class="form-grid">
            <label>
                {{ __('cooperative_publications.visibility') }}
                <select name="visibility">
                    <option value="all" @selected(($filter['visibility'] ?? 'all') === 'all')>{{ __('cooperative_publications.all') }}</option>
                    <option value="published" @selected(($filter['visibility'] ?? '') === 'published')>{{ __('cooperative_publications.published') }}</option>
                    <option value="unpublished" @selected(($filter['visibility'] ?? '') === 'unpublished')>{{ __('cooperative_publications.unpublished') }}</option>
                </select>
            </label>
            <label>
                {{ __('cooperative_publications.cooperative_status') }}
                <select name="status">
                    <option value="">{{ __('cooperative_publications.all_statuses') }}</option>
                    @foreach (['pending' => '{{ __('cooperative_publications.statuses.pending') }}', 'active' => '{{ __('cooperative_publications.statuses.active') }}', 'inactive' => '{{ __('cooperative_publications.statuses.inactive') }}', 'suspended' => '{{ __('cooperative_publications.statuses.suspended') }}', 'archived' => '{{ __('cooperative_publications.statuses.archived') }}'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filter['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="button" type="submit">{{ __('cooperative_publications.filter') }}</button>
                <a class="button button-secondary" href="{{ route('root.backoffice.cooperative-publications.index') }}">{{ __('cooperative_publications.reset') }}</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('cooperative_publications.cooperative') }}</th>
                        <th>{{ __('cooperative_publications.status') }}</th>
                        <th>{{ __('cooperative_publications.public_visibility') }}</th>
                        <th>{{ __('cooperative_publications.address') }}</th>
                        <th>{{ __('cooperative_publications.root_approval') }}</th>
                        <th>{{ __('cooperative_publications.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cooperatives as $cooperative)
                        <tr>
                            <td>
                                <strong>{{ $cooperative->name }}</strong>
                                <div class="muted">{{ $cooperative->email }}</div>
                                <div class="muted">{{ $cooperative->phone }}</div>
                            </td>
                            <td><span class="badge">{{ $cooperative->status->value }}</span></td>
                            <td>
                                @if ($cooperative->marketplace_published_at)
                                    <span class="badge">{{ __('cooperative_publications.published') }}</span>
                                @else
                                    <span class="badge badge-inactive">{{ __('cooperative_publications.unpublished') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($cooperative->address)
                                    {{ $cooperative->address->street }}, {{ $cooperative->address->city }}
                                @else
                                    <span class="muted">{{ __('cooperative_publications.not_provided') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($cooperative->marketplace_published_at)
                                    {{ $cooperative->marketplace_published_at->format('d/m/Y H:i') }}
                                    <div class="muted">{{ $cooperative->publisher?->display_name ?? $cooperative->publisher?->email ?? 'Compte Root' }}</div>
                                @else
                                    <span class="muted">{{ __('cooperative_publications.no_approval') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($cooperative->marketplace_published_at)
                                    <form method="POST" action="{{ route('root.backoffice.cooperative-publications.unpublish', $cooperative) }}" onsubmit="return confirm('{{ __('cooperative_publications.confirm_unpublish') }}');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-danger button-small" type="submit">{{ __('cooperative_publications.unpublish') }}</button>
                                    </form>
                                @elseif ($cooperative->status === \App\Domains\Cooperatives\Enums\CooperativeStatus::ACTIVE)
                                    <form method="POST" action="{{ route('root.backoffice.cooperative-publications.publish', $cooperative) }}" onsubmit="return confirm('{{ __('cooperative_publications.confirm_publish') }}');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-small" type="submit">{{ __('cooperative_publications.publish') }}</button>
                                    </form>
                                @else
                                    <span class="muted">{{ __('cooperative_publications.activation_required') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">{{ __('cooperative_publications.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $cooperatives->links() }}</div>
    </section>
@endsection
