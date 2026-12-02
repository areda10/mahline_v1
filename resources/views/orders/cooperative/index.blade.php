@extends(auth()->user()->hasRole('super_admin_root') ? 'layouts.root' : (auth()->user()->hasRole('user') ? 'layouts.user' : 'layouts.admin'))

@section('title', 'Boîte de réception des commandes')

@push('styles')
<style>
.order-inbox-table{min-width:760px}
@media(max-width:680px){
.order-inbox-table{min-width:0}
.order-inbox-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.order-inbox-table,.order-inbox-table tbody{display:block;width:100%}
.order-inbox-table tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:3px 12px;padding:12px;border:1px solid #e5ece7;border-radius:10px;margin-bottom:10px;background:#fff}
.order-inbox-table td{display:block;padding:3px 0;border:0;min-width:0;overflow-wrap:anywhere}
.order-inbox-table td:nth-child(-n+7){grid-column:1/-1;font-size:13px}
.order-inbox-table td:first-child{grid-column:1;font-size:15px}
.order-inbox-table td:last-child{grid-column:2;grid-row:1/3;align-self:center}
.order-inbox-table td:before{content:attr(data-label) ": ";font-weight:700;color:#65736e}
.order-inbox-table td:first-child:before,.order-inbox-table td:last-child:before{content:none}
.order-inbox-table .button{min-height:40px}
}
</style>
@endpush

@section('content')
@php($routePrefix = auth()->user()->hasRole('super_admin_root') ? 'root.backoffice' : 'backoffice')
<div class="page-header">
    <div>
        <h1>Commandes à traiter</h1>
        <p class="muted">Sous-commandes des coopératives accessibles à votre compte.</p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route($routePrefix.'.orders.cooperative.index') }}" class="form-grid">
        <label>
            Référence, client ou e-mail
            <input type="text" name="q" value="{{ request('q') }}" maxlength="100">
        </label>
        <label>
            Statut
            <select name="status">
                <option value="">Tous les statuts</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                        {{ ucfirst(str_replace('_', ' ', $status->value)) }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="actions">
            <button class="button" type="submit">Filtrer</button>
            <a class="button button-secondary" href="{{ route($routePrefix.'.orders.cooperative.index') }}">Réinitialiser</a>
        </div>
    </form>
</div>

<div class="card">
    @if($suborders->isEmpty())
        <div class="empty">Aucune sous-commande ne correspond aux filtres.</div>
    @else
        <div class="table-wrap">
            <table class="order-inbox-table">
                <thead>
                    <tr>
                        <th>Sous-commande</th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Coopérative</th>
                        <th>Statut</th>
                        <th>Échéance de réponse</th>
                        <th>Total produits</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($suborders as $suborder)
                        <tr>
                            <td data-label="Sous-commande"><strong><a href="{{ route($routePrefix.'.orders.cooperative.show', $suborder) }}">{{ $suborder->reference }}</a></strong></td>
                            <td data-label="Commande"><a href="{{ route($routePrefix.'.orders.cooperative.show', $suborder) }}">{{ $suborder->order?->reference }}</a></td>
                            <td data-label="Client">
                                {{ $suborder->order?->customer?->display_name ?? 'Client' }}
                                <div class="muted">{{ $suborder->order?->customer?->email }}</div>
                            </td>
                            <td data-label="Coopérative">{{ $suborder->cooperative?->name }}</td>
                            <td data-label="Statut"><span class="badge">{{ ucfirst(str_replace('_', ' ', $suborder->status->value)) }}</span></td>
                            <td data-label="Échéance">
                                {{ $suborder->response_deadline_at?->format('d/m/Y H:i') ?? 'Non définie' }}
                                @if($suborder->response_overdue_at)
                                    <div class="muted">Délai dépassé</div>
                                @endif
                            </td>
                            <td data-label="Total produits">{{ number_format((float) $suborder->items_subtotal, 2, ',', ' ') }} MAD</td>
                            <td data-label="Action">
                                <a class="button button-small" href="{{ route($routePrefix.'.orders.cooperative.show', $suborder) }}">Détail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $suborders->links() }}</div>
    @endif
</div>
@endsection
