<?php

declare(strict_types=1);

namespace App\Domains\Finance\Providers;

use App\Domains\Finance\Events\CooperativeOrderConfirmedForInvoicing;
use App\Domains\Finance\Events\DeliveryCodCollected;
use App\Domains\Finance\Listeners\IssueInvoiceForConfirmedSuborder;
use App\Domains\Finance\Listeners\IssueCodReceiptsForDelivery;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        Event::listen(CooperativeOrderConfirmedForInvoicing::class, IssueInvoiceForConfirmedSuborder::class);
        Event::listen(DeliveryCodCollected::class, IssueCodReceiptsForDelivery::class);
    }
}