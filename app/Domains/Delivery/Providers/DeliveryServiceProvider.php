<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Providers;

use App\Domains\Delivery\Console\Commands\PublishDeliveryCodOutbox;
use App\Domains\Delivery\Console\Commands\ReconcileDeliveryMissions;
use App\Domains\Delivery\Contracts\DeliveryQuoteProvider;
use App\Domains\Delivery\Listeners\CancelDeliveryMissionForCooperativeOrder;
use App\Domains\Delivery\Listeners\CreateDeliveryMission;
use App\Domains\Delivery\Services\InitialFlatRateDeliveryQuoteProvider;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Events\CooperativeOrderReadyForShipment;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class DeliveryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DeliveryQuoteProvider::class, InitialFlatRateDeliveryQuoteProvider::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->commands([ReconcileDeliveryMissions::class, PublishDeliveryCodOutbox::class]);
        Event::listen(CooperativeOrderReadyForShipment::class, CreateDeliveryMission::class);
        Event::listen(CooperativeOrderCancelled::class, CancelDeliveryMissionForCooperativeOrder::class);
    }
}
