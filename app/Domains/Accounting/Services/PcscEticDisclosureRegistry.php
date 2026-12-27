<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingPcscEticDisclosure;
use App\Domains\Accounting\Models\AccountingSupportingDocument;
use App\Domains\Media\Enums\MediaCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use JsonException;

final class PcscEticDisclosureRegistry
{
    public function __construct(private readonly PcscEticTemplateRegistry $templates) {}

    /** @param array<string,mixed> $input */
    public function createDraft(array $input): AccountingPcscEticDisclosure
    {
        $cooperativeId = $this->requiredString($input['cooperative_id'] ?? null, 'cooperative');
        $model = $input['accounting_model'] ?? null;
        if (! is_string($model)) {
            throw new InvalidArgumentException('A valid ETIC accounting model is required.');
        }
        $forms = $this->templates->forModel($model);
        $formCode = $input['form_code'] ?? null;
        $template = collect($forms)->firstWhere('code', $formCode);
        if ($template === null) {
            throw new InvalidArgumentException('The ETIC form does not belong to the selected accounting model.');
        }
        if (in_array($formCode, ['B2', 'B2.Bis', 'B3', 'S1', 'S1.Bis', 'S2'], true)) {
            throw new InvalidArgumentException('Fixed-asset ETIC forms are generated from approved sub-ledgers and cannot be manually overwritten.');
        }

        $start = $this->date($input['period_start'] ?? null);
        $end = $this->date($input['period_end'] ?? null);
        if ($start > $end) {
            throw new InvalidArgumentException('The ETIC disclosure period start must not be after its end.');
        }
        $payload = $this->payload($input['payload'] ?? null);
        $references = $this->references($input['source_references'] ?? null);
        $evidenceReference = $this->requiredString($input['evidence_reference'] ?? null, 'evidence reference');
        $hash = $input['evidence_sha256'] ?? null;
        if (! is_string($hash) || preg_match('/\A[a-f0-9]{64}\z/i', $hash) !== 1) {
            throw new InvalidArgumentException('A valid SHA-256 hash for ETIC source evidence is required.');
        }
        $creator = $this->ulid($input['created_by'] ?? null, 'creator');

        return DB::transaction(function () use ($cooperativeId, $model, $formCode, $start, $end, $payload, $references, $evidenceReference, $hash, $creator): AccountingPcscEticDisclosure {
            $revision = ((int) AccountingPcscEticDisclosure::query()
                ->where('cooperative_id', $cooperativeId)->where('accounting_model', $model)
                ->where('form_code', $formCode)->whereDate('period_start', $start)
                ->whereDate('period_end', $end)->lockForUpdate()->max('revision')) + 1;

            return AccountingPcscEticDisclosure::query()->create([
                'cooperative_id' => $cooperativeId,
                'accounting_model' => $model,
                'form_code' => $formCode,
                'period_start' => $start,
                'period_end' => $end,
                'revision' => $revision,
                'payload' => $payload,
                'source_references' => $references,
                'evidence_reference' => $evidenceReference,
                'evidence_sha256' => strtolower($hash),
                'status' => 'draft',
                'created_by' => $creator,
            ]);
        }, 3);
    }

    public function approve(string $disclosureId, string $approverId, string $approvalEvidence): AccountingPcscEticDisclosure
    {
        $approver = $this->ulid($approverId, 'approver');
        if (trim($approvalEvidence) === '' || mb_strlen(trim($approvalEvidence)) > 5000) {
            throw new InvalidArgumentException('A bounded approval evidence description is required.');
        }

        return DB::transaction(function () use ($disclosureId, $approver, $approvalEvidence): AccountingPcscEticDisclosure {
            $disclosure = AccountingPcscEticDisclosure::query()->whereKey($disclosureId)->lockForUpdate()->firstOrFail();
            if ($disclosure->status !== 'draft') {
                throw new InvalidArgumentException('Only a draft ETIC disclosure can be approved.');
            }
            if (strtoupper((string) $disclosure->created_by) === strtoupper($approver)) {
                throw new InvalidArgumentException('The ETIC disclosure creator cannot approve their own disclosure.');
            }
            $this->payload($disclosure->payload);
            $this->references($disclosure->source_references);
            $this->assertPrivateEvidenceIntegrity($disclosure);
            if (preg_match('/\A[a-f0-9]{64}\z/', (string) $disclosure->evidence_sha256) !== 1
                || trim((string) $disclosure->evidence_reference) === '') {
                throw new InvalidArgumentException('ETIC source evidence metadata is invalid.');
            }

            $disclosure->forceFill([
                'status' => 'approved',
                'approved_by' => $approver,
                'approved_at' => now(),
                'approval_evidence' => trim($approvalEvidence),
            ])->save();

            return $disclosure->fresh();
        }, 3);
    }

    private function assertPrivateEvidenceIntegrity(AccountingPcscEticDisclosure $disclosure): void
    {
        $documents = AccountingSupportingDocument::query()
            ->where('cooperative_id', $disclosure->cooperative_id)
            ->where('documentable_type', $disclosure->getMorphClass())
            ->where('documentable_id', $disclosure->getKey())
            ->where('status', 'active')
            ->with('media')
            ->get();

        foreach ($documents as $document) {
            foreach ($document->media as $media) {
                if ($media->category !== MediaCategory::ACCOUNTING_EVIDENCE->value
                    || $media->visibility !== 'private'
                    || ! is_string($media->disk) || $media->disk === ''
                    || ! is_string($media->path) || $media->path === '') {
                    continue;
                }

                $storedChecksum = data_get($media->metadata, 'checksums.original');
                if (! is_string($storedChecksum)
                    || preg_match('/\A[a-f0-9]{64}\z/i', $storedChecksum) !== 1
                    || ! hash_equals(strtolower((string) $disclosure->evidence_sha256), strtolower($storedChecksum))) {
                    continue;
                }

                try {
                    $stream = Storage::disk($media->disk)->readStream($media->path);
                    if (! is_resource($stream)) {
                        continue;
                    }
                    $context = hash_init('sha256');
                    hash_update_stream($context, $stream);
                    fclose($stream);
                    $actualChecksum = hash_final($context);
                } catch (\Throwable) {
                    continue;
                }

                if (hash_equals(strtolower((string) $disclosure->evidence_sha256), $actualChecksum)) {
                    return;
                }
            }
        }

        throw new InvalidArgumentException('ETIC approval requires a private uploaded evidence file whose stored SHA-256 matches the disclosure evidence hash.');
    }

    /** @return array<string,mixed> */
    private function payload(mixed $value): array
    {
        if (! is_array($value) || $value === [] || array_is_list($value)) {
            throw new InvalidArgumentException('ETIC disclosure payload must be a non-empty associative array.');
        }
        try {
            $encoded = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException) {
            throw new InvalidArgumentException('ETIC disclosure payload must contain JSON-safe values only.');
        }
        if (strlen($encoded) > 100000) {
            throw new InvalidArgumentException('ETIC disclosure payload exceeds the 100 KB limit.');
        }

        return $value;
    }

    /** @return list<string> */
    private function references(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value) || $value === [] || count($value) > 100) {
            throw new InvalidArgumentException('ETIC disclosures require between 1 and 100 source references.');
        }
        foreach ($value as $reference) {
            if (! is_string($reference) || trim($reference) === '' || mb_strlen(trim($reference)) > 500) {
                throw new InvalidArgumentException('Each ETIC source reference must be a non-empty string of at most 500 characters.');
            }
        }

        return array_values(array_unique(array_map('trim', $value)));
    }

    private function requiredString(mixed $value, string $field): string
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > 500) {
            throw new InvalidArgumentException(sprintf('A valid %s is required.', $field));
        }

        return trim($value);
    }

    private function ulid(mixed $value, string $field): string
    {
        if (! is_string($value) || preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('A valid %s ULID is required.', $field));
        }

        return $value;
    }

    private function date(mixed $value): string
    {
        if (! is_string($value)) {
            throw new InvalidArgumentException('ETIC dates must use valid YYYY-MM-DD values.');
        }
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('ETIC dates must use valid YYYY-MM-DD values.');
        }

        return $value;
    }
}
