<?php

declare(strict_types=1);

namespace App\Domains\Media\Models;

use App\Core\Foundation\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

final class Media extends BaseModel
{
    use SoftDeletes;

    protected $table = 'media';

    protected static function booted(): void
    {
        self::updating(static function (self $media): void {
            if ($media->category === 'accounting_evidence') {
                throw new LogicException('Le fichier justificatif comptable enregistré est immuable.');
            }
        });

        self::deleting(static function (self $media): void {
            if ($media->category === 'accounting_evidence') {
                throw new LogicException('Un fichier justificatif comptable ne peut pas être supprimé.');
            }
        });

        self::restoring(static function (self $media): void {
            if ($media->category === 'accounting_evidence') {
                throw new LogicException('Un fichier justificatif comptable supprimé ne peut pas être restauré.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
            'metadata' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    public function mediable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }
}
