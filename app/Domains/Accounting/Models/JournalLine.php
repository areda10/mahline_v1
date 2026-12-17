<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class JournalLine extends BaseModel
{
    protected $table = 'accounting_journal_lines';

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (JournalLine $line): void {
            if ($line->entry()->where('status', 'posted')->exists()) {
                throw new LogicException('Une ligne d\'écriture comptabilisée est immuable.');
            }
        });

        self::deleting(static function (JournalLine $line): void {
            if ($line->entry()->where('status', 'posted')->exists()) {
                throw new LogicException('Une ligne d\'écriture comptabilisée ne peut pas être supprimée.');
            }
        });
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}
