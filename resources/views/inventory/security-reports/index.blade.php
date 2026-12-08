@extends(auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('operations.security_reports'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('operations.security_reports') }}</h1>
        <p class="muted">{{ __('operations.security_reports_intro') }}</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif

@if($cooperatives->isNotEmpty())
<section class="card security-report-create-panel">
    <div>
        <h2>{{ __('operations.security_report_create') }}</h2>
        <p class="muted">{{ __('operations.security_report_create_help') }}</p>
    </div>
    <div class="security-report-create-links">
        @foreach($cooperatives as $cooperative)
            <a class="button button-secondary" href="{{ route('inventory.security-reports.create', ['cooperativeId' => $cooperative->getKey()]) }}">
                {{ __('operations.security_report_create_for') }} {{ $cooperative->name }}
            </a>
        @endforeach
    </div>
</section>
@endif

<section class="card">
    <div class="page-header security-report-list-heading">
        <div><h2>{{ __('operations.security_report_list') }}</h2><p class="muted">{{ trans_choice('operations.security_report_count', $reports->count(), ['count' => $reports->count()]) }}</p></div>
    </div>
    @if($reports->isEmpty())
        <div class="empty">{{ __('operations.security_report_empty') }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>{{ __('operations.security_report_category') }}</th>
                    <th>{{ __('operations.security_report_urgency') }}</th>
                    <th>{{ __('operations.status') }}</th>
                    <th>{{ __('operations.security_report_created_at') }}</th>
                    <th>{{ __('operations.actions') }}</th>
                </tr></thead>
                <tbody>
                @foreach($reports as $report)
                    <tr>
                        <td><strong>{{ $report->category }}</strong><div class="muted security-report-description">{{ \Illuminate\Support\Str::limit($report->description, 100) }}</div></td>
                        <td>{{ __('operations.security_report_urgency_'.$report->urgency) }}</td>
                        <td><span class="badge">{{ __('operations.security_report_status_'.$report->status) }}</span></td>
                        <td>{{ $report->created_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                        <td><a class="button button-secondary button-small" href="{{ route('inventory.security-reports.show', ['reportId' => $report->getKey()]) }}">{{ __('operations.view') }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@push('styles')
<style>
.security-report-create-panel{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;flex-wrap:wrap}
.security-report-create-panel h2,.security-report-list-heading h2{margin:0 0 6px}
.security-report-create-panel p,.security-report-list-heading p{margin:0}
.security-report-create-links{display:flex;flex-wrap:wrap;gap:10px}
.security-report-description{max-width:460px;margin-top:4px;overflow-wrap:anywhere}
@media(max-width:640px){.security-report-create-panel{padding:16px}.security-report-create-links{width:100%;display:grid;grid-template-columns:minmax(0,1fr)}.security-report-create-links .button{width:100%;white-space:normal}.security-report-list-heading{margin-bottom:12px}}
</style>
@endpush
@endsection
