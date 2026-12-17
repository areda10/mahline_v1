<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Delivery\Models\DeliveryCarrier;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class CarrierCodRemittance extends BaseModel
{
    protected $table = 'finance_carrier_cod_remittances';

    protected $fillable = [
        'carrier_id', 'reference', 'period_start', 'period_end',
        'declared_amount', 'received_amount', 'unapplied_amount', 'status', 'declared_at',
        'confirmed_at', 'declared_by_user_id', 'confirmed_by_user_id',
        'transfer_reference', 'payment_method', 'payment_reference', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'declared_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'unapplied_amount' => 'decimal:2',
            'declared_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(DeliveryCarrier::class, 'carrier_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CarrierCodRemittanceAllocation::class, 'remittance_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CarrierCodRemittanceEvent::class, 'remittance_id')
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    protected static function booted(): void
    {
        self::updating(static function (self $remittance): void {
            if ($remittance->getOriginal('status') === 'confirmed') {
                throw new \LogicException('Une remise COD confirmée est immuable.');
            }
        });

        self::deleting(static function (): never {
            throw new \LogicException('Une remise COD ne peut pas être supprimée.');
        });
    }
}
