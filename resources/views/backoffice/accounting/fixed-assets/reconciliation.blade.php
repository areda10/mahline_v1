@extends('layouts.admin')

@section('title', 'Rapprochement des immobilisations')

@section('content')
<div class="page-header">
    <div><h1>Contrôle des immobilisations</h1><p class="muted">Coopérative : {{ $cooperative->getKey() }}</p></div>
    <a class="button button-secondary" href="{{ route('backoffice.accounting.fixed-assets.index', ['cooperativeId' => $cooperative->getKey(), 'as_of_date' => $asOfDate]) }}">Retour au registre</a>
</div>

<section class="card">
    <h2>Intégrité des événements approuvés</h2>
    <p>Résultat : <strong>{{ $registerAudit['status'] === 'reconciled' ? 'Conforme' : 'Anomalies détectées' }}</strong></p>
    <p>Événements contrôlés : {{ $registerAudit['checked'] }}</p>
    @if ($registerAudit['discrepancies'] !== [])
        <div class="table-wrap"><table><thead><tr><th>Type</th><th>Immobilisation</th><th>Registre</th><th>Motif</th></tr></thead><tbody>
        @foreach ($registerAudit['discrepancies'] as $item)
            <tr><td>{{ $item['kind'] }}</td><td>{{ $item['asset_reference'] }}</td><td>{{ $item['register_id'] }}</td><td>{{ $item['reason'] }}</td></tr>
        @endforeach
        </tbody></table></div>
    @else
        <p class="empty">Aucune anomalie détectée dans les événements approuvés contrôlés.</p>
    @endif
</section>

<section class="card">
    <h2>Rapprochement registres / grand livre</h2>
    <p>Résultat : <strong>{{ $balances['status'] === 'reconciled' ? 'Soldes rapprochés' : 'Écarts détectés' }}</strong></p>
    <div class="table-wrap"><table><thead><tr><th>Compte</th><th>Registre</th><th>Grand livre</th><th>Écart</th></tr></thead><tbody>
    @forelse ($balances['accounts'] as $account)
        <tr><td>{{ $account['account_code'] }}</td><td>{{ $account['register_balance'] }} MAD</td><td>{{ $account['ledger_balance'] }} MAD</td><td>{{ $account['difference'] }} MAD</td></tr>
    @empty
        <tr><td colspan="4" class="empty">Aucun compte concerné par les registres approuvés.</td></tr>
    @endforelse
    </tbody></table></div>
    <p class="muted">Le contrôle porte sur les comptes référencés par les registres approuvés ; il ne prouve pas l’exhaustivité de tous les actifs ou comptes de classe 2/28/29.</p>
</section>
@endsection
