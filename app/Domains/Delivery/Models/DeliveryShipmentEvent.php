<?php

declare(strict_types=1);

namespace App\\Domains\\Delivery\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use App\\Domains\\Identity\\Users\\Models\\User;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

final class DeliveryShipmentEvent extends BaseModel
{
    protected $table = 'delivery_shipment_events';

    public $timestamps = false;

    protected $fillable = ['delivery_mission_id', 'event_type', 'actor_user_id', 'metadata', 'occurred_at'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'occurred_at' => 'datetime'];
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(DeliveryMission::class, 'delivery_mission_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
