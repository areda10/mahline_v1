<?php

declare(strict_types=1);

namespace App\\Domains\\Treasury\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

final class TreasuryCategory extends BaseModel
{
    protected $table = 'treasury_categories';

    protected $fillable = [
        'cooperative_id', 'name', 'slug', 'category_type', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TreasuryTransaction::class, 'category_id');
    }
}
