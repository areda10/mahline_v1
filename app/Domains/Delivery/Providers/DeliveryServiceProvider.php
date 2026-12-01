<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Providers;

use App\Domains\Delivery\Contracts\DeliveryQuoteProvider;
use App\Domains\Delivery\Listeners\CreateDeliveryMission;
use App\Domains\Orders\Contracts\OrderDeliveryStatusUpdater;
use App\Domains\Orders\Events\CooperativeOrderReadyForShipment;
use App\Domains\Orders\Services\OrderDeliveryStatusUpdateService;
use Illuminate\Support\Facades\Event;
use App\Domains\Delivery\Services\InitialFlatRateDeliveryQuoteProvider;
use Illuminate\Support\ServiceProvider;

final class DeliveryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DeliveryQuoteProvider::class, InitialFlatRateDeliveryQuoteProvider::class);
        $this->app->bind(OrderDeliveryStatusUpdater::class, OrderDeliveryStatusUpdateService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        Event::listen(CooperativeOrderReadyForShipment::class, CreateDeliveryMission::class);
    }
}
