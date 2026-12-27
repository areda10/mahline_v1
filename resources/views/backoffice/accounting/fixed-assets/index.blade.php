@extends('layouts.admin')

@section('title', 'Registre des immobilisations')

@section('content')
<div class="page-header">
    <div>
        <h1>Registre des immobilisations</h1>
        <p class="muted">Coopérative : {{ $cooperative->getKey() }}</p>
    </div>
    <div class="actions">
        <a class="button button-secondary" href="{{ route('backoffice.accounting.index', $cooperative->getKey()) }}">Espace comptable</a>
        <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.reconciliation', ['cooperativeId' => $cooperative->getKey(), 'as_of_date' => $asOfDate]) }}">Contrôle et rapprochement</a>
    </div>
</div>

<section class="card">
    <form method="GET" action="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}" class="form-grid">
        <div class="field">
            <label for="as_of_date">Situation à la date du</label>
            <input id="as_of_date" type="date" name="as_of_date" value="{{ $asOfDate }}">
        </div>
        <div class="form-actions">
            <button class="button" type="submit">Appliquer</button>
            <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', $cooperative->getKey()) }}">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="dashboard-grid" aria-label="Indicateurs du registre">
    <article class="card dashboard-card"><span class="muted">Immobilisations actives</span><strong>{{ count(array_filter($positions['assets'], fn ($asset) => $asset['status'] === 'active')) }}</strong><small>Valeur nette : {{ $positions['totals']['net_book_value'] }} MAD</small></article>
    <article class="card dashboard-card"><span class="muted">Immobilisations sorties</span><strong>{{ count(array_filter($positions['assets'], fn ($asset) => $asset['status'] === 'disposed')) }}</strong><small>Coût historique : {{ $positions['disposed_totals']['gross_cost'] }} MAD</small></article>
    <article class="card dashboard-card"><span class="muted">Brouillons en attente</span><strong>{{ array_sum($pending) }}</strong><small>Acquisitions, amortissements, dépréciations et sorties</small></article>
</section>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <strong>Action non effectuée :</strong>
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@if ($canCreateAcquisition)
    <div class="page-actions"><a class="button" href="{{ route('backoffice.accounting.fixed-assets.acquisitions.create', $cooperative->getKey()) }}">Nouvelle acquisition</a></div>
@endif
@if ($canCreateDepreciation)
    <div class="page-actions"><a class="button" href="{{ route('backoffice.accounting.fixed-assets.depreciations.create', $cooperative->getKey()) }}">Nouvel amortissement</a></div>
@endif
@if ($canCreateImpairment)
    <div class="page-actions"><a class="button" href="{{ route('backoffice.accounting.fixed-assets.impairments.create', $cooperative->getKey()) }}">Nouvelle dépréciation</a></div>
@endif
@if ($canCreateDisposal)
    <div class="page-actions"><a class="button" href="{{ route('backoffice.accounting.fixed-assets.disposals.create', $cooperative->getKey()) }}">Nouvelle sortie d’immobilisation</a></div>
@endif

<section class="card">
    <h2>Acquisitions en attente d’approbation</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Référence</th><th>Désignation</th><th>Date</th><th>Coût brut</th><th>Compte</th><th>Justificatif</th><th>Décision</th></tr></thead>
        <tbody>
        @forelse ($acquisitionDrafts as $draft)
            <tr>
                <td>{{ $draft->asset_reference }}</td><td>{{ $draft->asset_label }}</td>
                <td>{{ $draft->acquisition_date->format('d/m/Y') }}</td><td>{{ $draft->acquisition_cost }} MAD</td>
                <td>{{ $draft->asset_account_code }}</td>
                <td><a href="{{ route('backoffice.accounting.fixed-assets.acquisitions.evidence', [$cooperative->getKey(), $draft->getKey()]) }}">Consulter</a></td>
                <td>
                    @if ($canApproveAcquisition && (string) $draft->created_by !== (string) auth()->id())
                        <form method="POST" action="{{ route('backoffice.accounting.fixed-assets.acquisitions.approve', [$cooperative->getKey(), $draft->getKey()]) }}">
                            @csrf
                            <label for="approval_evidence_{{ $draft->getKey() }}">Référence du PV de validation</label>
                            <input id="approval_evidence_{{ $draft->getKey() }}" name="approval_evidence" required minlength="3" maxlength="2000">
                            <button class="button" type="submit">Approuver</button>
                        </form>
                    @elseif ($canApproveAcquisition)
                        <span class="muted">Approbation par un autre utilisateur requise</span>
                    @else
                        <span class="muted">En attente</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Aucun brouillon d’acquisition en attente.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

<section class="card">
    <h2>Amortissements en attente d’approbation</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Immobilisation</th><th>Période</th><th>Montant</th><th>Écriture</th><th>Justificatif</th><th>Décision</th></tr></thead>
        <tbody>
        @forelse ($depreciationDrafts as $draft)
            <tr>
                <td>{{ $draft->asset_reference }}</td>
                <td>{{ $draft->period_start->format('d/m/Y') }} — {{ $draft->period_end->format('d/m/Y') }}</td>
                <td>{{ $draft->depreciation_amount }} MAD</td>
                <td>{{ $draft->journal_entry_id }}</td>
                <td><a href="{{ route('backoffice.accounting.fixed-assets.depreciations.evidence', [$cooperative->getKey(), $draft->getKey()]) }}">Consulter</a></td>
                <td>
                    @if ($canApproveDepreciation && (string) $draft->created_by !== (string) auth()->id())
                        <form method="POST" action="{{ route('backoffice.accounting.fixed-assets.depreciations.approve', [$cooperative->getKey(), $draft->getKey()]) }}">
                            @csrf
                            <label for="depreciation_approval_evidence_{{ $draft->getKey() }}">Référence du PV de validation</label>
                            <input id="depreciation_approval_evidence_{{ $draft->getKey() }}" name="approval_evidence" required minlength="3" maxlength="2000">
                            <button class="button" type="submit">Approuver</button>
                        </form>
                    @elseif ($canApproveDepreciation)
                        <span class="muted">Approbation par un autre utilisateur requise</span>
                    @else
                        <span class="muted">En attente</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Aucun brouillon d’amortissement en attente.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

<section class="card">
    <h2>Dépréciations en attente d’approbation</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Immobilisation</th><th>Date</th><th>Montant</th><th>Écriture</th><th>Justificatif</th><th>Décision</th></tr></thead>
        <tbody>
        @forelse ($impairmentDrafts as $draft)
            <tr>
                <td>{{ $draft->asset_reference }}</td>
                <td>{{ $draft->impairment_date->format('d/m/Y') }}</td>
                <td>{{ $draft->impairment_amount }} MAD</td>
                <td>{{ $draft->journal_entry_id }}</td>
                <td><a href="{{ route('backoffice.accounting.fixed-assets.impairments.evidence', [$cooperative->getKey(), $draft->getKey()]) }}">Consulter</a></td>
                <td>
                    @if ($canApproveImpairment && (string) $draft->created_by !== (string) auth()->id())
                        <form method="POST" action="{{ route('backoffice.accounting.fixed-assets.impairments.approve', [$cooperative->getKey(), $draft->getKey()]) }}">
                            @csrf
                            <label for="impairment_approval_evidence_{{ $draft->getKey() }}">Référence du rapport / PV</label>
                            <input id="impairment_approval_evidence_{{ $draft->getKey() }}" name="approval_evidence" required minlength="3" maxlength="2000">
                            <button class="button" type="submit">Approuver</button>
                        </form>
                    @elseif ($canApproveImpairment)
                        <span class="muted">Approbation par un autre utilisateur requise</span>
                    @else
                        <span class="muted">En attente</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Aucun brouillon de dépréciation en attente.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

<section class="card">
    <h2>Sorties en attente d’approbation</h2>
    <div class="table-wrap"><table><thead><tr><th>Immobilisation</th><th>Date</th><th>VNC</th><th>Écriture de sortie</th><th>Justificatif</th><th>Conditions financières</th><th>Décision</th></tr></thead><tbody>
    @forelse ($disposalDrafts as $draft)
        <tr><td>{{ $draft->asset_reference }} — {{ $draft->asset_label }}</td><td>{{ $draft->disposal_date->format('d/m/Y') }}</td><td>{{ $draft->net_book_value }} MAD</td><td>{{ $draft->disposal_journal_entry_id }}</td><td><a href="{{ route('backoffice.accounting.fixed-assets.disposals.evidence', [$cooperative->getKey(), $draft->getKey()]) }}">Consulter</a></td><td>
        @if ($canCreateDisposal)
            <form method="POST" action="{{ route('backoffice.accounting.fixed-assets.disposals.financial-terms.update', [$cooperative->getKey(), $draft->getKey()]) }}">
                @csrf @method('PATCH')
                <label for="proceeds_{{ $draft->getKey() }}">Prix HT (MAD)</label>
                <input id="proceeds_{{ $draft->getKey() }}" name="disposal_proceeds" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ $draft->disposal_proceeds }}" placeholder="Prix HT">
                <label for="costs_{{ $draft->getKey() }}">Frais (MAD)</label>
                <input id="costs_{{ $draft->getKey() }}" name="disposal_costs" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ $draft->disposal_costs }}" placeholder="0.00">
                <label for="vat_{{ $draft->getKey() }}">TVA (MAD)</label>
                <input id="vat_{{ $draft->getKey() }}" name="disposal_vat" inputmode="decimal" pattern="[0-9]{1,13}(\.[0-9]{1,2})?" value="{{ $draft->disposal_vat }}" placeholder="0.00">
                <label for="proceeds_entry_{{ $draft->getKey() }}">Écriture de vente postée</label>
                <select id="proceeds_entry_{{ $draft->getKey() }}" name="proceeds_journal_entry_id"><option value="">Choisir une écriture</option>@foreach ($proceedsEntries as $entry)<option value="{{ $entry->getKey() }}" @selected((string) $draft->proceeds_journal_entry_id === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }}</option>@endforeach</select>
                <label for="costs_entry_{{ $draft->getKey() }}">Écriture des frais postée (obligatoire si frais &gt; 0)</label>
                <select id="costs_entry_{{ $draft->getKey() }}" name="disposal_costs_journal_entry_id"><option value="">Choisir une écriture</option>@foreach ($proceedsEntries as $entry)<option value="{{ $entry->getKey() }}" @selected((string) $draft->disposal_costs_journal_entry_id === (string) $entry->getKey())>{{ $entry->accounting_date->format('d/m/Y') }} — {{ $entry->journal_code }} — {{ $entry->description }}</option>@endforeach</select>
                <label for="disposal_mapping_{{ $draft->getKey() }}">Mapping des cinq rôles approuvé</label>
                <select id="disposal_mapping_{{ $draft->getKey() }}" name="disposal_account_mapping_set_id"><option value="">Choisir un mapping</option>@foreach ($disposalMappings as $mapping)<option value="{{ $mapping->getKey() }}" @selected((string) $draft->disposal_account_mapping_set_id === (string) $mapping->getKey())>{{ $mapping->version_code }} — créance {{ $mapping->receivable_account_code }}, produit {{ $mapping->disposal_revenue_account_code }}, TVA {{ $mapping->vat_payable_account_code }}, frais {{ $mapping->disposal_cost_expense_account_code }}, règlement {{ $mapping->disposal_cost_settlement_account_code }}</option>@endforeach</select>
                <button class="button button-secondary" type="submit">Enregistrer les montants</button>
            </form>
        @else
            <span class="muted">Modification non autorisée</span>
        @endif
        </td><td>
        @if ($canApproveDisposal && (string) $draft->created_by !== (string) auth()->id())
            <form method="POST" action="{{ route('backoffice.accounting.fixed-assets.disposals.approve', [$cooperative->getKey(), $draft->getKey()]) }}">@csrf<label for="disposal_approval_{{ $draft->getKey() }}">Référence du PV</label><input id="disposal_approval_{{ $draft->getKey() }}" name="approval_evidence" required minlength="3" maxlength="2000"><button class="button" type="submit">Approuver</button></form>
        @elseif ($canApproveDisposal)<span class="muted">Un autre utilisateur doit approuver</span>
        @else <span class="muted">En attente</span> @endif
        </td></tr>
    @empty<tr><td colspan="7" class="empty">Aucun brouillon de sortie en attente.</td></tr>@endforelse
    </tbody></table></div>
</section>

<section class="card">
    <h2>Positions approuvées</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Référence</th><th>Désignation</th><th>Coût brut</th><th>Amortissements</th><th>Dépréciations</th><th>Valeur nette</th><th>Statut</th><th>Date de sortie</th></tr></thead>
            <tbody>
            @forelse ($positions['assets'] as $asset)
                <tr>
                    <td>{{ $asset['asset_reference'] }}</td><td>{{ $asset['label'] }}</td>
                    <td>{{ $asset['gross_cost'] }} MAD</td><td>{{ $asset['accumulated_depreciation'] }} MAD</td>
                    <td>{{ $asset['accumulated_impairment'] }} MAD</td><td>{{ $asset['net_book_value'] }} MAD</td>
                    <td><span class="badge">{{ $asset['status'] === 'active' ? 'En service' : 'Sortie' }}</span></td>
                    <td>{{ $asset['disposal_date'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Aucune immobilisation approuvée pour cette période.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr><th colspan="2">Total actif</th><th>{{ $positions['totals']['gross_cost'] }} MAD</th><th>{{ $positions['totals']['accumulated_depreciation'] }} MAD</th><th>{{ $positions['totals']['accumulated_impairment'] }} MAD</th><th>{{ $positions['totals']['net_book_value'] }} MAD</th><th colspan="2"></th></tr></tfoot>
        </table>
    </div>
</section>

<section class="card">
    <h2>Brouillons à traiter</h2>
    <div class="table-wrap"><table><thead><tr><th>Registre</th><th>Nombre</th></tr></thead><tbody>
        <tr><td>Acquisitions</td><td>{{ $pending['acquisitions'] }}</td></tr>
        <tr><td>Amortissements</td><td>{{ $pending['depreciations'] }}</td></tr>
        <tr><td>Dépréciations</td><td>{{ $pending['impairments'] }}</td></tr>
        <tr><td>Sorties</td><td>{{ $pending['disposals'] }}</td></tr>
    </tbody></table></div>
    <p class="muted">Les écritures approuvées sont immuables. Les montants présentés proviennent des registres approuvés et ne calculent pas automatiquement les durées ou taux légaux d’amortissement.</p>
</section>
@endsection

@push('styles')
<style>
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px}
.dashboard-card{display:flex;flex-direction:column;gap:8px;margin:0}
.dashboard-card strong{font-size:30px;color:#153d34}
.dashboard-card small{color:#65737e}
</style>
@endpush
