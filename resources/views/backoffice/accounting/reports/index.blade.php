@extends('layouts.admin')

@section('title', 'Grand livre et balance générale')

@section('content')
<div class="container">
    <div class="page-header">
        <div>
            <h1>Grand livre et balance générale</h1>
            <p class="muted">Coopérative : {{ $cooperative->name }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('backoffice.accounting.index', $cooperative->getKey()) }}">Configuration comptable</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="card">
        <form method="GET" action="{{ route('backoffice.accounting.reports', $cooperative->getKey()) }}">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px">
                <div class="field">
                    <label for="report">État comptable</label>
                    <select id="report" name="report">
                        <option value="trial_balance" @selected($reportType === 'trial_balance')>Balance générale</option>
                        <option value="general_ledger" @selected($reportType === 'general_ledger')>Grand livre</option>
                    </select>
                </div>
                <div class="field"><label for="starts-on">Du</label><input id="starts-on" type="date" name="starts_on" value="{{ $startsOn }}" required></div>
                <div class="field"><label for="ends-on">Au</label><input id="ends-on" type="date" name="ends_on" value="{{ $endsOn }}" required></div>
                <div class="field"><label for="currency">Devise</label><input id="currency" type="text" name="currency" value="{{ $currency }}" maxlength="3" pattern="[A-Z]{3}" required></div>
                @if($reportType === 'general_ledger')
                <div class="field">
                    <label for="account-code">Compte</label>
                    <select id="account-code" name="account_code" required>
                        <option value="">Sélectionner un compte</option>
                        @foreach($trialBalance['accounts'] as $account)
                            <option value="{{ $account['account_code'] }}" @selected($selectedAccountCode === $account['account_code'])>{{ $account['account_code'] }} — {{ $account['account_label_fr'] }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
            </div>
            <button class="button" type="submit">Afficher l'état</button>
            <a class="button button-secondary" href="{{ route('backoffice.accounting.reports.export', ['cooperativeId' => $cooperative->getKey(), 'report' => $reportType, 'starts_on' => $startsOn, 'ends_on' => $endsOn, 'currency' => $currency, 'account_code' => $selectedAccountCode]) }}">Exporter CSV</a>
        </form>
    </section>

    @if($reportType === 'trial_balance')
    <section class="card">
        <div class="page-header">
            <div><h2>Balance générale</h2><p class="muted">Du {{ \Illuminate\Support\Carbon::parse($startsOn)->format('d/m/Y') }} au {{ \Illuminate\Support\Carbon::parse($endsOn)->format('d/m/Y') }} — {{ $currency }}</p></div>
            <span class="badge">{{ count($trialBalance['accounts']) }} compte(s)</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Compte</th><th>Intitulé</th><th>Solde initial débit</th><th>Solde initial crédit</th><th>Mouvements débit</th><th>Mouvements crédit</th><th>Solde final débit</th><th>Solde final crédit</th></tr></thead>
                <tbody>
                @forelse($trialBalance['accounts'] as $account)
                    <tr>
                        <td><a href="{{ route('backoffice.accounting.reports', ['cooperativeId' => $cooperative->getKey(), 'report' => 'general_ledger', 'starts_on' => $startsOn, 'ends_on' => $endsOn, 'currency' => $currency, 'account_code' => $account['account_code']]) }}">{{ $account['account_code'] }}</a></td>
                        <td>{{ $account['account_label_fr'] }}</td>
                        <td>{{ $account['opening_debit'] }}</td><td>{{ $account['opening_credit'] }}</td>
                        <td>{{ $account['period_debit'] }}</td><td>{{ $account['period_credit'] }}</td>
                        <td>{{ $account['closing_debit'] }}</td><td>{{ $account['closing_credit'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Aucune écriture comptabilisée pour cette période.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr>
                    <th colspan="2">Totaux</th>
                    @foreach(['opening_debit','opening_credit','period_debit','period_credit','closing_debit','closing_credit'] as $column)
                        <th>{{ $trialBalance['totals'][$column] }}</th>
                    @endforeach
                </tr></tfoot>
            </table>
        </div>
        <p class="muted">Équilibre : ouverture {{ $trialBalance['is_opening_balanced'] ? 'OK' : 'À contrôler' }} · mouvements {{ $trialBalance['is_period_balanced'] ? 'OK' : 'À contrôler' }} · clôture {{ $trialBalance['is_closing_balanced'] ? 'OK' : 'À contrôler' }}.</p>
    </section>
    @elseif($generalLedger)
    <section class="card">
        <div class="page-header"><div><h2>Grand livre — {{ $generalLedger['account_code'] }}</h2><p class="muted">{{ $generalLedger['account_label_fr'] }} · {{ $currency }}</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Journal</th><th>N° écriture</th><th>Libellé</th><th>Débit</th><th>Crédit</th><th>Solde progressif</th></tr></thead>
                <tbody>
                    <tr><td colspan="4"><strong>@if(($generalLedger['pagination']['current_page'] ?? 1) > 1) Solde reporté avant cette page @else Solde d'ouverture ({{ $startsOn }}) @endif</strong></td><td colspan="2">{{ $generalLedger['page_opening_balance'] }} {{ strtoupper($generalLedger['page_opening_side']) }}</td><td>—</td></tr>
                    @forelse($generalLedger['lines'] as $line)
                    <tr>
                        <td>{{ $line['date'] }}</td><td>{{ $line['journal_code'] }}</td><td>{{ $line['entry_number'] }}</td>
                        <td>{{ $line['description'] }}</td><td>{{ $line['debit'] }}</td><td>{{ $line['credit'] }}</td>
                        <td>{{ $line['running_balance'] }} {{ strtoupper($line['running_side']) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="empty">Aucun mouvement sur ce compte pendant la période.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th colspan="4">Totaux de la période</th><th>{{ $generalLedger['total_debit'] }}</th><th>{{ $generalLedger['total_credit'] }}</th><th>{{ $generalLedger['closing_balance'] }} {{ strtoupper($generalLedger['closing_side']) }}</th></tr></tfoot>
            </table>
        </div>
        @if($generalLedger['pagination'])
            <div class="page-header" aria-label="Pagination du grand livre">
                <p class="muted">
                    Page {{ $generalLedger['pagination']['current_page'] }} / {{ $generalLedger['pagination']['last_page'] }}
                    — {{ $generalLedger['pagination']['total'] }} ligne(s)
                </p>
                <div>
                    @if($generalLedger['pagination']['current_page'] > 1)
                        <a class="button button-secondary" href="{{ route('backoffice.accounting.reports', array_merge(request()->query(), ['cooperativeId' => $cooperative->getKey(), 'page' => $generalLedger['pagination']['current_page'] - 1])) }}">Précédent</a>
                    @endif
                    @if($generalLedger['pagination']['current_page'] < $generalLedger['pagination']['last_page'])
                        <a class="button button-secondary" href="{{ route('backoffice.accounting.reports', array_merge(request()->query(), ['cooperativeId' => $cooperative->getKey(), 'page' => $generalLedger['pagination']['current_page'] + 1])) }}">Suivant</a>
                    @endif
                </div>
            </div>
        @endif
    </section>
    @else
    <section class="card"><p class="muted">Sélectionnez un compte pour afficher son grand livre.</p></section>
    @endif
</div>
@endsection
