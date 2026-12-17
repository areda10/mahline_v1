<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

final class JournalEntry extends BaseModel
{
    protected $table = 'accounting_journal_entries';

    protected function casts(): array
    {
        return [
            'accounting_date' => 'date',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class, 'journal_entry_id')->orderBy('line_number');
    }

    public function reversal(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_entry_id');
    }

    public function reversedEntry(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_entry_id');
    }

    protected static function booted(): void
    {
        self::updating(static function (JournalEntry $entry): void {
            if ($entry->getOriginal('status') === 'posted') {
                throw new LogicException('Une écriture comptabilisée est immuable.');
            }
        });

        self::deleting(static function (JournalEntry $entry): void {
            if ($entry->status === 'posted') {
                throw new LogicException('Une écriture comptabilisée ne peut pas être supprimée.');
            }
        });
    }
}
