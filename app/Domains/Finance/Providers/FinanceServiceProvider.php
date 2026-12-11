<?php

declare(strict_types=1);

namespace App\Domains\Finance\Providers;

use App\Domains\Delivery\Events\DeliveryCodCollected;
use App\Domains\Finance\Console\Commands\RetryInvoiceEmailDispatches;
use App\Domains\Finance\Listeners\EmailIssuedInvoiceToCustomer;
use App\Domains\Finance\Listeners\FinalizeCodReceiptAfterCooperativeOrderCancellation;
use App\Domains\Finance\Listeners\FinalizeCodReceiptAfterOrderDecision;
use App\Domains\Finance\Listeners\IssueCodReceiptsForDelivery;
use App\Domains\Orders\Events\CooperativeOrderCancelled;
use App\Domains\Orders\Events\CooperativeOrderConfirmedForInvoicing;
use App\Domains\Orders\Events\CooperativeOrderDecisionRecorded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->commands([RetryInvoiceEmailDispatches::class]);
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        Event::listen(CooperativeOrderConfirmedForInvoicing::class, EmailIssuedInvoiceToCustomer::class);
        Event::listen(DeliveryCodCollected::class, IssueCodReceiptsForDelivery::class);
        Event::listen(CooperativeOrderDecisionRecorded::class, FinalizeCodReceiptAfterOrderDecision::class);
        Event::listen(CooperativeOrderCancelled::class, FinalizeCodReceiptAfterCooperativeOrderCancellation::class);
    }
}
