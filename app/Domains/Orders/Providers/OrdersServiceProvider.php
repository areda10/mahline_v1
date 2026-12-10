<?php

declare(strict_types=1);

namespace App\Domains\Orders\Providers;

use App\Domains\Inventory\Events\InventoryDomainEvent;
use App\Domains\Orders\Console\Commands\PublishCustomerOrderNotificationOutbox;
use App\Domains\Orders\Contracts\ConfirmedCooperativeOrderInvoiceSnapshotReader;
use App\Domains\Orders\Contracts\OrderCheckoutCreator;
use App\Domains\Orders\Contracts\OrderDeliveryDetailsReader;
use App\Domains\Orders\Contracts\OrderDeliveryStatusUpdater;
use App\Domains\Orders\Contracts\ReadyForShipmentSuborderReader;
use App\Domains\Orders\Listeners\HandleInventoryDomainEvent;
use App\Domains\Orders\Services\ConfirmedCooperativeOrderInvoiceSnapshotQueryService;
use App\Domains\Orders\Services\OrderCheckoutService;
use App\Domains\Orders\Services\OrderDeliveryDetailsQueryService;
use App\Domains\Orders\Services\OrderDeliveryStatusUpdateService;
use App\Domains\Orders\Services\OrderSafetyHoldService;
use App\Domains\Orders\Services\ReadyForShipmentSuborderQueryService;
use App\Shared\Contracts\OrderSafetyHoldManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class OrdersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderSafetyHoldManager::class, OrderSafetyHoldService::class);
        $this->app->bind(OrderCheckoutCreator::class, OrderCheckoutService::class);
        $this->app->bind(ConfirmedCooperativeOrderInvoiceSnapshotReader::class, ConfirmedCooperativeOrderInvoiceSnapshotQueryService::class);
        $this->app->bind(OrderDeliveryStatusUpdater::class, OrderDeliveryStatusUpdateService::class);
        $this->app->bind(ReadyForShipmentSuborderReader::class, ReadyForShipmentSuborderQueryService::class);
        $this->app->bind(OrderDeliveryDetailsReader::class, OrderDeliveryDetailsQueryService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->commands([PublishCustomerOrderNotificationOutbox::class]);
        Event::listen(InventoryDomainEvent::class, HandleInventoryDomainEvent::class);
    }
}
