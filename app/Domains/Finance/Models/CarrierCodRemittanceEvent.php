<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CarrierCodRemittanceEvent extends BaseModel
{
    protected $table = 'finance_carrier_cod_remittance_events';

    protected $fillable = [
        'remittance_id', 'actor_user_id', 'event_type', 'occurred_at', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function remittance(): BelongsTo
    {
        return $this->belongsTo(CarrierCodRemittance::class, 'remittance_id');
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new \LogicException('Un événement de remise COD est immuable.');
        });

        self::deleting(static function (): never {
            throw new \LogicException('Un événement de remise COD ne peut pas être supprimé.');
        });
    }
}
