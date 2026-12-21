<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Media\Models\Media;
use App\Shared\Contracts\AccountingEvidenceOwner;
use App\Shared\Contracts\PrivateMediaAttachmentOwner;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

final class AccountingSupportingDocument extends BaseModel implements PrivateMediaAttachmentOwner, AccountingEvidenceOwner
{
    protected $table = 'accounting_supporting_documents';

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (self $document): void {
            throw new LogicException('Une pièce justificative comptable enregistrée est immuable.');
        });

        self::deleting(static function (self $document): void {
            throw new LogicException('Une pièce justificative comptable ne peut pas être supprimée.');
        });
    }

    public function cooperative(): BelongsTo
    {
        return $this->belongsTo(Cooperative::class, 'cooperative_id');
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function privateMediaCooperativeId(): string
    {
        return (string) $this->cooperative_id;
    }

    public function privateMediaReporterId(): string
    {
        return (string) $this->uploaded_by;
    }

    public function privateMediaUploadOpen(): bool
    {
        return $this->status === 'active' && ! $this->media()->exists();
    }

    public function accountingEvidenceCooperativeId(): string
    {
        return (string) $this->cooperative_id;
    }

    public function accountingEvidenceUploadOpen(): bool
    {
        return $this->privateMediaUploadOpen();
    }
}
