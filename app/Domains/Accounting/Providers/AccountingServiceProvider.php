<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Providers;

use App\Domains\Accounting\Services\AccountingReportService;
use App\Domains\Accounting\Services\AccountingTrialBalanceProvider;
use Illuminate\Support\ServiceProvider;

final class AccountingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AccountingTrialBalanceProvider::class, AccountingReportService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
