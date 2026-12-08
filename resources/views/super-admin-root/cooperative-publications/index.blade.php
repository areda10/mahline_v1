@extends('layouts.root')

@section('title', __('cooperative_publications.title'))

@section('content')
    @push('styles')
        <style>
            .cooperative-publications-card th,.cooperative-publications-card td{text-align:start}
            .cooperative-publications-filter{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:end}
            .cooperative-publications-filter>label{display:grid;gap:7px;min-width:0}
            .cooperative-publications-filter select{width:100%;min-width:0}
            .cooperative-publications-filter .actions{display:flex;flex-wrap:wrap;gap:9px;margin:0}
            .cooperative-publications-card .table-wrap{max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
            .cooperative-publications-card table{min-width:900px}
            .cooperative-publications-card td form{margin:0}
            .cooperative-publications-card .button{white-space:normal}
            @media(max-width:700px){
                .cooperative-publications-filter{grid-template-columns:minmax(0,1fr);gap:12px}
                .cooperative-publications-filter .actions>*{flex:1 1 130px}
                .cooperative-publications-card{padding:14px}
            }
        </style>
    @endpush
    <div class="page-header">
        <div>
            <h1>{{ __('cooperative_publications.title') }}</h1>
            <p class="muted">{{ __('cooperative_publications.intro') }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('root.backoffice.cooperatives.index') }}">{{ __('cooperative_publications.manage_cooperatives') }}</a>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('root.backoffice.cooperative-publications.index') }}" class="cooperative-publications-filter">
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
                    @foreach (['pending', 'active', 'inactive', 'suspended', 'archived'] as $value)
                        <option value="{{ $value }}" @selected(($filter['status'] ?? '') === $value)>{{ __('cooperative_publications.statuses.'.$value) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="actions">
                <button class="button" type="submit">{{ __('cooperative_publications.filter') }}</button>
                <a class="button button-secondary" href="{{ route('root.backoffice.cooperative-publications.index') }}">{{ __('cooperative_publications.reset') }}</a>
            </div>
        </form>
    </section>

    <section class="card cooperative-publications-card">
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
                                <strong>{{ $cooperative->localized_name }}</strong>
                                <div class="muted">{{ $cooperative->email }}</div>
                                <div class="muted">{{ $cooperative->phone }}</div>
                            </td>
                            <td><span class="badge">{{ __('cooperative_publications.statuses.'.$cooperative->status->value) }}</span></td>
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
                                    <div class="muted">{{ $cooperative->publisher?->display_name ?? $cooperative->publisher?->email ?? __('cooperative_publications.root_account') }}</div>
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
