<?php

declare(strict_types=1);

namespace App\Domains\Membership\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class CooperativeMember extends BaseModel
{
    use SoftDeletes;

    protected $table = 'cooperative_members';

    protected $fillable = [
        'cooperative_id', 'member_number', 'first_name', 'last_name',
        'telephone', 'email', 'address', 'status', 'requested_on',
        'admitted_on', 'ended_on', 'status_reason', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'requested_on' => 'date',
            'admitted_on' => 'date',
            'ended_on' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    public function cooperative(): BelongsTo
    {
        return $this->belongsTo(Cooperative::class, 'cooperative_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(CooperativeMemberStatusHistory::class, 'cooperative_member_id')
            ->orderBy('changed_at')
            ->orderBy('id');
    }
}
