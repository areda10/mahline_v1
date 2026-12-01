<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Invoice extends BaseModel
{
    protected $table = 'finance_invoices';

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'items_subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'issued_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class, 'invoice_id');
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Une facture émise est immuable.');
        });

        static::deleting(static function (): never {
            throw new \LogicException('Une facture émise ne peut pas être supprimée.');
        });
    }
}