<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class CodReceipt extends BaseModel
{
    protected $table = 'finance_cod_receipts';

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'amount' => 'decimal:2', 'issued_at' => 'datetime'];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CodReceiptAllocation::class, 'receipt_id');
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Un reçu COD émis est immuable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Un reçu COD émis ne peut pas être supprimé.');
        });
    }
}