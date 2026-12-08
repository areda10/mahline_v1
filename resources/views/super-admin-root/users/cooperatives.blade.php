@extends('layouts.root')

@section('title', __('root.assignment_title'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('root.assignment_title') }}</h1>
        <p class="muted">
            {{ __('root.assignment_title') }} —
            <strong>{{ $superAdmin->display_name }}</strong>
            ({{ $superAdmin->email }})
        </p>
    </div>
    <a class="button button-secondary" href="{{ route('root.backoffice.dashboard') }}">{{ __('root.back_dashboard') }}</a>
</div>

@if($superAdmin->status)
    <p class="muted">{{ __('identity.statuses.'.$superAdmin->status->value) }} : {{ $superAdmin->status->value }}</p>
@endif

<section class="card" aria-labelledby="assigned-cooperatives-heading">
    <h2 id="assigned-cooperatives-heading">{{ __('root.assigned_coops') }}</h2>

    @if($cooperatives->isEmpty())
        <div class="empty">{{ __('root.none_assigned') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('root.cooperative_label') }}</th>
                        <th>{{ __('root.address') }}</th>
                        <th>{{ __('root.email') }}</th>
                        <th>{{ __('root.telephone') }}</th>
                        <th>{{ __('root.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cooperatives as $cooperative)
                        <tr>
                            <td><strong>{{ $cooperative->name }}</strong></td>
                            <td>
                                @if($cooperative->address)
                                    {{ $cooperative->address->address_line_1 }}
                                    @if($cooperative->address->address_line_2)
                                        , {{ $cooperative->address->address_line_2 }}
                                    @endif
                                    — {{ $cooperative->address->city }}
                                    @if($cooperative->address->country)
                                        , {{ $cooperative->address->country->name }}
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $cooperative->email ?? '—' }}</td>
                            <td>{{ $cooperative->phone ?? '—' }}</td>
                            <td>
                                @can('unassignCooperative', [$superAdmin, (string) $cooperative->getKey()])
                                    <form method="POST"
                                          action="{{ route('root.backoffice.users.cooperatives.destroy', ['superAdmin' => $superAdmin, 'cooperative' => $cooperative]) }}"
                                          onsubmit="return confirm(__('root.remove_assignment_confirm'));">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-danger button-small" type="submit">
                                            {{ __('root.remove') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="muted">{{ __('root.not_authorized') }}</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $cooperatives->links() }}
        </div>
    @endif
</section>

<section class="card" aria-labelledby="available-cooperatives-heading">
    <h2 id="available-cooperatives-heading">{{ __('root.available_coops') }}</h2>
    <p class="muted">{{ __('root.available_coops_note') }}</p>

    @if($availableCooperatives->isEmpty())
        <div class="empty">{{ __('root.none_available') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('root.cooperative_label') }}</th>
                        <th>{{ __('root.address') }}</th>
                        <th>{{ __('root.email') }}</th>
                        <th>{{ __('root.telephone') }}</th>
                        <th>{{ __('root.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($availableCooperatives as $cooperative)
                        <tr>
                            <td><strong>{{ $cooperative->name }}</strong></td>
                            <td>
                                @if($cooperative->address)
                                    {{ $cooperative->address->address_line_1 }}
                                    @if($cooperative->address->address_line_2)
                                        , {{ $cooperative->address->address_line_2 }}
                                    @endif
                                    — {{ $cooperative->address->city }}
                                    @if($cooperative->address->country)
                                        , {{ $cooperative->address->country->name }}
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $cooperative->email ?? '—' }}</td>
                            <td>{{ $cooperative->phone ?? '—' }}</td>
                            <td>
                                @can('assignCooperative', [$superAdmin, (string) $cooperative->getKey()])
                                    <form method="POST"
                                          action="{{ route('root.backoffice.users.cooperatives.store', ['superAdmin' => $superAdmin, 'cooperative' => $cooperative]) }}">
                                        @csrf
                                        <button class="button button-small" type="submit">
                                            {{ __('root.assign') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="muted">{{ __('root.not_authorized') }}</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $availableCooperatives->links() }}
        </div>
    @endif
</section>
@endsection
