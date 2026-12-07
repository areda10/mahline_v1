<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport Inventory MAHLINE</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #202124; }
        .mahline-pdf-logo { width: 170px; height: auto; display: block; margin: 0 0 8px; }
.pdf-brand { display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }
h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 13px; margin-top: 20px; }
        .meta { color: #5f6368; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d7dce1; padding: 5px; text-align: left; }
        th { background: #f1f3f4; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <div class="pdf-brand"><img class="mahline-pdf-logo" src="{{ public_path('images/branding/mahline-logo.jpg') }}" alt="MAHLINE"></div>
    <h1>Rapport de stock</h1>
    <div class="meta">
        Coopérative : {{ $cooperativeName }} · Généré le {{ $generatedAt->format('d/m/Y H:i') }}
        @if($simplified) · Rapport simplifié @endif
    </div>

    <h2>État des stocks</h2>
    <table>
        <thead>
            <tr>
                <th>Type</th><th>Produit / variante</th><th>Unité</th><th>Disponibilité</th>
                @unless($simplified)
                    <th>Physique</th><th>Réservé</th><th>Quarantaine</th><th>Quarantaine autorisée</th><th>Disponible</th><th>Seuil bas</th>
                @endunless
            </tr>
        </thead>
        <tbody>
            @forelse($stocks as $stock)
                <tr>
                    <td>{{ $stock['stockable_type'] }}</td>
                    <td>{{ $stock['stockable_name'] }}</td>
                    <td>{{ $stock['unit_code'] }}</td>
                    <td>{{ $stock['status'] }}</td>
                    @unless($simplified)
                        <td>{{ mahline_quantity($stock['quantity_on_hand'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['quantity_reserved'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['quantity_quarantined'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['quantity_quarantine_authorized'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['available_quantity'], $stock['unit_code']) }}</td>
                        <td>{{ mahline_quantity($stock['low_stock_threshold'], $stock['unit_code']) }}</td>
                    @endunless
                </tr>
            @empty
                <tr><td colspan="{{ $simplified ? 4 : 10 }}">Aucun stock enregistré.</td></tr>
            @endforelse
        </tbody>
    </table>

    @unless($simplified)
        <h2>Historique des mouvements (5000 maximum)</h2>
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>Variation</th><th>Motif</th><th>Produit / variante</th><th>Auteur</th></tr></thead>
            <tbody>
                @forelse($movements as $movement)
                    <tr>
                        <td>{{ $movement->occurred_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $movement->movement_type }}</td>
                        <td>{{ mahline_quantity($movement->quantity_delta, $movement->unit_code) }} {{ $movement->unit_code }}</td>
                        <td>{{ $movement->reason }}</td>
                        <td>{{ $movement->stockable_name ?? 'Produit indisponible' }}</td>
                        <td>{{ $movement->actor_id }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Aucun mouvement.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>Alertes de stock</h2>
        <table>
            <thead><tr><th>Type</th><th>Déclenchée le</th><th>Disponibilité au déclenchement</th><th>Seuil</th><th>Clôturée le</th></tr></thead>
            <tbody>
                @forelse($alerts as $alert)
                    <tr><td>{{ $alert->alert_type }}</td><td>{{ $alert->triggered_at?->format('d/m/Y H:i') }}</td><td>{{ mahline_quantity($alert->available_quantity_at_trigger, $alert->stock?->unit_code) }}</td><td>{{ $alert->threshold_at_trigger !== null ? mahline_quantity($alert->threshold_at_trigger, $alert->stock?->unit_code) : '—' }}</td><td>{{ $alert->cleared_at?->format('d/m/Y H:i') ?? 'Active' }}</td></tr>
                @empty
                    <tr><td colspan="5">Aucune alerte.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>Inventaires physiques</h2>
        <table>
            <thead><tr><th>Session</th><th>Début</th><th>Statut</th><th>Stock</th><th>Théorique</th><th>Compté</th><th>Écart</th><th>Motif</th></tr></thead>
            <tbody>
                @forelse($countSessions as $session)
                    @foreach($session->items as $item)
                        <tr><td>Session</td><td>{{ $session->started_at?->format('d/m/Y H:i') }}</td><td>{{ $session->status }}</td><td>{{ $item->stockable_name ?? 'Produit indisponible' }}</td><td>{{ mahline_quantity($item->expected_quantity, $item->stock?->unit_code) }}</td><td>{{ $item->counted_quantity !== null ? mahline_quantity($item->counted_quantity, $item->stock?->unit_code) : '—' }}</td><td>{{ $item->difference_quantity !== null ? mahline_quantity($item->difference_quantity, $item->stock?->unit_code) : '—' }}</td><td>{{ $item->difference_reason }}</td></tr>
                    @endforeach
                @empty
                    <tr><td colspan="8">Aucune session d’inventaire.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>Quarantaines et inspections</h2>
        <table>
            <thead><tr><th>Reçue le</th><th>Stock</th><th>Quantité reçue</th><th>Restante</th><th>Autorisée</th><th>Statut</th><th>Inspection</th><th>Motif</th></tr></thead>
            <tbody>
                @forelse($quarantines as $quarantine)
                    <tr><td>{{ $quarantine->received_at?->format('d/m/Y H:i') }}</td><td>{{ $quarantine->stockable_name ?? 'Produit indisponible' }}</td><td>{{ mahline_quantity($quarantine->quantity_received, $quarantine->stock?->unit_code) }}</td><td>{{ mahline_quantity($quarantine->quantity_remaining, $quarantine->stock?->unit_code) }}</td><td>{{ mahline_quantity($quarantine->quantity_authorized, $quarantine->stock?->unit_code) }}</td><td>{{ $quarantine->status }}</td><td>{{ $quarantine->inspection_result }}</td><td>{{ $quarantine->inspection_reason ?? $quarantine->reason }}</td></tr>
                @empty
                    <tr><td colspan="8">Aucune quarantaine.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endunless
    <p class="muted">Document confidentiel — MAHLINE</p>
</body>
</html>
