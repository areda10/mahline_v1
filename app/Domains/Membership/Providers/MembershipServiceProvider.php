<?php

declare(strict_types=1);

namespace App\Domains\Membership\Providers;

use Illuminate\Support\ServiceProvider;

final class MembershipServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
