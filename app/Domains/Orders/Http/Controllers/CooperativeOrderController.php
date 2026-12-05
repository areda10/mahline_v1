<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Delivery\Events\DeliveryCodCollected;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Delivery\Services\DeliveryMissionService;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Services\CooperativeOrderFulfillmentService;
use App\Domains\Orders\Services\CooperativeOrderResponseService;
use App\Domains\Orders\Services\RootOrderStatusOverrideService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CooperativeOrderController
{
    public function __construct(
        private readonly CooperativeOrderResponseService $responses,
        private readonly CooperativeOrderFulfillmentService $fulfillment,
        private readonly RootOrderStatusOverrideService $rootStatusOverride,
    ) {}

    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'suborder' => ['nullable', 'string', 'max:100'],
            'order' => ['nullable', 'string', 'max:100'],
            'customer' => ['nullable', 'string', 'max:150'],
            'cooperative' => ['nullable', 'string', 'max:26'],
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (CooperativeOrderStatus $status): string => $status->value,
                CooperativeOrderStatus::cases(),
            ))],
            'deadline_from' => ['nullable', 'date'],
            'deadline_to' => ['nullable', 'date', 'after_or_equal:deadline_from'],
            'deadline_state' => ['nullable', 'string', Rule::in(['overdue', 'upcoming', 'undefined'])],
            'total_min' => ['nullable', 'numeric', 'min:0'],
            'total_max' => ['nullable', 'numeric', 'min:0', 'gte:total_min'],
        ]);

        $query = $this->visibleSuborders($request->user());

        if (($data['q'] ?? '') !== '') {
            $term = trim($data['q']);
            $query->where(static function (Builder $builder) use ($term): void {
                $builder->where('reference', 'like', '%'.$term.'%')
                    ->orWhereHas('order', static fn (Builder $order): Builder => $order->where('reference', 'like', '%'.$term.'%'))
                    ->orWhereHas('order.customer', static fn (Builder $customer): Builder => $customer
                        ->where('display_name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%'));
            });
        }

        foreach (['suborder' => 'reference'] as $filter => $column) {
            if (($data[$filter] ?? '') !== '') {
                $query->where($column, 'like', '%'.trim($data[$filter]).'%');
            }
        }

        if (($data['order'] ?? '') !== '') {
            $query->whereHas('order', static fn (Builder $order): Builder => $order
                ->where('reference', 'like', '%'.trim($data['order']).'%'));
        }

        if (($data['customer'] ?? '') !== '') {
            $term = trim($data['customer']);
            $query->whereHas('order.customer', static fn (Builder $customer): Builder => $customer
                ->where('display_name', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%'));
        }

        if (($data['cooperative'] ?? '') !== '') {
            $query->where('cooperative_id', $data['cooperative']);
        }

        if (($data['status'] ?? '') !== '') {
            $query->where('status', $data['status']);
        }

        if (($data['deadline_from'] ?? '') !== '') {
            $query->whereDate('response_deadline_at', '>=', $data['deadline_from']);
        }

        if (($data['deadline_to'] ?? '') !== '') {
            $query->whereDate('response_deadline_at', '<=', $data['deadline_to']);
        }

        if (($data['deadline_state'] ?? '') === 'overdue') {
            $query->whereNotNull('response_deadline_at')
                ->where('response_deadline_at', '<', now())
                ->whereNull('responded_at');
        } elseif (($data['deadline_state'] ?? '') === 'upcoming') {
            $query->whereNotNull('response_deadline_at')
                ->where('response_deadline_at', '>=', now())
                ->whereNull('responded_at');
        } elseif (($data['deadline_state'] ?? '') === 'undefined') {
            $query->whereNull('response_deadline_at');
        }

        if (isset($data['total_min'])) {
            $query->where('items_subtotal', '>=', $data['total_min']);
        }

        if (isset($data['total_max'])) {
            $query->where('items_subtotal', '<=', $data['total_max']);
        }

        $cooperativeIds = (clone $this->visibleSuborders($request->user()))
            ->select('cooperative_id')
            ->distinct()
            ->pluck('cooperative_id');

        return view('orders.cooperative.index', [
            'suborders' => $query->latest('created_at')->paginate(20)->withQueryString(),
            'statuses' => CooperativeOrderStatus::cases(),
            'cooperatives' => Cooperative::query()->whereIn('id', $cooperativeIds)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, string $cooperativeOrderId): View
    {
        $suborder = $this->visibleSuborders($request->user())
            ->with('order.cooperativeOrders')
            ->whereKey($cooperativeOrderId)
            ->firstOrFail();

        $deliveryMission = $request->user()->hasRole('super_admin_root')
            ? DeliveryMission::query()
                ->with(['carrier', 'events'])
                ->where('cooperative_order_id', (string) $suborder->getKey())
                ->first()
            : null;

        return view('orders.cooperative.show', [
            'suborder' => $suborder,
            'deliveryMission' => $deliveryMission,
            'routePrefix' => $request->user()->hasRole('super_admin_root') ? 'root.backoffice' : 'backoffice',
        ]);
    }

    public function confirm(Request $request, string $cooperativeOrderId)
    {
        $suborder = $this->visibleSuborders($request->user())->whereKey($cooperativeOrderId)->firstOrFail();
        $this->responses->confirmByCooperative($suborder, $request->user());

        return back()->with('success', 'La sous-commande a été confirmée et le stock a été réservé.');
    }

    public function refuse(Request $request, string $cooperativeOrderId)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $suborder = $this->visibleSuborders($request->user())->whereKey($cooperativeOrderId)->firstOrFail();
        $this->responses->refuseByCooperative($suborder, $request->user(), $data['reason']);

        return back()->with('success', 'La sous-commande a été refusée.');
    }

    public function administrativeDecision(Request $request, string $cooperativeOrderId)
    {
        $data = $request->validate([
            'accept' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $suborder = $this->visibleSuborders($request->user())->whereKey($cooperativeOrderId)->firstOrFail();
        $this->responses->decideOnBehalf(
            $suborder,
            $request->user(),
            (bool) $data['accept'],
            $data['reason'],
        );

        return back()->with('success', 'La décision administrative a été enregistrée.');
    }

    public function extendDeadline(Request $request, string $cooperativeOrderId)
    {
        $data = $request->validate([
            'response_deadline_at' => ['required', 'date', 'after:now'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $suborder = $this->visibleSuborders($request->user())->whereKey($cooperativeOrderId)->firstOrFail();
        $this->responses->extendResponseDeadline(
            $suborder,
            $request->user(),
            Carbon::parse($data['response_deadline_at']),
            $data['reason'],
        );

        return back()->with('success', 'Le délai de réponse a été prolongé.');
    }

    public function startPreparation(Request $request, string $cooperativeOrderId)
    {
        $suborder = $this->visibleSuborders($request->user())->whereKey($cooperativeOrderId)->firstOrFail();
        $this->fulfillment->startPreparation($suborder, $request->user());

        return back()->with('success', 'La préparation de la commande a commencé.');
    }

    public function markReadyForShipment(Request $request, string $cooperativeOrderId)
    {
        $suborder = $this->visibleSuborders($request->user())->whereKey($cooperativeOrderId)->firstOrFail();
        $this->fulfillment->markReadyForShipment($suborder, $request->user());

        return back()->with('success', 'La commande est prête à être envoyée. Le client a été notifié.');
    }

    public function rootUpdateOrderStatus(Request $request, string $cooperativeOrderId)
    {
        abort_unless($request->user()->hasRole('super_admin_root'), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(static fn (OrderStatus $status): string => $status->value, OrderStatus::cases()))],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $suborder = CooperativeOrder::query()->with('order')->whereKey($cooperativeOrderId)->firstOrFail();
        $this->rootStatusOverride->updateOrder($suborder->order, $request->user(), OrderStatus::from($data['status']), $data['reason']);

        return back()->with('success', 'Le statut de la commande principale a été modifié par Root.');
    }

    public function rootUpdateSuborderStatus(Request $request, string $cooperativeOrderId)
    {
        abort_unless($request->user()->hasRole('super_admin_root'), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(static fn (CooperativeOrderStatus $status): string => $status->value, CooperativeOrderStatus::cases()))],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'collected_amount' => ['required_if:status,delivered', 'nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ]);
        $suborder = CooperativeOrder::query()->whereKey($cooperativeOrderId)->firstOrFail();
        $targetStatus = CooperativeOrderStatus::from($data['status']);

        if (in_array($targetStatus, [CooperativeOrderStatus::CONFIRMED, CooperativeOrderStatus::REFUSED], true)
            && $suborder->status === CooperativeOrderStatus::AWAITING_COOPERATIVE) {
            $this->responses->decideOnBehalf(
                $suborder,
                $request->user(),
                $targetStatus === CooperativeOrderStatus::CONFIRMED,
                $data['reason'],
            );

            return back()->with('success', 'La décision Root a été enregistrée avec les opérations de stock et de notification associées.');
        }

        if ($targetStatus === CooperativeOrderStatus::PREPARING) {
            $this->fulfillment->startPreparation($suborder, $request->user(), $data['reason']);

            return back()->with('success', 'La préparation a été lancée par Root via le workflow Orders.');
        }

        if ($targetStatus === CooperativeOrderStatus::READY_FOR_SHIPMENT) {
            $this->fulfillment->markReadyForShipment($suborder, $request->user(), $data['reason']);

            return back()->with('success', 'La sous-commande est prête à l’envoi ; la mission Delivery sera créée par le workflow.');
        }

        if ($targetStatus === CooperativeOrderStatus::DELIVERED) {
            $mission = DeliveryMission::query()->where('cooperative_order_id', (string) $suborder->getKey())->firstOrFail();
            $delivered = app(DeliveryMissionService::class)->markDeliveredByRoot(
                $mission, $request->user(), (string) $data['collected_amount'], $data['reason'],
            );
            $details = app(OrderDeliveryDetailsReader::class)
                ->forSuborders([(string) $delivered->cooperative_order_id])[(string) $delivered->cooperative_order_id] ?? abort(404);

            Event::dispatch(new DeliveryCodCollected([
                'order_id' => $details->orderId,
                'cooperative_order_id' => $details->cooperativeOrderId,
                'cooperative_id' => $details->cooperativeId,
                'customer_id' => $details->customerId,
                'order_reference' => $details->orderReference,
                'cooperative_order_reference' => $details->cooperativeOrderReference,
                'expected_amount' => (string) $delivered->cod_expected_amount,
                'collected_amount' => (string) $delivered->cod_collected_amount,
                'expected_suborder_count' => $details->cooperativeOrderCount,
                'items_subtotal' => $details->itemsSubtotal,
                'delivery_fee' => $details->deliveryFee,
                'grand_total' => $details->grandTotal,
                'items' => $details->items,
            ]));

            return back()->with('success', 'Livraison confirmée après vérification auprès du transporteur ; encaissement COD transmis à Finance.');
        }

        if ($targetStatus === CooperativeOrderStatus::CANCELLED) {
            $this->rootStatusOverride->updateSuborder($suborder, $request->user(), $targetStatus, $data['reason']);

            return back()->with('success', 'La sous-commande a été annulée via le workflow de sécurité Root.');
        }

        throw ValidationException::withMessages([
            'status' => ['Cette transition n’est pas disponible pour Root en V1. Utilisez le workflow métier autorisé ou attendez la V2 pour les retours et le pilotage direct de l’expédition.'],
        ]);
    }

    private function visibleSuborders(User $actor): Builder
    {
        $query = CooperativeOrder::query()->with([
            'cooperative',
            'order.customer',
            'items',
            'statusHistories.actor',
        ]);

        if ($actor->hasRole('super_admin_root')) {
            return $query;
        }

        if ($actor->hasRole('super_admin')) {
            return $query->whereIn(
                'cooperative_id',
                $actor->cooperatives()->select('cooperatives.id'),
            );
        }

        if (($actor->hasRole('cooperative_admin') || $actor->hasRole('user')) && $actor->cooperative_id !== null) {
            return $query->where('cooperative_id', (string) $actor->cooperative_id);
        }

        abort(403);
    }
}
