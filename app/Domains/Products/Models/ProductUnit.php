<?php

declare(strict_types=1);

namespace App\Domains\Products\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ProductUnit extends BaseModel
{
    public const V1_CODES = ['kg', 'g', 'l', 'ml', 'u'];

    protected $table = 'product_units';

    protected $fillable = ['code', 'label', 'dimension', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function getLocalizedLabelAttribute(): string
    {
        $key = match ($this->code) {
            'kg' => 'catalogue.unit_kg',
            'g' => 'catalogue.unit_g',
            'l' => 'catalogue.unit_l',
            'ml' => 'catalogue.unit_ml',
            'u' => 'catalogue.unit_u',
            default => null,
        };

        return $key !== null ? __($key) : $this->label;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'unit_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'unit_id');
    }
}
