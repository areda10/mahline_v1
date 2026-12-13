@extends(auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('operations.security_report_detail'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('operations.security_report_detail') }}</h1>
        <p class="muted">{{ $report->category }} · {{ $report->created_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('inventory.security-reports.index') }}">{{ __('operations.back_to_security_reports') }}</a>
</div>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="security-report-detail-grid">
    <section class="card">
        <h2>{{ __('operations.security_report_information') }}</h2>
        <dl class="security-report-facts">
            <div><dt>{{ __('operations.security_report_category') }}</dt><dd>{{ $report->category }}</dd></div>
            <div><dt>{{ __('operations.security_report_urgency') }}</dt><dd>{{ __('operations.security_report_urgency_'.$report->urgency) }}</dd></div>
            <div><dt>{{ __('operations.status') }}</dt><dd><span class="badge">{{ __('operations.security_report_status_'.$report->status) }}</span></dd></div>
            <div><dt>{{ __('operations.security_report_reporter_role') }}</dt><dd>{{ $report->reporter_role }}</dd></div>
            <div><dt>{{ __('operations.security_report_order_reference') }}</dt><dd>{{ $report->cooperative_order_id ?: '—' }}</dd></div>
            <div><dt>{{ __('operations.security_report_attachments') }}</dt><dd>{{ $report->attachments->count() }}</dd></div>
        </dl>
        <h3>{{ __('operations.security_report_description') }}</h3>
        <p class="security-report-long-text">{{ $report->description }}</p>
        @if($report->attachments->isNotEmpty())
            <h3>{{ __('operations.security_report_evidence') }}</h3>
            <ul class="security-report-evidence-list">
                @foreach($report->attachments as $attachment)
                    @if($attachment->media)
                        <li><a href="{{ route('media.private', $attachment->media) }}" target="_blank" rel="noopener">{{ __('operations.security_report_attachment') }} #{{ $loop->iteration }}</a></li>
                    @endif
                @endforeach
            </ul>
        @endif
        @if($report->status === 'closed' && $report->closure_reason)
            <h3>{{ __('operations.security_report_closure_reason') }}</h3><p>{{ $report->closure_reason }}</p>
        @endif
        @if($report->status === 'reopened' && $report->reopen_reason)
            <h3>{{ __('operations.security_report_reopen_reason') }}</h3><p>{{ $report->reopen_reason }}</p>
        @endif
    </section>

    <aside class="card">
        <h2>{{ __('operations.security_report_actions') }}</h2>
        @if(in_array($report->status, ['open', 'reopened', 'under_review'], true) && auth()->user()->hasPermission('inventory.security_reports.close'))
            <form method="POST" action="{{ route('inventory.security-reports.close', ['reportId' => $report->getKey()]) }}" class="security-report-transition-form">
                @csrf @method('PATCH')
                <label for="close_reason">{{ __('operations.security_report_closure_reason') }}</label>
                <textarea id="close_reason" name="reason" rows="3" maxlength="500" required></textarea>
                <button class="button" type="submit">{{ __('operations.security_report_close') }}</button>
            </form>
        @elseif($report->status === 'closed' && auth()->user()->hasPermission('inventory.security_reports.reopen'))
            <form method="POST" action="{{ route('inventory.security-reports.reopen', ['reportId' => $report->getKey()]) }}" class="security-report-transition-form">
                @csrf @method('PATCH')
                <label for="reopen_reason">{{ __('operations.security_report_reopen_reason') }}</label>
                <textarea id="reopen_reason" name="reason" rows="3" maxlength="500" required></textarea>
                <button class="button" type="submit">{{ __('operations.security_report_reopen') }}</button>
            </form>
        @else
            <p class="muted">{{ __('operations.security_report_no_action') }}</p>
        @endif
    </aside>
</div>

<section class="card">
    <h2>{{ __('operations.security_report_history') }}</h2>
    @forelse($report->events as $event)
        <article class="security-report-event">
            <div><strong>{{ __('operations.security_report_event_'.$event->event_type) }}</strong><span class="muted">{{ $event->occurred_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</span></div>
            @if($event->reason)<p>{{ $event->reason }}</p>@endif
        </article>
    @empty
        <p class="muted">{{ __('operations.security_report_no_history') }}</p>
    @endforelse
</section>

@push('styles')
<style>
.security-report-detail-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(260px,1fr);gap:18px;align-items:start}
.security-report-detail-grid .card h2{margin-top:0}
.security-report-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 20px}
.security-report-facts>div{min-width:0;padding:12px;border:1px solid #e5e9e7;border-radius:9px;background:#fafcfb}
.security-report-facts dt{font-size:12px;color:#68756f;margin-bottom:5px}
.security-report-facts dd{margin:0;font-weight:650;overflow-wrap:anywhere}
.security-report-long-text{white-space:pre-wrap;overflow-wrap:anywhere}\n.security-report-evidence-list{display:grid;gap:8px;padding-inline-start:22px;overflow-wrap:anywhere}
.security-report-transition-form{display:grid;gap:10px}
.security-report-transition-form textarea{width:100%;min-width:0;box-sizing:border-box}
.security-report-event{padding:13px 0;border-bottom:1px solid #e8eeea}
.security-report-event:last-child{border-bottom:0}
.security-report-event>div{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
.security-report-event p{margin:7px 0 0;white-space:pre-wrap}
@media(max-width:760px){.security-report-detail-grid{grid-template-columns:minmax(0,1fr)}}
@media(max-width:480px){.security-report-facts{grid-template-columns:minmax(0,1fr)}.security-report-detail-grid .card{padding:15px}}
</style>
@endpush
@endsection
