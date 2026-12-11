<?php

declare(strict_types=1);

namespace App\\Domains\\Treasury\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use LogicException;

final class TreasuryTransaction extends BaseModel
{
    protected $table = 'treasury_transactions';

    protected $fillable = [
        'cooperative_id', 'account_id', 'category_id', 'transfer_id', 'transaction_type',
        'status', 'amount', 'currency', 'occurred_on', 'description', 'source_type',
        'source_id', 'idempotency_key', 'reversal_of_id', 'reversal_reason',
        'balance_before', 'balance_after', 'created_by', 'posted_by', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_on' => 'date',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (TreasuryTransaction $transaction): void {
            if ($transaction->getOriginal('status') === 'posted') {
                throw new LogicException('Une opération de trésorerie comptabilisée est immuable.');
            }
        });

        self::deleting(static function (TreasuryTransaction $transaction): void {
            if ($transaction->status === 'posted') {
                throw new LogicException('Une opération de trésorerie comptabilisée ne peut pas être supprimée.');
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TreasuryAccount::class, 'account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TreasuryCategory::class, 'category_id');
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(TreasuryTransfer::class, 'transfer_id');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }
}
