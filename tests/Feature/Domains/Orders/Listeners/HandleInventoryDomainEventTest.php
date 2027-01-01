<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Orders\Listeners;

use App\Domains\Inventory\Events\InventoryDomainEvent;
use App\Domains\Orders\Listeners\HandleInventoryDomainEvent;
use App\Domains\Orders\Services\OrderSafetyHoldService;
use App\Shared\Contracts\OrderSafetyHoldManager;
use Mockery;
use Tests\TestCase;

final class HandleInventoryDomainEventTest extends TestCase
{
    public function test_orders_provider_binds_the_shared_safety_hold_contract(): void
    {
        self::assertInstanceOf(
            OrderSafetyHoldService::class,
            $this->app->make(OrderSafetyHoldManager::class),
        );

        self::assertInstanceOf(
            HandleInventoryDomainEvent::class,
            $this->app->make(HandleInventoryDomainEvent::class),
        );
    }

    public function test_revoked_quarantine_authorization_raises_a_hold_for_each_affected_suborder(): void
    {
        $safetyHolds = Mockery::mock(OrderSafetyHoldManager::class);
        $safetyHolds->shouldReceive('raiseHold')
            ->once()
            ->with(
                'cooperative-order-01',
                'inventory_quarantine_authorization',
                'authorization-01',
                'Autorisation de vente en quarantaine révoquée après confirmation de la sous-commande. Examen de sécurité obligatoire avant expédition.',
            )
            ->andReturn('hold-01');
        $safetyHolds->shouldReceive('raiseHold')
            ->once()
            ->with(
                'cooperative-order-02',
                'inventory_quarantine_authorization',
                'authorization-01',
                'Autorisation de vente en quarantaine révoquée après confirmation de la sous-commande. Examen de sécurité obligatoire avant expédition.',
            )
            ->andReturn('hold-02');

        $listener = new HandleInventoryDomainEvent($safetyHolds);
        $listener->handle(new InventoryDomainEvent(
            'inventory.quarantine.authorization.revoked',
            [
                'authorization_id' => 'authorization-01',
                'affected_cooperative_order_ids' => [
                    'cooperative-order-01',
                    '',
                    null,
                    'cooperative-order-02',
                ],
            ],
        ));
    }
}
