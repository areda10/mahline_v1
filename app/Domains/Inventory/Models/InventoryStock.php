<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Inventory\Services\Alerts\InventoryAlertEvaluator;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

final class InventoryStock extends BaseModel
{
    protected $table = 'inventory_stocks';

    protected $fillable = [
        'cooperative_id',
        'stockable_type',
        'stockable_id',
        'unit_code',
        'quantity_on_hand',
        'quantity_reserved',
        'quantity_reserved_normal',
        'quantity_reserved_quarantine',
        'quantity_quarantined',
        'quantity_quarantine_authorized',
        'active_count_session_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'decimal:3',
            'quantity_reserved' => 'decimal:3',
            'quantity_reserved_normal' => 'decimal:3',
            'quantity_reserved_quarantine' => 'decimal:3',
            'quantity_quarantined' => 'decimal:3',
            'quantity_quarantine_authorized' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        self::saved(static function (InventoryStock $stock): void {
            app(InventoryAlertEvaluator::class)->evaluate($stock);
        });

        self::deleting(static function (): never {
            throw new LogicException('Inventory historical records cannot be deleted.');
        });
    }

    /**
     * Available physical pieces. Inventory quantities are stored as DECIMAL for
     * schema compatibility, but every business quantity must be a whole number.
     */
    public function availablePieces(): int
    {
        if ($this->active_count_session_id !== null) {
            return 0;
        }

        return max(
            0,
            self::wholePieces($this->quantity_on_hand)
            - self::wholePieces($this->quantity_reserved_normal)
            - self::wholePieces($this->quantity_quarantined)
            + self::wholePieces($this->quantity_quarantine_authorized)
            - self::wholePieces($this->quantity_reserved_quarantine),
        );
    }

    private static function wholePieces(mixed $value): int
    {
        $raw = trim((string) $value);

        if (! preg_match('/^[0-9]+(?:\\.0{1,3})?$/', $raw)) {
            throw new LogicException('Inventory quantities must be whole physical piece counts.');
        }

        return (int) $raw;
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'stock_id')
            ->orderBy('occurred_at');
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(InventoryReservationItem::class, 'stock_id');
    }
}
