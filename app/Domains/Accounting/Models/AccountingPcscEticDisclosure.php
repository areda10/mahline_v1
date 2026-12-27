<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Accounting\Models\AccountingSupportingDocument;
use App\Domains\Media\Models\Media;
use App\Shared\Contracts\AccountingEvidenceOwner;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use LogicException;
final class AccountingPcscEticDisclosure extends BaseModel implements AccountingEvidenceOwner
{
    protected $table = 'accounting_pcsc_etic_disclosures';

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'payload' => 'array',
            'source_references' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function supportingDocuments(): MorphMany
    {
        return $this->morphMany(AccountingSupportingDocument::class, 'documentable');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function accountingEvidenceCooperativeId(): string
    {
        return (string) $this->cooperative_id;
    }

    public function accountingEvidenceUploadOpen(): bool
    {
        return $this->status === 'draft';
    }

    protected static function booted(): void
    {
        self::updating(static function (self $disclosure): void {
            if ($disclosure->getOriginal('status') === 'approved') {
                throw new LogicException('Une annexe ETIC approuvée est immuable ; une nouvelle révision doit être créée.');
            }
        });

        self::deleting(static function (self $disclosure): void {
            if ($disclosure->status === 'approved') {
                throw new LogicException('Une annexe ETIC approuvée ne peut pas être supprimée.');
            }
        });
    }
}
