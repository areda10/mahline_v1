<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Models;

use App\\Core\\Foundation\\Models\\BaseModel;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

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

    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}
