@extends('layouts.admin')

@section('title', __('membership.title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('membership.title') }}</h1>
        <p class="muted">{{ __('membership.subtitle') }}</p>
    </div>
    @if ($canManage)
        <a class="button" href="{{ route('backoffice.membership.create') }}">{{ __('membership.add_member') }}</a>
    @endif
</div>

<section class="card">
    <form method="GET" action="{{ route('backoffice.membership.index') }}" class="form-grid">
        <div class="field">
            <label for="search">{{ __('membership.search') }}</label>
            <input id="search" type="text" name="search" value="{{ $search }}" placeholder="{{ __('membership.search_placeholder') }}">
        </div>
        <div class="field">
            <label for="status">{{ __('membership.status') }}</label>
            <select id="status" name="status">
                <option value="">{{ __('membership.all_statuses') }}</option>
                @foreach (['pending', 'active', 'suspended', 'resigned', 'excluded'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ __('membership.statuses.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-actions">
            <button class="button" type="submit">{{ __('membership.filter') }}</button>
            <a class="button button-secondary" href="{{ route('backoffice.membership.index') }}">{{ __('membership.reset') }}</a>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th>{{ __('membership.member_number') }}</th>
                <th>{{ __('membership.full_name') }}</th>
                <th>{{ __('membership.telephone') }}</th>
                <th>{{ __('membership.status') }}</th>
                <th>{{ __('membership.requested_on') }}</th>
                <th>{{ __('membership.actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($members as $member)
                <tr>
                    <td>{{ $member->member_number }}</td>
                    <td>{{ $member->first_name }} {{ $member->last_name }}</td>
                    <td>{{ $member->telephone ?: '—' }}</td>
                    <td><span class="badge">{{ __('membership.statuses.'.$member->status) }}</span></td>
                    <td>{{ $member->requested_on?->format('d/m/Y') ?? '—' }}</td>
                    <td><a href="{{ route('backoffice.membership.show', $member->getKey()) }}">{{ __('membership.view') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">{{ __('membership.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $members->links() }}</div>
</section>
@endsection
