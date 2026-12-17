<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Delivery\Models\DeliveryMission;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CarrierCodRemittanceAllocation extends BaseModel
{
    protected $table = 'finance_carrier_cod_remittance_allocations';

    protected $fillable = ['remittance_id', 'delivery_mission_id', 'amount', 'snapshot'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'snapshot' => 'array'];
    }

    public function remittance(): BelongsTo
    {
        return $this->belongsTo(CarrierCodRemittance::class, 'remittance_id');
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(DeliveryMission::class, 'delivery_mission_id');
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new \\LogicException('Une affectation FIFO de remise COD est immuable.');
        });
        self::deleting(static function (): never {
            throw new \\LogicException('Une affectation FIFO de remise COD ne peut pas être supprimée.');
        });
    }
}
