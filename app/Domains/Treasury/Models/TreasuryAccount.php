<?php

declare(strict_types=1);

namespace App\\Domains\\Treasury\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

final class TreasuryAccount extends BaseModel
{
    protected $table = 'treasury_accounts';

    protected $fillable = [
        'cooperative_id', 'name', 'account_type', 'currency', 'opening_balance',
        'current_balance', 'institution_name', 'account_reference', 'is_active',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TreasuryTransaction::class, 'account_id');
    }
}
