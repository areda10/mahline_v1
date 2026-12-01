<?php

declare(strict_types=1);

namespace App\\Domains\\Delivery\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use App\\Domains\\Identity\\Users\\Models\\User;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;
use Illuminate\\Database\\Eloquent\\SoftDeletes;

final class DeliveryCarrier extends BaseModel
{
    use SoftDeletes;

    protected $table = 'delivery_carriers';

    protected $fillable = ['name', 'user_id', 'is_global', 'is_active'];

    protected function casts(): array
    {
        return ['is_global' => 'boolean', 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function missions(): HasMany
    {
        return $this->hasMany(DeliveryMission::class, 'carrier_id');
    }
}
