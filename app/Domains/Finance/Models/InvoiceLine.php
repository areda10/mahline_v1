<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Core\Foundation\Models\BaseModel;

final class InvoiceLine extends BaseModel
{
    protected $table = 'finance_invoice_lines';

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Une ligne de facture émise est immuable.');
        });

        static::deleting(static function (): never {
            throw new \LogicException('Une ligne de facture émise ne peut pas être supprimée.');
        });
    }
}