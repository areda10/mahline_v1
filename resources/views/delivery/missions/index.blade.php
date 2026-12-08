@extends('layouts.carrier')

@section('title', __('delivery.missions'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('delivery.missions') }}</h1>
        <p class="muted">{{ __('delivery.intro') }}</p>
    </div>
</div>

<div class="mission-stats">
    <a class="mission-stat" href="{{ route('delivery.missions.index', ['status' => 'awaiting_pickup']) }}">
        <span class="mission-stat-label">{{ __('delivery.awaiting_pickup') }}</span>
        <strong>{{ (int) ($counts['awaiting_pickup'] ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.awaiting_pickup_desc') }}</span>
    </a>
    <a class="mission-stat" href="{{ route('delivery.missions.index', ['status' => 'picking']) }}">
        <span class="mission-stat-label">{{ __('delivery.picking') }}</span>
        <strong>{{ (int) ($counts['picking'] ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.picking_desc') }}</span>
    </a>
    <a class="mission-stat" href="{{ route('delivery.missions.index', ['status' => 'delivered']) }}">
        <span class="mission-stat-label">{{ __('delivery.delivered') }}</span>
        <strong>{{ (int) ($counts['delivered'] ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.delivered_desc') }}</span>
    </a>
    <a class="mission-stat" href="{{ route('delivery.missions.index', ['status' => 'cancelled']) }}">
        <span class="mission-stat-label">{{ __('delivery.cancelled') }}</span>
        <strong>{{ (int) ($counts['cancelled'] ?? 0) }}</strong>
        <span class="muted">{{ __('delivery.cancelled_desc') }}</span>
    </a>
</div>

<nav class="mission-tabs" aria-label="{{ __('delivery.categories') }}">
    @foreach($statusLabels as $key => $label)
        <a href="{{ route('delivery.missions.index', array_merge(request()->except('page'), ['status' => $key])) }}"
           class="mission-tab {{ $status === $key ? 'is-active' : '' }}"
           @if($status === $key) aria-current="page" @endif>
            {{ $label }}
            <span>{{ (int) ($counts[$key] ?? 0) }}</span>
        </a>
    @endforeach
</nav>

<div class="card">
    <div class="mission-section-heading">
        <div>
            <h2>{{ $statusLabels[$status] }}</h2>
            <p class="muted">
                @if($status === 'awaiting_pickup')
                    {{ __('delivery.awaiting_pickup_help') }}
                @elseif($status === 'picking')
                    {{ __('delivery.picking_help') }}
                @elseif($status === 'delivered')
                    {{ __('delivery.delivered_help') }}
                @else
                    {{ __('delivery.cancelled_help') }}
                @endif
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('delivery.missions.index') }}" class="mission-filters">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="mission-search">
            <label for="mission-search" >{{ __('delivery.search') }}</label>
            <input id="mission-search" type="search" name="q" value="{{ $search }}"
                   placeholder="{{ __('delivery.search_placeholder') }}">
        </div>
        <div>
            <label for="mission-from">{{ __('delivery.from') }}</label>
            <input id="mission-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div>
            <label for="mission-to">{{ __('delivery.to') }}</label>
            <input id="mission-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="mission-filter-actions">
            <button class="button" type="submit">{{ __('delivery.filter') }}</button>
            <a class="button button-secondary" href="{{ route('delivery.missions.index', ['status' => $status]) }}">{{ __('delivery.reset') }}</a>
        </div>
    </form>
    @error('q')<p class="error">{{ $message }}</p>@enderror
    @error('from')<p class="error">{{ $message }}</p>@enderror
    @error('to')<p class="error">{{ $message }}</p>@enderror

    @if($missions->isEmpty())
        <div class="empty">
            @if($status === 'awaiting_pickup')
                {{ __('delivery.no_awaiting') }}
            @elseif($status === 'picking')
                {{ __('delivery.no_picking') }}
            @elseif($status === 'delivered')
                {{ __('delivery.no_delivered') }}
            @else
                {{ __('delivery.no_cancelled') }}
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('delivery.suborder') }}</th>
                        <th>{{ __('delivery.customer_order') }}</th>
                        <th>{{ __('delivery.customer') }}</th>
                        <th>{{ __('delivery.cooperative') }}</th>
                        <th>{{ __('delivery.status_column') }}</th>
                        <th>{{ $status === 'delivered' ? __('delivery.cod_collected') : __('delivery.cod_to_collect') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($missions as $mission)
                    @php($suborder = $details[(string) $mission->cooperative_order_id] ?? null)
                    <tr>
                        <td><a href="{{ route('delivery.missions.show', $mission) }}"><strong>{{ $suborder?->cooperativeOrderReference }}</strong></a></td>
                        <td>{{ $suborder?->orderReference }}</td>
                        <td>{{ $suborder?->customerName }}<div class="muted">{{ $suborder?->customerTelephone }}</div></td>
                        <td>{{ $suborder?->cooperativeName }}</td>
                        <td><span class="badge">{{ match($mission->status) {'awaiting_pickup' => __('delivery.retrieve'), 'picking' => __('delivery.picking'), 'delivered' => __('delivery.delivered'), 'cancelled' => __('delivery.cancelled'), default => $mission->status} }}</span></td>
                        <td>
                            @if($status === 'delivered' && $mission->cod_collected_amount !== null)
                                {{ mahline_money($mission->cod_collected_amount) }}
                            @else
                                {{ mahline_money($mission->cod_expected_amount) }}
                            @endif
                        </td>
                        <td><a class="button button-small" href="{{ route('delivery.missions.show', $mission) }}">{{ __('delivery.open') }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $missions->links() }}</div>
    @endif
</div>
@endsection
