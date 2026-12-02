<?php

declare(strict_types=1);

namespace App\Domains\Cooperatives\Providers;

use App\Domains\Cooperatives\Contracts\CooperativeIdentityReference;
use App\Domains\Cooperatives\Contracts\CooperativeStatusReader;
use App\Domains\Cooperatives\Contracts\CooperativeNameReader;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Cooperatives\Policies\CooperativePolicy;
use App\Domains\Cooperatives\Services\CooperativeAddressOwnerGatewayService;
use App\Domains\Cooperatives\Services\CooperativeIdentityReferenceService;
use App\Domains\Cooperatives\Services\CooperativeStatusReaderService;
use App\Domains\Cooperatives\Services\CooperativeNameQueryService;
use App\Domains\Localization\Contracts\CooperativeAddressOwnerGateway;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class CooperativesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CooperativeStatusReader::class, CooperativeStatusReaderService::class);
        $this->app->bind(CooperativeNameReader::class, CooperativeNameQueryService::class);
        $this->app->bind(CooperativeIdentityReference::class, CooperativeIdentityReferenceService::class);
        $this->app->bind(CooperativeAddressOwnerGateway::class, CooperativeAddressOwnerGatewayService::class);
    }

    public function boot(): void
    {
        Gate::policy(Cooperative::class, CooperativePolicy::class);
    }
}
