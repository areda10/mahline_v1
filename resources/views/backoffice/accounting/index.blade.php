@extends('layouts.admin')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Comptabilité</h1>
            <p class="text-muted mb-0">{{ $cooperative->name }} — configuration des journaux et périodes comptables</p>
        </div>
        <a href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}" class="btn btn-outline-secondary">Immobilisations</a>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Journaux comptables</h2>
            <span class="badge bg-secondary">{{ $journals->count() }}</span>
        </div>
        <div class="card-body">
            @if ($journals->isEmpty())
                <p class="text-muted mb-0">Aucun journal n'est configuré pour cette coopérative.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead><tr><th>Code</th><th>Libellé</th><th>Type</th><th>Préfixe</th><th>État</th>@if($canManageJournals)<th>Configuration</th>@endif</tr></thead>
                        <tbody>
                        @foreach ($journals as $journal)
                            <tr>
                                <td><code>{{ $journal->code }}</code></td>
                                <td>{{ $journal->label }}</td>
                                <td>{{ $journal->type }}</td>
                                <td><code>{{ $journal->numbering_prefix }}</code></td>
                                <td>{{ $journal->is_active ? 'Actif' : 'Inactif' }}</td>
                                @if($canManageJournals)
                                <td>
                                    <form method="POST" action="{{ route('backoffice.accounting.journals.update', [$cooperative->getKey(), $journal->getKey()]) }}" class="d-flex flex-wrap gap-2">
                                        @csrf @method('PATCH')
                                        <input class="form-control form-control-sm" name="label" value="{{ $journal->label }}" maxlength="120" required aria-label="Libellé">
                                        <select class="form-select form-select-sm" name="type" aria-label="Type">
                                            @foreach(['sales','purchases','cash','bank','operations','miscellaneous'] as $type)<option value="{{ $type }}" @selected($journal->type === $type)>{{ $type }}</option>@endforeach
                                        </select>
                                        <input class="form-control form-control-sm" name="numbering_prefix" value="{{ $journal->numbering_prefix }}" maxlength="12" required aria-label="Préfixe">
                                        <select class="form-select form-select-sm" name="is_active" aria-label="État"><option value="1" @selected($journal->is_active)>Actif</option><option value="0" @selected(!$journal->is_active)>Inactif</option></select>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Enregistrer</button>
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
            <h3 class="h6">Créer un journal</h3>
            <form method="POST" action="{{ route('backoffice.accounting.journals.store', $cooperative->getKey()) }}" class="row g-3">
                @csrf
                <div class="col-md-2"><label class="form-label" for="journal-code">Code</label><input id="journal-code" class="form-control" name="code" maxlength="12" pattern="[A-Z0-9_-]+" required></div>
                <div class="col-md-4"><label class="form-label" for="journal-label">Libellé</label><input id="journal-label" class="form-control" name="label" maxlength="120" required></div>
                <div class="col-md-2"><label class="form-label" for="journal-type">Type</label><select id="journal-type" class="form-select" name="type" required>@foreach(['sales','purchases','cash','bank','operations','miscellaneous'] as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label" for="journal-prefix">Préfixe</label><input id="journal-prefix" class="form-control" name="numbering_prefix" maxlength="12" pattern="[A-Z0-9_-]+" required></div>
                <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Créer</button></div>
            </form>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2 class="h5 mb-0">Périodes comptables</h2></div>
        <div class="card-body">
            @if($periods->isEmpty())
                <p class="text-muted">Aucune période comptable n'est encore ouverte.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead><tr><th>Code</th><th>Début</th><th>Fin</th><th>État</th><th>Clôture</th></tr></thead>
                        <tbody>
                        @foreach($periods as $period)
                            <tr>
                                <td>{{ $period->period_code }}</td>
                                <td>{{ $period->starts_on->format('d/m/Y') }}</td>
                                <td>{{ $period->ends_on->format('d/m/Y') }}</td>
                                <td>{{ $period->status === 'open' ? 'Ouverte' : 'Clôturée' }}</td>
                                <td>
                                    @if($period->status === 'open' && $canClosePeriods)
                                    <form method="POST" action="{{ route('backoffice.accounting.periods.close', [$cooperative->getKey(), $period->getKey()]) }}" class="d-flex gap-2">
                                        @csrf
                                        <input class="form-control form-control-sm" name="closure_note" maxlength="500" minlength="5" placeholder="Motif de clôture" required>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Clôturer</button>
                                    </form>
                                    @else
                                        {{ $period->closure_note ?: '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $periods->links() }}
            @endif
            @if($canManagePeriods)
            <hr>
            <h3 class="h6">Ouvrir une période</h3>
            <form method="POST" action="{{ route('backoffice.accounting.periods.store', $cooperative->getKey()) }}" class="row g-3">
                @csrf
                <div class="col-md-3"><label class="form-label" for="period-code">Code</label><input id="period-code" class="form-control" name="period_code" maxlength="20" placeholder="FY2027" required></div>
                <div class="col-md-3"><label class="form-label" for="period-start">Date de début</label><input id="period-start" class="form-control" type="date" name="starts_on" required></div>
                <div class="col-md-3"><label class="form-label" for="period-end">Date de fin</label><input id="period-end" class="form-control" type="date" name="ends_on" required></div>
                <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Ouvrir la période</button></div>
            </form>
            @endif
        </div>
    </section>
</div>
@endsection
