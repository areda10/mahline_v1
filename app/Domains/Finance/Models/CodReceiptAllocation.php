<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Core\Foundation\Models\BaseModel;

final class CodReceiptAllocation extends BaseModel
{
    protected $table = 'finance_cod_receipt_allocations';

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Une ventilation de reçu émise est immuable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Une ventilation de reçu émise ne peut pas être supprimée.');
        });
    }
}