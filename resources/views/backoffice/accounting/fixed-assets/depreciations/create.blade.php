@extends('layouts.admin')

@section('title', 'Nouvel amortissement')

@section('content')
<div class="page-header">
    <div><h1>Nouvel amortissement</h1><p class="muted">Coopérative : {{ $cooperative->getKey() }}</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Retour au registre</a>
</div>

@if ($errors->any())
    <div class="alert alert-error" role="alert"><strong>Action non effectuée :</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<section class="card">
    <p>Le montant est calculé et validé en amont par la personne responsable de la comptabilité. MAHLINE contrôle la cohérence du registre et de l’écriture postée ; cette interface ne détermine pas automatiquement la durée, la méthode, la valeur résiduelle ou le taux légal d’amortissement.</p>
    @if ($assets->isNotEmpty())
    <div class="card" style="margin-bottom: 1rem;">
        <h2>Simulateur indicatif — méthode linéaire</h2>
        <p>Cette simulation est une projection théorique depuis la date de mise en service saisie. Elle ne déduit pas automatiquement les amortissements ou dépréciations déjà comptabilisés et ne constitue pas une détermination de la durée ou de la méthode PCSC applicable. Les paramètres et le rapprochement avec le registre doivent être confirmés par le responsable comptable. Aucun montant ni aucune écriture n’est enregistré par cette simulation.</p>
        <form method="GET" action="{{ route('backoffice.accounting.fixed-assets.depreciations.create', $cooperative->getKey()) }}">
            <input type="hidden" name="preview" value="1">
            <div class="form-grid">
                <div class="field">
                    <label for="preview_asset_reference">Immobilisation à simuler</label>
                    <select id="preview_asset_reference" name="preview_asset_reference" required>
                        <option value="">Choisir une immobilisation</option>
                        @foreach ($assets as $asset)
                            <option value="{{ $asset->asset_reference }}" @selected(($previewInput['preview_asset_reference'] ?? '') === $asset->asset_reference)>{{ $asset->asset_reference }} — {{ $asset->asset_label }} ({{ $asset->acquisition_cost }} MAD)</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label for="residual_value">Valeur résiduelle (MAD)</label><input id="residual_value" name="residual_value" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" required value="{{ $previewInput['residual_value'] ?? '' }}"></div>
                <div class="field"><label for="useful_life_years">Durée d’utilisation (années)</label><input id="useful_life_years" type="number" name="useful_life_years" min="1" max="100" step="1" required value="{{ $previewInput['useful_life_years'] ?? '' }}"></div>
                <div class="field"><label for="in_service_date">Date de mise en service</label><input id="in_service_date" type="date" name="in_service_date" required value="{{ $previewInput['in_service_date'] ?? '' }}"></div>
                <div class="field"><label for="as_of_date">Date d’arrêté de la simulation</label><input id="as_of_date" type="date" name="as_of_date" required value="{{ $previewInput['as_of_date'] ?? now()->toDateString() }}"></div>
            </div>
            <div class="form-actions"><button class="button button-secondary" type="submit">Calculer la simulation</button></div>
        </form>
        @if ($depreciationPreview !== null)
            <h3>Résultat au {{ \Illuminate\Support\Carbon::parse($depreciationPreview['as_of_date'])->format('d/m/Y') }}</h3>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Base amortissable</th><th>Amortissement cumulé simulé</th><th>Valeur nette comptable simulée</th><th>Base restante</th></tr></thead>
                    <tbody><tr>
                        <td>{{ $depreciationPreview['depreciable_base'] }} MAD</td>
                        <td>{{ $depreciationPreview['accumulated_depreciation'] }} MAD</td>
                        <td>{{ $depreciationPreview['net_book_value'] }} MAD</td>
                        <td>{{ $depreciationPreview['remaining_depreciable_base'] }} MAD</td>
                    </tr></tbody>
                </table>
            </div>
            <h3>Comparaison avec le registre auxiliaire approuvé</h3>
            <p>Seuls les événements approuvés dont la date de fin de période (amortissement) ou la date de dépréciation est antérieure ou égale à la date d’arrêté sont retenus. Les brouillons et les événements postérieurs sont exclus.</p>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Contrôle</th><th>Registre approuvé</th><th>Simulation</th><th>Écart simulation − registre</th></tr></thead>
                    <tbody>
                        <tr>
                            <td>Amortissements cumulés</td>
                            <td>{{ $previewComparison['approved_depreciation_total'] }} MAD ({{ $previewComparison['approved_depreciation_count'] }} événement(s))</td>
                            <td>{{ $previewComparison['simulated_depreciation_total'] }} MAD</td>
                            <td>{{ $previewComparison['simulated_minus_registered_depreciation'] }} MAD</td>
                        </tr>
                        <tr>
                            <td>Dépréciations cumulées</td>
                            <td>{{ $previewComparison['approved_impairment_total'] }} MAD ({{ $previewComparison['approved_impairment_count'] }} événement(s))</td>
                            <td>Non intégrées au calcul théorique</td>
                            <td>Non applicable</td>
                        </tr>
                        <tr>
                            <td>VNC issue des événements auxiliaires</td>
                            <td colspan="3">{{ $previewComparison['registered_net_book_value'] }} MAD</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @if ($previewComparison['registered_net_book_value_is_negative'])
                <div class="alert alert-error" role="alert">Attention : les événements auxiliaires approuvés conduisent à une VNC négative. Ce résultat doit être investigué avant toute validation comptable.</div>
            @endif
            <p class="muted">Cette comparaison porte sur le registre auxiliaire, pas sur le grand livre. Elle ne vérifie pas à elle seule la concordance des soldes des comptes 28/29, les reprises, les réévaluations ni les éventuelles contrepassations.</p>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Période</th><th>Jours</th><th>Dotation annuelle de référence</th><th>Dotation simulée</th><th>Cumul simulé</th><th>VNC simulée</th></tr></thead>
                    <tbody>
                    @foreach ($depreciationPreview['schedule'] as $period)
                        <tr>
                            <td>{{ $period['period_start'] }} au {{ $period['period_end'] }}</td>
                            <td>{{ $period['days'] }} / {{ $period['period_days'] }}</td>
                            <td>{{ $period['annual_depreciation'] }} MAD</td>
                            <td>{{ $period['amount'] }} MAD</td>
                            <td>{{ $period['accumulated_depreciation'] }} MAD</td>
                            <td>{{ $period['net_book_value'] }} MAD</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @endif

    @if ($assets->isEmpty())
        <p class="muted">Aucune immobilisation approuvée et encore en service n’est disponible pour un nouvel amortissement.</p>
    @else
    <form method="POST" enctype="multipart/form-data" action="{{ route('backoffice.accounting.fixed-assets.depreciations.store', $cooperative->getKey()) }}">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="asset_reference">Immobilisation approuvée</label>
                <select id="asset_reference" name="asset_reference" required>
                    <option value="">Choisir une immobilisation</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->asset_reference }}" @selected(old('asset_reference') === $asset->asset_reference)>{{ $asset->asset_reference }} — {{ $asset->asset_label }} ({{ $asset->acquisition_cost }} MAD)</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="period_start">Début de période</label><input id="period_start" type="date" name="period_start" required value="{{ old('period_start') }}"></div>
            <div class="field"><label for="period_end">Fin de période</label><input id="period_end" type="date" name="period_end" required value="{{ old('period_end') }}"></div>
            <div class="field"><label for="depreciation_amount">Montant d’amortissement (MAD)</label><input id="depreciation_amount" name="depreciation_amount" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" required value="{{ old('depreciation_amount') }}"></div>
            <div class="field"><label for="expense_account_code">Compte de charge (classe 6)</label><input id="expense_account_code" name="expense_account_code" maxlength="12" pattern="6[0-9]{2,11}" required value="{{ old('expense_account_code') }}" placeholder="Ex. 6811"></div>
            <div class="field"><label for="accumulated_depreciation_account_code">Amortissements cumulés (classe 28)</label><input id="accumulated_depreciation_account_code" name="accumulated_depreciation_account_code" maxlength="12" pattern="28[0-9]{1,10}" required value="{{ old('accumulated_depreciation_account_code') }}" placeholder="Ex. 2810"></div>
            <div class="field">
                <label for="journal_entry_id">Écriture d’amortissement postée</label>
                <select id="journal_entry_id" name="journal_entry_id" required>
                    <option value="">Choisir une écriture</option>
                    @foreach ($entries as $entry)
                        <option value="{{ $entry->getKey() }}" @selected(old('journal_entry_id') === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }} ({{ $entry->total_debit }} MAD)</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="evidence">Justificatif (PDF, JPG ou PNG, 10 Mo maximum)</label><input id="evidence" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></div>
        </div>
        <div class="form-actions"><button class="button" type="submit">Créer le brouillon d’amortissement</button></div>
    </form>
    <div class="pagination-wrap">{{ $entries->links() }}</div>
    @endif
</section>
@endsection
