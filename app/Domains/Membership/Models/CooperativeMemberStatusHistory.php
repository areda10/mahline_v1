<?php

declare(strict_types=1);

namespace App\Domains\Membership\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class CooperativeMemberStatusHistory extends BaseModel
{
    protected $table = 'cooperative_member_status_histories';

    protected $fillable = [
        'cooperative_member_id', 'from_status', 'to_status', 'reason',
        'changed_by', 'changed_at',
    ];

    public function getDateFormat(): string
    {
        return 'Y-m-d H:i:s.u';
    }

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new LogicException('L’historique des adhésions est immuable.');
        });

        self::deleting(static function (): never {
            throw new LogicException('L’historique des adhésions ne peut pas être supprimé.');
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(CooperativeMember::class, 'cooperative_member_id');
    }
}
