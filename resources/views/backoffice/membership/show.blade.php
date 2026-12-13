@extends('layouts.admin')

@section('title', __('membership.member_details'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ $member->first_name }} {{ $member->last_name }}</h1>
        <p class="muted">{{ __('membership.member_number') }} : {{ $member->member_number }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('backoffice.membership.index') }}">{{ __('membership.back_to_list') }}</a>
</div>

<section class="card">
    <h2>{{ __('membership.member_details') }}</h2>
    <div class="form-grid">
        <p><strong>{{ __('membership.status') }} :</strong> {{ __('membership.statuses.'.$member->status) }}</p>
        <p><strong>{{ __('membership.telephone') }} :</strong> {{ $member->telephone ?: '—' }}</p>
        <p><strong>{{ __('membership.email') }} :</strong> {{ $member->email ?: '—' }}</p>
        <p><strong>{{ __('membership.requested_on') }} :</strong> {{ $member->requested_on?->format('d/m/Y') ?? '—' }}</p>
        <p><strong>{{ __('membership.admitted_on') }} :</strong> {{ $member->admitted_on?->format('d/m/Y') ?? '—' }}</p>
        <p><strong>{{ __('membership.ended_on') }} :</strong> {{ $member->ended_on?->format('d/m/Y') ?? '—' }}</p>
    </div>
    @if ($member->address)
        <p><strong>{{ __('membership.address') }} :</strong> {{ $member->address }}</p>
    @endif
    @if ($member->status_reason)
        <p><strong>{{ __('membership.last_reason') }} :</strong> {{ $member->status_reason }}</p>
    @endif
</section>

@if (count($allowedTransitions) > 0)
<section class="card">
    <h2>{{ __('membership.change_status') }}</h2>
    <form method="POST" action="{{ route('backoffice.membership.status', $member->getKey()) }}">
        @csrf
        @method('PATCH')
        <div class="form-grid">
            <div class="field">
                <label for="status">{{ __('membership.new_status') }}</label>
                <select id="status" name="status" required>
                    @foreach ($allowedTransitions as $option)
                        <option value="{{ $option }}" @selected(old('status') === $option)>{{ __('membership.statuses.'.$option) }}</option>
                    @endforeach
                </select>
                @error('status')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="reason">{{ __('membership.reason') }}</label>
                <input id="reason" name="reason" type="text" maxlength="500" value="{{ old('reason') }}">
                <p class="muted">{{ __('membership.reason_required_for_status') }}</p>
                @error('reason')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <button class="button" type="submit">{{ __('membership.update_status') }}</button>
    </form>
</section>
@endif

<section class="card">
    <h2>{{ __('membership.status_history') }}</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('membership.date') }}</th><th>{{ __('membership.previous_status') }}</th><th>{{ __('membership.new_status') }}</th><th>{{ __('membership.reason') }}</th></tr></thead>
            <tbody>
            @forelse ($member->statusHistory as $entry)
                <tr>
                    <td>{{ $entry->changed_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $entry->from_status ? __('membership.statuses.'.$entry->from_status) : '—' }}</td>
                    <td>{{ __('membership.statuses.'.$entry->to_status) }}</td>
                    <td>{{ $entry->reason ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">{{ __('membership.no_history') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
