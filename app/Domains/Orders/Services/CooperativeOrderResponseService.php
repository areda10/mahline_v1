<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryReservationManager;
use App\Domains\Inventory\DTOs\InventoryReservationLineData;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Exceptions\InsufficientInventoryStock;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Orders\Enums\CooperativeOrderStatus;
use App\Domains\Orders\Events\CooperativeOrderConfirmedForInvoicing;
use App\Domains\Orders\Events\CooperativeOrderDecisionRecorded;
use App\Domains\Orders\Models\CooperativeOrder;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Orders\Notifications\CooperativeOrderWorkflowNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

final class CooperativeOrderResponseService
{
    public function __construct(
        private readonly InventoryReservationManager $inventoryReservations,
        private readonly OrderStatusAggregationService $statusAggregation,
    ) {}

    public function confirmByCooperative(CooperativeOrder $cooperativeOrder, User $actor): CooperativeOrder
    {
        return $this->respond($cooperativeOrder, $actor, true, null, false);
    }

    public function refuseByCooperative(
        CooperativeOrder $cooperativeOrder,
        User $actor,
        string $reason,
    ): CooperativeOrder {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['Le motif du refus est obligatoire.'],
            ]);
        }

        return $this->respond($cooperativeOrder, $actor, false, $reason, false);
    }

    /**
     * The assigned super-admin may substitute the cooperative after its response
     * deadline. Root may intervene once the 24-hour escalation point is reached.
     */
    public function decideOnBehalf(
        CooperativeOrder $cooperativeOrder,
        User $actor,
        bool $accept,
        string $reason,
    ): CooperativeOrder {
        if (! $actor->hasRole('super_admin_root') && ! $this->isAssignedSuperAdmin($actor, $cooperativeOrder)) {
            abort(403);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['Le motif de l’intervention administrative est obligatoire.'],
            ]);
        }

        return $this->respond($cooperativeOrder, $actor, $accept, $reason, true);
    }

    public function extendResponseDeadline(
        CooperativeOrder $cooperativeOrder,
        User $actor,
        \DateTimeInterface $newDeadline,
        string $reason,
    ): CooperativeOrder {
        if (! $actor->hasRole('super_admin_root') && ! $this->isAssignedSuperAdmin($actor, $cooperativeOrder)) {
            abort(403);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['Le motif de la prolongation est obligatoire.'],
            ]);
        }

        $deadline = Carbon::instance($newDeadline);
        $fixedReservationDeadline = $cooperativeOrder->created_at?->copy()->addHours(24);
        if ($deadline->lessThanOrEqualTo(now())
            || $fixedReservationDeadline === null
            || $deadline->greaterThan($fixedReservationDeadline)) {
            throw ValidationException::withMessages([
                'response_deadline_at' => ['La nouvelle échéance doit rester dans la fenêtre fixe de réservation de 24 heures.'],
            ]);
        }

        return DB::transaction(function () use ($cooperativeOrder, $actor, $deadline, $reason): CooperativeOrder {
            $locked = CooperativeOrder::query()
                ->whereKey($cooperativeOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CooperativeOrderStatus::AWAITING_COOPERATIVE) {
                throw ValidationException::withMessages([
                    'cooperative_order' => ['Seule une sous-commande en attente peut être prolongée.'],
                ]);
            }

            if ($locked->response_deadline_at !== null && $deadline->lessThanOrEqualTo($locked->response_deadline_at)) {
                throw ValidationException::withMessages([
                    'response_deadline_at' => ['La nouvelle échéance doit être postérieure à l’échéance actuelle.'],
                ]);
            }

            $locked->response_deadline_at = $deadline;
            $locked->response_overdue_at = null;
            $locked->forceFill(['updated_by' => (string) $actor->getKey()])->save();

            OrderStatusHistory::query()->create([
                'subject_type' => 'cooperative_order',
                'subject_id' => (string) $locked->getKey(),
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'actor_id' => (string) $actor->getKey(),
                'actor_role' => $actor->hasRole('super_admin_root') ? 'super_admin_root' : 'super_admin',
                'reason' => trim($reason),
                'metadata' => [
                    'action' => 'response_deadline_extended',
                    'new_deadline' => $deadline->toIso8601String(),
                ],
                'occurred_at' => now(),
            ]);

            return $locked->refresh();
        }, 3);
    }

    private function respond(
        CooperativeOrder $cooperativeOrder,
        User $actor,
        bool $accept,
        ?string $reason,
        bool $administrative,
    ): CooperativeOrder {
        return DB::transaction(function () use (
            $cooperativeOrder,
            $actor,
            $accept,
            $reason,
            $administrative,
        ): CooperativeOrder {
            $locked = CooperativeOrder::query()
                ->whereKey($cooperativeOrder->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CooperativeOrderStatus::AWAITING_COOPERATIVE) {
                throw ValidationException::withMessages([
                    'cooperative_order' => ['Cette sous-commande a déjà reçu une décision.'],
                ]);
            }

            if ($administrative && $actor->hasRole('super_admin') && ! $this->isAssignedSuperAdmin($actor, $locked)) {
                abort(403);
            }

            if ($administrative) {
                $deadline = $locked->response_deadline_at;
                $rootEscalationAt = $locked->created_at?->copy()->addHours(24);

                if ($actor->hasRole('super_admin')) {
                    if ($deadline === null || $deadline->isFuture()) {
                        throw ValidationException::withMessages([
                            'cooperative_order' => ['Le super_admin affecté peut intervenir uniquement après l’échéance de réponse de la coopérative (H+12).'],
                        ]);
                    }
                } elseif ($actor->hasRole('super_admin_root')) {
                    if ($rootEscalationAt === null || $rootEscalationAt->isFuture()) {
                        throw ValidationException::withMessages([
                            'cooperative_order' => ['Le super_admin_root peut intervenir à partir de H+24, après l’escalade.'],
                        ]);
                    }
                } else {
                    throw new AuthorizationException('Seul le super_admin affecté ou le super_admin_root peut prendre une décision de substitution.');
                }
            } else {
                if (! $this->canRespondForCooperative($actor, $locked)) {
                    throw new AuthorizationException('Seul un administrateur autorisé de la coopérative peut confirmer ou refuser cette sous-commande.');
                }

                if ($locked->response_deadline_at !== null && $locked->response_deadline_at->lessThanOrEqualTo(now())) {
                    throw ValidationException::withMessages([
                        'cooperative_order' => ['Le délai de réponse de la coopérative est dépassé. Le super_admin affecté peut intervenir avec un motif ; le super_admin_root peut également intervenir à partir de H+24.'],
                    ]);
                }
            }

            if ($accept) {
                $reservationLines = $locked->items()
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->get()
                    ->map(static fn ($item): InventoryReservationLineData => new InventoryReservationLineData(
                        orderItemId: (string) $item->getKey(),
                        stockableType: $item->product_variant_id === null
                            ? InventoryStockableType::PRODUCT
                            : InventoryStockableType::VARIANT,
                        stockableId: (string) ($item->product_variant_id ?? $item->product_id),
                        quantity: (string) $item->quantity,
                        unitCode: (string) $item->unit,
                    ))
                    ->all();

                try {
                    $this->inventoryReservations->reserveForSuborder(
                        (string) $locked->getKey(),
                        (string) $locked->cooperative_id,
                        $reservationLines,
                        hash('sha256', (string) $locked->getKey().'|confirm-reservation|v1'),
                        (string) $actor->getKey(),
                        retainUntilFulfillment: true,
                    );
                } catch (InsufficientInventoryStock|InventoryReservationConflict) {
                    throw ValidationException::withMessages([
                        'inventory' => ['Stock insuffisant ou indisponible. La sous-commande reste en attente et aucune réservation partielle n’est conservée.'],
                    ]);
                }
            }

            $fromStatus = $locked->status->value;
            $newStatus = $accept
                ? CooperativeOrderStatus::CONFIRMED
                : CooperativeOrderStatus::REFUSED;

            $locked->status = $newStatus;
            $locked->responded_at = now();

            if ($accept) {
                $locked->confirmed_at = now();
            } else {
                $locked->refused_at = now();
                $locked->refusal_reason = trim((string) $reason);
            }

            if ($administrative) {
                $locked->substituted_by_admin_id = (string) $actor->getKey();
                $locked->substitution_reason = trim((string) $reason);
            }

            $locked->forceFill(['updated_by' => (string) $actor->getKey()])->save();

            OrderStatusHistory::query()->create([
                'subject_type' => 'cooperative_order',
                'subject_id' => (string) $locked->getKey(),
                'from_status' => $fromStatus,
                'to_status' => $newStatus->value,
                'actor_id' => (string) $actor->getKey(),
                'actor_role' => $actor->hasRole('super_admin_root')
                    ? 'super_admin_root'
                    : ($actor->hasRole('super_admin') ? 'super_admin' : 'cooperative_admin'),
                'reason' => $reason,
                'metadata' => $administrative ? ['administrative_substitution' => true] : null,
                'occurred_at' => now(),
            ]);

            $this->refreshGlobalOrderStatus($locked->order_id, $actor);

            $parentOrder = Order::query()->whereKey($locked->order_id)->firstOrFail();
            $expectedSuborderCount = CooperativeOrder::query()
                ->where('order_id', $locked->order_id)
                ->whereNotIn('status', [
                    CooperativeOrderStatus::REFUSED->value,
                    CooperativeOrderStatus::EXPIRED->value,
                    CooperativeOrderStatus::CANCELLED->value,
                ])
                ->count();

            Event::dispatch(new CooperativeOrderDecisionRecorded([
                'order_id' => (string) $parentOrder->getKey(),
                'customer_id' => (string) $parentOrder->customer_id,
                'order_reference' => (string) $parentOrder->reference,
                'expected_suborder_count' => $expectedSuborderCount,
            ]));

            if ($accept) {
                User::query()
                    ->where('cooperative_id', (string) $locked->cooperative_id)
                    ->whereHas('roles', static fn ($query) => $query->where('slug', 'user'))
                    ->get()
                    ->each(fn (User $recipient) => $recipient->notify(new CooperativeOrderWorkflowNotification(
                        $locked,
                        'order.confirmed_for_preparation',
                        'Commande à préparer',
                        'Une commande a été confirmée et attend sa préparation.',
                    )));

                $locked->loadMissing(['order.customer', 'cooperative', 'items']);
                $order = $locked->order;

                Event::dispatch(new CooperativeOrderConfirmedForInvoicing([
                    'order_id' => (string) $locked->order_id,
                    'cooperative_order_id' => (string) $locked->getKey(),
                    'cooperative_id' => (string) $locked->cooperative_id,
                    'customer_id' => (string) $order->customer_id,
                    'order_reference' => (string) $order->reference,
                    'cooperative_order_reference' => (string) $locked->reference,
                    'cooperative_name' => (string) ($locked->cooperative?->name ?? 'Coopérative'),
                    'customer_name' => (string) ($order->customer?->display_name ?? 'Client'),
                    'customer_email' => (string) ($order->customer?->email ?? ''),
                    'customer_telephone' => $order->customer?->telephone === null ? null : (string) $order->customer->telephone,
                    'delivery_address' => is_array($order->delivery_address_snapshot) ? $order->delivery_address_snapshot : [],
                    'currency' => (string) $order->currency,
                    'items_subtotal' => (string) $locked->items_subtotal,
                    'delivery_fee' => (string) $locked->delivery_fee,
                    'grand_total' => (string) $locked->grand_total,
                    'items' => $locked->items->filter(static fn ($item): bool => $item->status->value === 'active')->map(static function ($item): array {
                        return [
                            'product' => $item->product_snapshot,
                            'quantity' => (string) $item->quantity,
                            'unit' => (string) $item->unit,
                            'unit_price' => (string) $item->unit_price,
                            'tax_rate' => (string) $item->tax_rate,
                            'tax_amount' => (string) $item->tax_amount,
                            'line_total' => (string) $item->line_total,
                        ];
                    })->values()->all(),
                ]));
            }

            return $locked->refresh();
        }, 3);
    }

    private function refreshGlobalOrderStatus(string $orderId, User $actor): void
    {
        $order = Order::query()->whereKey($orderId)->firstOrFail();

        $this->statusAggregation->refresh(
            $order,
            $actor,
            'Agrégation des décisions des sous-commandes coopératives.',
        );
    }

    private function canRespondForCooperative(User $actor, CooperativeOrder $cooperativeOrder): bool
    {
        return $actor->hasRole('cooperative_admin')
            && (string) $actor->cooperative_id === (string) $cooperativeOrder->cooperative_id;
    }

    private function isAssignedSuperAdmin(User $actor, CooperativeOrder $cooperativeOrder): bool
    {
        return $actor->hasRole('super_admin')
            && $actor->cooperatives()
                ->whereKey($cooperativeOrder->cooperative_id)
                ->exists();
    }
}
