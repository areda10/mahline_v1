<?php

declare(strict_types=1);

namespace App\\Domains\\Treasury\\Providers;

use Illuminate\\Support\\ServiceProvider;

final class TreasuryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
