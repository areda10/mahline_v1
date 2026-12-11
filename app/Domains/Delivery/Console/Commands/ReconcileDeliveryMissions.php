<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Console\Commands;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Services\DeliveryMissionReconciliationService;
use Illuminate\Console\Command;

final class ReconcileDeliveryMissions extends Command
{
    protected $signature = 'delivery:reconcile-missions';

    protected $description = 'Assign ready-for-shipment cooperative orders to the global delivery carrier.';

    public function handle(DeliveryMissionReconciliationService $reconciliation): int
    {
        $carrier = DeliveryCarrier::query()
            ->where('is_global', true)
            ->where('is_active', true)
            ->first();

        if ($carrier === null) {
            $this->warn('No active global delivery carrier is configured.');

            return self::SUCCESS;
        }

        $count = $reconciliation->synchronize($carrier);

        $this->info("Delivery missions created or assigned: {$count}");

        return self::SUCCESS;
    }
}
