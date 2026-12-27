<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingFixedAssetAcquisition;
use App\Domains\Accounting\Models\AccountingFixedAssetDepreciationEvent;
use App\Domains\Accounting\Models\AccountingFixedAssetDisposal;
use App\Domains\Accounting\Models\AccountingFixedAssetImpairmentEvent;
use App\Domains\Accounting\Models\AccountingPcscEticDisclosure;
use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Accounting\Models\AccountingSupportingDocument;
use App\Domains\Accounting\Models\JournalEntry;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Media\Enums\MediaCategory;
use App\Domains\Media\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AccountingSupportingDocumentService
{
    private const DOCUMENT_TYPES = [
        'invoice',
        'receipt',
        'bank_statement',
        'contract',
        'tax_document',
        'purchase_order',
        'delivery_note',
        'other',
    ];

    private const DOCUMENTABLE_TYPES = [
        JournalEntry::class,
        AccountingPeriod::class,
        AccountingFixedAssetAcquisition::class,
        AccountingFixedAssetDepreciationEvent::class,
        AccountingFixedAssetImpairmentEvent::class,
        AccountingFixedAssetDisposal::class,
        AccountingPcscEticDisclosure::class,
    ];

    public function __construct(private readonly MediaService $media) {}

    public function register(
        User $actor,
        string $cooperativeId,
        Model $documentable,
        array $attributes,
        UploadedFile $file,
    ): AccountingSupportingDocument {
        if (! $actor->hasPermission('accounting.documents.manage')) {
            abort(403);
        }

        if (
            ! in_array($documentable::class, self::DOCUMENTABLE_TYPES, true)
            || (string) $documentable->getAttribute('cooperative_id') !== $cooperativeId
        ) {
            throw ValidationException::withMessages([
                'documentable_id' => ['La pièce justificative doit être rattachée à un objet comptable de cette coopérative.'],
            ]);
        }

        if (! in_array($attributes['document_type'] ?? null, self::DOCUMENT_TYPES, true)) {
            throw ValidationException::withMessages([
                'document_type' => ['Le type de pièce justificative est invalide.'],
            ]);
        }

        $description = trim((string) ($attributes['description'] ?? ''));
        if (mb_strlen($description) < 5 || mb_strlen($description) > 2000) {
            throw ValidationException::withMessages([
                'description' => ['La description doit contenir entre 5 et 2 000 caractères utiles.'],
            ]);
        }

        $documentDate = $attributes['document_date'] ?? null;
        if ($documentDate !== null) {
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $documentDate);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $documentDate) {
                throw ValidationException::withMessages([
                    'document_date' => ['La date du document doit respecter le format AAAA-MM-JJ.'],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $cooperativeId, $documentable, $attributes, $file, $description): AccountingSupportingDocument {
            $lockedOwner = $documentable->newQuery()
                ->lockForUpdate()
                ->findOrFail($documentable->getKey());

            if ((string) $lockedOwner->getAttribute('cooperative_id') !== $cooperativeId) {
                throw ValidationException::withMessages([
                    'documentable_id' => ['La pièce justificative doit rester rattachée à un objet comptable de cette coopérative.'],
                ]);
            }

            if ($lockedOwner instanceof AccountingPcscEticDisclosure && $lockedOwner->status !== 'draft') {
                throw ValidationException::withMessages([
                    'documentable_id' => ['Une pièce ne peut être ajoutée qu’à une annexe ETIC en brouillon.'],
                ]);
            }

            $document = AccountingSupportingDocument::query()->create([
                'cooperative_id' => $cooperativeId,
                'documentable_type' => $documentable->getMorphClass(),
                'documentable_id' => (string) $documentable->getKey(),
                'document_type' => $attributes['document_type'],
                'reference' => filled($attributes['reference'] ?? null) ? trim($attributes['reference']) : null,
                'description' => $description,
                'document_date' => $attributes['document_date'] ?? null,
                'uploaded_by' => (string) $actor->getKey(),
                'status' => 'active',
            ]);

            $this->media->upload(
                $actor,
                $document,
                $file,
                MediaCategory::ACCOUNTING_EVIDENCE->value,
            );

            return $document->load(['media', 'documentable']);
        });
    }

    /** @return list<string> */
    public function documentableTypes(): array
    {
        return self::DOCUMENTABLE_TYPES;
    }
}
