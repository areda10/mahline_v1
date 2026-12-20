<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Finance\Models\CarrierCodRemittanceAllocation;
use App\Domains\Orders\Models\CooperativeOrder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class DeliveryMission extends BaseModel
{
    protected $table = 'delivery_missions';

    protected $fillable = [
        'carrier_id', 'cooperative_order_id', 'status',
        'cod_expected_amount', 'cod_collected_amount', 'picked_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'cod_expected_amount' => 'decimal:2',
            'cod_collected_amount' => 'decimal:2',
            'picked_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function cooperativeOrder(): BelongsTo
    {
        return $this->belongsTo(CooperativeOrder::class, 'cooperative_order_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(DeliveryCarrier::class, 'carrier_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryShipmentEvent::class, 'delivery_mission_id')->orderBy('occurred_at');
    }

    protected static function booted(): void
    {
        self::updating(static function (self $mission): void {
            $financialFields = [
                'carrier_id',
                'cooperative_order_id',
                'status',
                'cod_expected_amount',
                'cod_collected_amount',
                'picked_at',
                'delivered_at',
            ];

            $changesFinancialContext = collect($financialFields)
                ->contains(fn (string $field): bool => $mission->isDirty($field));

            if (! $changesFinancialContext) {
                return;
            }

            $hasRemittanceAllocation = CarrierCodRemittanceAllocation::query()
                ->where('delivery_mission_id', $mission->getKey())
                ->exists();

            if ($hasRemittanceAllocation) {
                throw new \LogicException('Une mission ayant une affectation de remise COD ne peut plus modifier ses données financières ou de livraison.');
            }
        });
    }
}
