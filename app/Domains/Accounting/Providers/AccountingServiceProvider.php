<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Providers;

use Illuminate\\Support\\ServiceProvider;

final class AccountingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
