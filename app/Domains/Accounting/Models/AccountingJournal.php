<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AccountingJournal extends BaseModel
{
    protected $table = 'accounting_journals';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function cooperative(): BelongsTo
    {
        return $this->belongsTo(Cooperative::class, 'cooperative_id');
    }
}
