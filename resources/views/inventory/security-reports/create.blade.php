@extends(auth()->user()?->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()?->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', __('operations.security_report_create'))

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('operations.security_report_create') }}</h1>
        <p class="muted">{{ $cooperative->name }}</p>
    </div>
    <a class="button button-secondary" href="{{ route('inventory.security-reports.index') }}">{{ __('operations.back_to_security_reports') }}</a>
</div>

@if($errors->any())
<div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<section class="card security-report-form-card">
    <form method="POST" action="{{ route('inventory.security-reports.store', ['cooperativeId' => $cooperative->getKey()]) }}" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="category">{{ __('operations.security_report_category') }}</label>
                <input id="category" name="category" maxlength="60" required value="{{ old('category') }}">
            </div>
            <div class="field">
                <label for="urgency">{{ __('operations.security_report_urgency') }}</label>
                <select id="urgency" name="urgency" required>
                    <option value="normal" @selected(old('urgency', 'normal') === 'normal')>{{ __('operations.security_report_urgency_normal') }}</option>
                    <option value="urgent" @selected(old('urgency') === 'urgent')>{{ __('operations.security_report_urgency_urgent') }}</option>
                </select>
            </div>
        </div>
        <div class="field">
            <label for="cooperative_order_id">{{ __('operations.security_report_order_reference') }}</label>
            <input id="cooperative_order_id" name="cooperative_order_id" maxlength="26" value="{{ old('cooperative_order_id') }}" placeholder="ULID">
            <p class="muted">{{ __('operations.security_report_order_reference_help') }}</p>
        </div>
        <div class="field">
            <label for="description">{{ __('operations.security_report_description') }}</label>
            <textarea id="description" name="description" rows="6" maxlength="10000" required>{{ old('description') }}</textarea>
        </div>
        <div class="field">
            <label for="attachments">{{ __('operations.security_report_attachments') }}</label>
            <input id="attachments" name="attachments[]" type="file" accept=".pdf,.jpg,.jpeg,.png" multiple>
            <p class="muted">{{ __('operations.security_report_attachments_help') }}</p>
        </div>
        <div class="actions security-report-form-actions">
            <button class="button" type="submit">{{ __('operations.security_report_submit') }}</button>
            <a class="button button-secondary" href="{{ route('inventory.security-reports.index') }}">{{ __('operations.security_report_cancel') }}</a>
        </div>
    </form>
</section>

@push('styles')
<style>
.security-report-form-card{max-width:920px}
.security-report-form-card .field{min-width:0;margin-bottom:18px}
.security-report-form-card label{display:block;margin-bottom:7px;font-weight:650}
.security-report-form-card input:not([type=file]),.security-report-form-card select,.security-report-form-card textarea{box-sizing:border-box;width:100%;min-width:0;max-width:100%}
.security-report-form-card textarea{resize:vertical}
.security-report-form-actions{display:flex;flex-wrap:wrap;gap:10px}
@media(max-width:640px){.security-report-form-card{padding:15px}.security-report-form-actions>*{flex:1 1 100%;min-height:44px}}
</style>
@endpush
@endsection
