@extends('layouts.admin')

@section('title', 'Espace comptable')

@section('content')
<div class="container">
    <div class="page-header">
        <div>
            <h1>Espace comptable</h1>
            <p class="muted">Coopérative : {{ $cooperative->name }}</p>
        </div>
        <div class="actions">@if($canViewReports)<a class="button" href="{{ route('backoffice.accounting.entries.index', $cooperative->getKey()) }}">Écritures comptables</a>@endif @if($canCreateEntries)<a class="button" href="{{ route('backoffice.accounting.entries.create', $cooperative->getKey()) }}">Nouvelle écriture</a>@endif @if($canViewReports)<a class="button" href="{{ route('backoffice.accounting.reports', $cooperative->getKey()) }}">Grand livre et balance</a>@endif @if($canViewDocuments)<a class="button" href="{{ route('backoffice.accounting.documents.index', $cooperative->getKey()) }}">Pièces justificatives</a>@endif<a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Registre des immobilisations</a></div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Action non effectuée :</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card">
        <div class="page-header">
            <div><h2>Journaux comptables</h2><p class="muted">Chaque journal possède son code et sa propre séquence de numérotation.</p></div>
            <span class="badge">{{ $journals->count() }} journal(aux)</span>
        </div>
        @if ($journals->isEmpty())
            <p class="empty">Aucun journal n'est configuré pour cette coopérative.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Code</th><th>Libellé</th><th>Type</th><th>Préfixe</th><th>État</th>@if($canManageJournals)<th>Modifier</th>@endif</tr></thead>
                    <tbody>
                    @foreach ($journals as $journal)
                        <tr>
                            <td><code>{{ $journal->code }}</code></td>
                            <td>{{ $journal->label }}</td>
                            <td>{{ $journal->type }}</td>
                            <td><code>{{ $journal->numbering_prefix }}</code></td>
                            <td><span class="badge {{ $journal->is_active ? '' : 'badge-inactive' }}">{{ $journal->is_active ? 'Actif' : 'Inactif' }}</span></td>
                            @if($canManageJournals)
                            <td>
                                <form method="POST" action="{{ route('backoffice.accounting.journals.update', [$cooperative->getKey(), $journal->getKey()]) }}">
                                    @csrf @method('PATCH')
                                    <div class="field"><label for="label-{{ $journal->getKey() }}">Libellé</label><input id="label-{{ $journal->getKey() }}" type="text" name="label" value="{{ $journal->label }}" maxlength="120" required></div>
                                    <div class="field"><label for="type-{{ $journal->getKey() }}">Type</label><select id="type-{{ $journal->getKey() }}" name="type">@foreach(['sales','purchases','cash','bank','operations','miscellaneous'] as $type)<option value="{{ $type }}" @selected($journal->type === $type)>{{ $type }}</option>@endforeach</select></div>
                                    <div class="field"><label for="prefix-{{ $journal->getKey() }}">Préfixe</label><input id="prefix-{{ $journal->getKey() }}" type="text" name="numbering_prefix" value="{{ $journal->numbering_prefix }}" maxlength="12" required></div>
                                    <div class="field"><label for="active-{{ $journal->getKey() }}">État</label><select id="active-{{ $journal->getKey() }}" name="is_active"><option value="1" @selected($journal->is_active)>Actif</option><option value="0" @selected(!$journal->is_active)>Inactif</option></select></div>
                                    <button class="button button-small" type="submit">Enregistrer</button>
                                </form>
                            </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($canManageJournals)
        <hr>
        <h3>Créer un journal</h3>
        <form method="POST" action="{{ route('backoffice.accounting.journals.store', $cooperative->getKey()) }}">
            @csrf
            <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
                <div class="field"><label for="journal-code">Code</label><input id="journal-code" type="text" name="code" maxlength="12" pattern="[A-Z0-9_-]+" required></div>
                <div class="field"><label for="journal-label">Libellé</label><input id="journal-label" type="text" name="label" maxlength="120" required></div>
                <div class="field"><label for="journal-type">Type</label><select id="journal-type" name="type" required>@foreach(['sales','purchases','cash','bank','operations','miscellaneous'] as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select></div>
                <div class="field"><label for="journal-prefix">Préfixe</label><input id="journal-prefix" type="text" name="numbering_prefix" maxlength="12" pattern="[A-Z0-9_-]+" required></div>
            </div>
            <button class="button" type="submit">Créer le journal</button>
        </form>
        @endif
    </section>

    <section class="card">
        <div class="page-header"><div><h2>Périodes comptables</h2><p class="muted">Une seule période peut couvrir une date donnée pour une coopérative. Une période clôturée bloque les nouvelles écritures.</p></div></div>
        @if($periods->isEmpty())
            <p class="empty">Aucune période comptable n'est encore ouverte.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Code</th><th>Début</th><th>Fin</th><th>État</th><th>Clôture / motif</th></tr></thead>
                    <tbody>
                    @foreach($periods as $period)
                        <tr>
                            <td>{{ $period->period_code }}</td>
                            <td>{{ $period->starts_on->format('d/m/Y') }}</td>
                            <td>{{ $period->ends_on->format('d/m/Y') }}</td>
                            <td>
                                @if($period->status === 'open')
                                    <span class="badge">Ouverte</span>
                                @elseif($period->status === 'closure_pending')
                                    <span class="badge badge-warning">En attente d’approbation</span>
                                @else
                                    <span class="badge badge-inactive">Clôturée</span>
                                @endif
                            </td>
                            <td>
                                @if($period->status === 'open' && $canClosePeriods)
                                    @php($preflight = $periodPreflights[$period->getKey()] ?? null)
                                    @if($preflight)
                                        <div class="muted" style="margin-bottom:8px">
                                            Pré-contrôle : {{ $preflight['posted_entries_count'] }} écriture(s) comptabilisée(s),
                                            {{ $preflight['draft_entries_count'] }} brouillon(s),
                                            {{ $preflight['invalid_posted_entries_count'] ?? 0 }} écriture(s) comptabilisée(s) incohérente(s).
                                        </div>
                                        @foreach($preflight['currency_totals'] as $currencyTotal)
                                            <div class="muted">
                                                {{ $currencyTotal['currency'] }} — Débit : {{ $currencyTotal['debit'] }}
                                                / Crédit : {{ $currencyTotal['credit'] }}
                                                — {{ $currencyTotal['balanced'] ? 'Équilibré' : 'Déséquilibré' }}
                                            </div>
                                        @endforeach
                                        @if(!$preflight['ready'])
                                            <ul class="text-danger" role="alert">
                                                @foreach($preflight['blockers'] as $blocker)<li>{{ $blocker }}</li>@endforeach
                                            </ul>
                                        @endif
                                    @endif
                                    <form method="POST" action="{{ route('backoffice.accounting.periods.request-closure', [$cooperative->getKey(), $period->getKey()]) }}">
                                        @csrf
                                        <div class="field"><label for="closure-{{ $period->getKey() }}">Motif de la demande</label><input id="closure-{{ $period->getKey() }}" type="text" name="closure_note" maxlength="500" minlength="5" required></div>
                                        <button class="button button-danger button-small" type="submit" @disabled(!($preflight['ready'] ?? false))>Demander la clôture</button>
                                    </form>
                                @elseif($period->status === 'closure_pending')
                                    <div class="muted">Demandeur : {{ $period->closure_requested_by }} — {{ $period->closure_requested_at?->format('d/m/Y H:i') }}</div>
                                    <div>{{ $period->closure_note }}</div>
                                    @if($canClosePeriods && (string) auth()->id() !== (string) $period->closure_requested_by)
                                        <form method="POST" action="{{ route('backoffice.accounting.periods.approve-closure', [$cooperative->getKey(), $period->getKey()]) }}" style="margin-top:8px">
                                            @csrf
                                            <button class="button button-small" type="submit">Approuver et figer</button>
                                        </form>
                                        <form method="POST" action="{{ route('backoffice.accounting.periods.reject-closure', [$cooperative->getKey(), $period->getKey()]) }}" style="margin-top:8px">
                                            @csrf
                                            <div class="field"><label for="reject-{{ $period->getKey() }}">Motif du refus</label><input id="reject-{{ $period->getKey() }}" type="text" name="rejection_reason" maxlength="500" minlength="5" required></div>
                                            <button class="button button-secondary button-small" type="submit">Refuser la demande</button>
                                        </form>
                                    @elseif($canClosePeriods)
                                        <div class="muted">Vous êtes le demandeur : une autre personne autorisée doit prendre la décision.</div>
                                    @endif
                                @elseif($period->status === 'closed')
                                    <div>{{ $period->closure_note ?: '—' }}</div>
                                    <div class="muted">Approuvée par {{ $period->closure_approved_by }} le {{ $period->closure_approved_at?->format('d/m/Y H:i') }}</div>
                                    <div class="muted">SHA-256 : <code>{{ $period->closure_snapshot_sha256 ?: '—' }}</code></div>
                                    <a href="{{ route('backoffice.accounting.periods.verify-closure-snapshot', [$cooperative->getKey(), $period->getKey()]) }}">Vérifier l’intégrité de l’instantané</a>
                                @else
                                    {{ $period->closure_note ?: '—' }}
                                @endif
                                @if($period->closure_rejection_reason)
                                    <div class="text-danger">Dernier refus : {{ $period->closure_rejection_reason }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $periods->links() }}</div>
        @endif
        @if($canManagePeriods)
        <hr>
        <h3>Ouvrir une période comptable</h3>
        <form method="POST" action="{{ route('backoffice.accounting.periods.store', $cooperative->getKey()) }}">
            @csrf
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
                <div class="field"><label for="period-code">Code de période</label><input id="period-code" type="text" name="period_code" maxlength="20" placeholder="FY2027" required></div>
                <div class="field"><label for="period-start">Date de début</label><input id="period-start" type="date" name="starts_on" required></div>
                <div class="field"><label for="period-end">Date de fin</label><input id="period-end" type="date" name="ends_on" required></div>
            </div>
            <button class="button" type="submit">Ouvrir la période</button>
        </form>
        @endif
    </section>
</div>
@endsection
