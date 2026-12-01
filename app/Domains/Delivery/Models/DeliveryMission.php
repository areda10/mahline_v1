<?php

declare(strict_types=1);

namespace App\\Domains\\Delivery\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use App\\Domains\\Orders\\Models\\CooperativeOrder;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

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

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(DeliveryCarrier::class, 'carrier_id');
    }

    public function cooperativeOrder(): BelongsTo
    {
        return $this->belongsTo(CooperativeOrder::class, 'cooperative_order_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryShipmentEvent::class, 'delivery_mission_id')->orderBy('occurred_at');
    }
}
