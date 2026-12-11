<?php

declare(strict_types=1);

namespace App\\Domains\\Treasury\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

final class TreasuryTransfer extends BaseModel
{
    protected $table = 'treasury_transfers';

    protected $fillable = [
        'cooperative_id', 'source_account_id', 'destination_account_id', 'amount',
        'currency', 'status', 'description', 'occurred_on', 'debit_transaction_id',
        'credit_transaction_id', 'created_by', 'posted_by', 'posted_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'occurred_on' => 'date', 'posted_at' => 'datetime'];
    }

    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(TreasuryAccount::class, 'source_account_id');
    }

    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(TreasuryAccount::class, 'destination_account_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TreasuryTransaction::class, 'transfer_id');
    }
}
