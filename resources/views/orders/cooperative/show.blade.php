@extends(auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', 'Détail de la sous-commande')

@section('content')
@php
    $isAdmin = auth()->user()->hasAnyRole(['super_admin_root', 'super_admin']);
    $isCooperativeAdmin = auth()->user()->hasRole('cooperative_admin');
    $canFulfill = auth()->user()->hasAnyRole(['super_admin', 'cooperative_admin', 'user']);
    $isRoot = auth()->user()->hasRole('super_admin_root');
    $isAwaiting = $suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::AWAITING_COOPERATIVE;
    $deadlineOpen = $suborder->response_deadline_at !== null && $suborder->response_deadline_at->isFuture();
    $routeBase = $routePrefix.'.orders.cooperative';
    $address = $suborder->order?->delivery_address_snapshot ?? [];
    $fixedMaximum = $suborder->created_at?->copy()->addHours(24);
    $rootEscalationReached = $fixedMaximum !== null && $fixedMaximum->lessThanOrEqualTo(now());
    $adminDecisionAvailable = $isAdmin && (
        $isRoot && $rootEscalationReached
        || auth()->user()->hasRole('super_admin') && !$deadlineOpen
    );
@endphp

<div class="page-header">
    <div>
        <h1>Sous-commande {{ $suborder->reference }}</h1>
        <p class="muted">Commande {{ $suborder->order?->reference }} — {{ $suborder->cooperative?->name }}</p>
    </div>
    <a class="button button-secondary" href="{{ route($routeBase.'.index') }}">Retour à la boîte de réception</a>
</div>

@if($errors->any())
    <div class="alert alert-error" role="alert">
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="card">
    <h2>Résumé</h2>
    <dl>
        <dt>Statut</dt><dd>{{ ucfirst(str_replace('_', ' ', $suborder->status->value)) }}</dd>
        <dt>Client</dt><dd>{{ $suborder->order?->customer?->display_name }} — {{ $suborder->order?->customer?->email }}</dd>
        <dt>Créée le</dt><dd>{{ $suborder->created_at?->format('d/m/Y H:i') }}</dd>
        <dt>Réponse attendue avant</dt><dd>{{ $suborder->response_deadline_at?->format('d/m/Y H:i') ?? 'Non définie' }}</dd>
        <dt>Réponse enregistrée le</dt><dd>{{ $suborder->responded_at?->format('d/m/Y H:i') ?? 'En attente' }}</dd>
        <dt>Sous-total produits</dt><dd>{{ mahline_money($suborder->items_subtotal) }}</dd>
        <dt>Frais de livraison enregistrés</dt><dd>{{ mahline_money($suborder->delivery_fee) }}</dd>
        <dt>Total enregistré</dt><dd>{{ mahline_money($suborder->grand_total) }}</dd>
        @if($suborder->refusal_reason)
            <dt>Motif du refus</dt><dd>{{ $suborder->refusal_reason }}</dd>
        @endif
        @if($suborder->substituted_by_admin_id)
            <dt>Intervention administrative</dt><dd>{{ $suborder->substitutedByAdmin?->display_name ?? 'Administrateur' }} — {{ $suborder->substitution_reason }}</dd>
        @endif
    </dl>
</div>

@if($isRoot)
<div class="card">
    <h2>Suivi opérationnel Delivery</h2>
    @if($deliveryMission)
        <dl>
            <dt>Mission</dt><dd>{{ $deliveryMission->getKey() }}</dd>
            <dt>Transporteur</dt><dd>{{ $deliveryMission->carrier?->name ?? 'Transporteur non affecté' }}</dd>
            <dt>Statut de la mission</dt><dd>{{ ucfirst(str_replace('_', ' ', $deliveryMission->status)) }}</dd>
            <dt>COD attendu</dt><dd>{{ mahline_money($deliveryMission->cod_expected_amount) }}</dd>
            <dt>COD encaissé</dt><dd>{{ $deliveryMission->cod_collected_amount !== null ? mahline_money($deliveryMission->cod_collected_amount) : 'Pas encore encaissé' }}</dd>
            <dt>Prise en charge</dt><dd>{{ $deliveryMission->picked_at?->format('d/m/Y H:i') ?? 'Non enregistrée' }}</dd>
            <dt>Livraison</dt><dd>{{ $deliveryMission->delivered_at?->format('d/m/Y H:i') ?? 'Non enregistrée' }}</dd>
        </dl>
        @if($deliveryMission->events->isNotEmpty())
            <h3>Événements transporteur</h3>
            @foreach($deliveryMission->events as $deliveryEvent)
                <div class="muted" style="padding:8px 0;border-bottom:1px solid #e5eaed">
                    {{ ucfirst(str_replace('_', ' ', $deliveryEvent->event_type)) }}
                    — {{ $deliveryEvent->occurred_at?->format('d/m/Y H:i') }}
                    @if($deliveryEvent->metadata['root_reason'] ?? false)
                        <div>Motif Root : {{ $deliveryEvent->metadata['root_reason'] }}</div>
                    @endif
                </div>
            @endforeach
        @endif
    @else
        <p class="muted">Aucune mission Delivery n’est encore liée à cette sous-commande.</p>
        @if(in_array($suborder->status, [
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::READY_FOR_SHIPMENT,
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::SHIPPED,
        ], true))
            <p class="muted">Attention : le statut Orders indique une expédition, mais la mission Delivery est absente. Ne confirmez pas une livraison sans mission.</p>
        @endif
    @endif
</div>
@endif

@if($isRoot && $suborder->order)
@php
    $globalCancellationAllowed = $suborder->order->cooperativeOrders->contains(fn ($child) => in_array($child->status, [
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::AWAITING_COOPERATIVE,
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::CONFIRMED,
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::PREPARING,
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::READY_FOR_SHIPMENT,
        ], true))
        && $suborder->order->cooperativeOrders->every(fn ($child) => !in_array($child->status, [
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::SHIPPED,
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::DELIVERED,
            \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::RETURNED,
        ], true));
@endphp
<div class="card">
    <h2>Intervention Root — commande principale</h2>
    <p class="muted">Le statut global est calculé automatiquement depuis les sous-commandes. Root peut uniquement demander une annulation globale lorsqu’aucune sous-commande n’est déjà prise en charge ou livrée.</p>
    @if($globalCancellationAllowed)
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.order-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \\App\\Domains\\Orders\\Enums\\OrderStatus::CANCELLED->value }}">
            <label>Motif obligatoire de l’annulation
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button button-danger" type="submit">Annuler toute la commande</button>
        </form>
    @else
        <p class="muted">L’annulation globale est bloquée : une sous-commande est déjà en livraison ou livrée.</p>
    @endif
</div>
<div class="card">
    <h2>Intervention Root — sous-commande</h2>
    <p class="muted">Les actions passent par les services métier Orders, Delivery et Inventory. Les statuts ne peuvent pas être forcés arbitrairement.</p>
    @if($suborder->status === \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::CONFIRMED)
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::PREPARING->value }}">
            <label>Motif de démarrage de préparation
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">Commencer la préparation</button>
        </form>
    @elseif($suborder->status === \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::PREPARING)
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::READY_FOR_SHIPMENT->value }}">
            <label>Motif de validation de préparation
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">Marquer comme prête à l’envoi</button>
        </form>
    @elseif(in_array($suborder->status, [\\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::READY_FOR_SHIPMENT, \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::SHIPPED], true) && $deliveryMission !== null)
        <p class="muted">La mission est prête ou prise en charge. Confirmez la livraison uniquement après vérification auprès du transporteur et saisissez le montant COD réellement encaissé.</p>
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::DELIVERED->value }}">
            <label>Montant COD réellement encaissé (MAD)
                <input type="number" name="collected_amount" min="0" step="0.01" required value="{{ old('collected_amount') }}" placeholder="Ex. 250.00">
            </label>
            <label>Confirmation du transporteur et motif obligatoire
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button" type="submit">Confirmer la livraison et l’encaissement</button>
        </form>
    @endif
    @if(in_array($suborder->status, [
        \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::AWAITING_COOPERATIVE,
        \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::CONFIRMED,
        \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::PREPARING,
        \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::READY_FOR_SHIPMENT,
    ], true))
        <form method="POST" action="{{ route('root.backoffice.orders.cooperative.suborder-status', $suborder) }}" class="form-grid">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ \\App\\Domains\\Orders\\Enums\\CooperativeOrderStatus::CANCELLED->value }}">
            <label>Motif obligatoire de l’annulation
                <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
            </label>
            <button class="button button-danger" type="submit">Annuler cette sous-commande</button>
        </form>
    @endif
</div>
@endif

<div class="card">
    <h2>Articles</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Article</th><th>Quantité</th><th>Prix unitaire</th><th>Total ligne</th></tr></thead>
            <tbody>
                @foreach($suborder->items as $item)
                    @php($snapshot = $item->product_snapshot ?? [])
                    <tr>
                        <td>
                            {{ $snapshot['product_name'] ?? 'Article' }}
                            @if(!empty($snapshot['variant_label']))
                                <div class="muted">{{ $snapshot['variant_label'] }}</div>
                            @endif
                        </td>
                        <td>{{ number_format((float) $item->quantity, 0, ',', ' ') }} {{ $snapshot['unit_label'] ?? $item->unit }}</td>
                        <td>{{ mahline_money($item->unit_price) }}</td>
                        <td>{{ mahline_money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Adresse de livraison enregistrée</h2>
    <p>
        {{ $address['address'] ?? '' }}
        {{ $address['address_line_2'] ?? '' }}<br>
        {{ $address['postal_code'] ?? '' }} {{ $address['city'] ?? '' }}<br>
        {{ $address['region'] ?? '' }} {{ $address['country'] ?? '' }}
    </p>
</div>

@if($isAwaiting)
    @if($isCooperativeAdmin)
    <div class="card">
        <h2>Réponse de la coopérative</h2>
        @if($deadlineOpen)
            <p>La réponse doit être enregistrée avant le {{ $suborder->response_deadline_at->format('d/m/Y à H:i') }}.</p>
            <div class="form-grid">
                <form method="POST" action="{{ route($routeBase.'.confirm', $suborder) }}">
                    @csrf
                    <button class="button" type="submit">Confirmer et réserver le stock</button>
                </form>
                <form method="POST" action="{{ route($routeBase.'.refuse', $suborder) }}">
                    @csrf
                    <label>Motif obligatoire du refus
                        <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
                    </label>
                    <button class="button button-danger" type="submit">Refuser la sous-commande</button>
                </form>
            </div>
        @else
            <p class="muted">Le délai de réponse est dépassé. La confirmation ou le refus par la coopérative n'est plus disponible.</p>
        @endif
    </div>
    @endif

    @if($adminDecisionAvailable)
        <div class="card">
            <h2>Intervention administrative</h2>
            @if(auth()->user()->hasRole('super_admin_root'))
                <p class="muted">Le délai de 24 heures est dépassé. Vous pouvez également prendre une décision à la place de la coopérative. Un motif est obligatoire.</p>
            @else
                <p class="muted">Le délai de 12 heures de la coopérative est dépassé. En tant que super_admin affecté, vous pouvez confirmer ou refuser cette sous-commande tant qu'aucune décision n'a été enregistrée. Un motif est obligatoire.</p>
            @endif
            <div class="form-grid">
                <form method="POST" action="{{ route($routeBase.'.administrative-decision', $suborder) }}">
                    @csrf
                    <input type="hidden" name="accept" value="1">
                    <label>Motif de la confirmation administrative
                        <textarea name="reason" required minlength="3" maxlength="2000"></textarea>
                    </label>
                    <button class="button" type="submit">Confirmer administrativement</button>
                </form>
                <form method="POST" action="{{ route($routeBase.'.administrative-decision', $suborder) }}">
                    @csrf
                    <input type="hidden" name="accept" value="0">
                    <label>Motif du refus administratif
                        <textarea name="reason" required minlength="3" maxlength="2000"></textarea>
                    </label>
                    <button class="button button-danger" type="submit">Refuser administrativement</button>
                </form>
            </div>
        </div>
    @endif

    @if($isAdmin && $fixedMaximum && $fixedMaximum->isFuture())
        <div class="card">
            <h2>Prolonger le délai</h2>
            <p class="muted">La nouvelle échéance doit être postérieure à l'échéance actuelle et ne peut pas dépasser {{ $fixedMaximum->format('d/m/Y H:i') }} (fenêtre maximale de 24 heures à compter de la création).</p>
            <form method="POST" action="{{ route($routeBase.'.extend-deadline', $suborder) }}">
                @csrf
                <div class="form-grid">
                    <label>Nouvelle échéance
                        <input type="datetime-local" name="response_deadline_at" required
                            min="{{ now()->format('Y-m-d\TH:i') }}"
                            max="{{ $fixedMaximum->format('Y-m-d\TH:i') }}"
                            value="{{ old('response_deadline_at') }}">
                    </label>
                    <label>Motif obligatoire
                        <textarea name="reason" required minlength="3" maxlength="2000">{{ old('reason') }}</textarea>
                    </label>
                </div>
                <button class="button" type="submit">Enregistrer la prolongation</button>
            </form>
        </div>
    @endif
@endif

@if($canFulfill && $suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::CONFIRMED)
    <div class="card">
        <h2>Préparation de la commande</h2>
        <p>La commande a été confirmée par le responsable de la coopérative. Vous pouvez commencer sa préparation.</p>
        <form method="POST" action="{{ route($routeBase.'.start-preparation', $suborder) }}">
            @csrf
            <button class="button" type="submit">Commencer la préparation</button>
        </form>
    </div>
@endif

@if($canFulfill && $suborder->status === \App\Domains\Orders\Enums\CooperativeOrderStatus::PREPARING)
    <div class="card">
        <h2>Préparation en cours</h2>
        <p>Lorsque tous les articles sont préparés, indiquez que la commande est prête à être envoyée au client.</p>
        <form method="POST" action="{{ route($routeBase.'.ready-for-shipment', $suborder) }}">
            @csrf
            <button class="button" type="submit">Marquer comme prête à l’envoi</button>
        </form>
    </div>
@endif

<div class="card">
    <h2>Historique des décisions</h2>
    @forelse($suborder->statusHistories as $history)
        <div style="padding:12px 0;border-bottom:1px solid #e5eaed">
            <strong>{{ $history->from_status ?? 'Création' }} → {{ $history->to_status }}</strong>
            <div class="muted">{{ $history->occurred_at?->format('d/m/Y H:i') }} — {{ $history->actor_role ?? 'système' }}</div>
            @if($history->reason)<p>{{ $history->reason }}</p>@endif
        </div>
    @empty
        <p class="muted">Aucun événement historisé.</p>
    @endforelse
</div>
@endsection
