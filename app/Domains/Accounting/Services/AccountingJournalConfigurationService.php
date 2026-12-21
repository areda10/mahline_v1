<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingJournal;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

final class AccountingJournalConfigurationService
{
    private const TYPES = ['sales', 'purchases', 'cash', 'bank', 'operations', 'miscellaneous'];

    /** @param array{code:string,label:string,type:string,numbering_prefix?:string,is_active?:bool} $data */
    public function create(string $cooperativeId, array $data): AccountingJournal
    {
        $normalized = $this->normalize($data);

        return DB::transaction(function () use ($cooperativeId, $normalized): AccountingJournal {
            Cooperative::query()->whereKey($cooperativeId)->lockForUpdate()->firstOrFail();

            if (AccountingJournal::query()->where('cooperative_id', $cooperativeId)
                ->where('code', $normalized['code'])->exists()) {
                throw new InvalidArgumentException('A journal with this code already exists for the cooperative.');
            }

            return AccountingJournal::query()->create([
                'cooperative_id' => $cooperativeId,
                ...$normalized,
            ]);
        }, 3);
    }

    /** @param array{label?:string,type?:string,numbering_prefix?:string,is_active?:bool} $changes */
    public function update(string $cooperativeId, string $journalId, array $changes): AccountingJournal
    {
        return DB::transaction(function () use ($cooperativeId, $journalId, $changes): AccountingJournal {
            Cooperative::query()->whereKey($cooperativeId)->lockForUpdate()->firstOrFail();
            $journal = AccountingJournal::query()->where('cooperative_id', $cooperativeId)
                ->lockForUpdate()->findOrFail($journalId);

            $hasEntries = DB::table('accounting_journal_entries')
                ->where('cooperative_id', $cooperativeId)
                ->where('journal_code', $journal->code)
                ->exists();

            if ($hasEntries
                && ((array_key_exists('numbering_prefix', $changes) && $changes['numbering_prefix'] !== $journal->numbering_prefix)
                    || (array_key_exists('type', $changes) && $changes['type'] !== $journal->type))) {
                throw new LogicException('Journal numbering prefix and type cannot change after journal entries have been created.');
            }

            $normalized = $this->normalize([
                'code' => $journal->code,
                'label' => $changes['label'] ?? $journal->label,
                'type' => $changes['type'] ?? $journal->type,
                'numbering_prefix' => $changes['numbering_prefix'] ?? $journal->numbering_prefix,
                'is_active' => $changes['is_active'] ?? $journal->is_active,
            ]);

            $journal->fill($normalized)->save();

            return $journal;
        }, 3);
    }

    public function assertActive(string $cooperativeId, string $code): AccountingJournal
    {
        $journal = AccountingJournal::query()
            ->where('cooperative_id', $cooperativeId)
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if ($journal === null) {
            throw new InvalidArgumentException('The journal code is not configured or is inactive for this cooperative.');
        }

        return $journal;
    }

    /** @return array{code:string,label:string,type:string,numbering_prefix:string,is_active:bool} */
    private function normalize(array $data): array
    {
        $code = $data['code'] ?? null;
        $label = $data['label'] ?? null;
        $type = $data['type'] ?? null;
        $prefix = $data['numbering_prefix'] ?? $code;
        $active = $data['is_active'] ?? true;

        if (! is_string($code) || ! preg_match('/^[A-Z0-9_-]{1,12}$/', $code)) {
            throw new InvalidArgumentException('Journal code must contain 1 to 12 uppercase letters, digits, underscores, or hyphens.');
        }
        if (! is_string($label) || trim($label) === '' || mb_strlen($label) > 120) {
            throw new InvalidArgumentException('Journal label is required and cannot exceed 120 characters.');
        }
        if (! is_string($type) || ! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Journal type is invalid.');
        }
        if (! is_string($prefix) || ! preg_match('/^[A-Z0-9_-]{1,12}$/', $prefix)) {
            throw new InvalidArgumentException('Journal numbering prefix must contain 1 to 12 uppercase letters, digits, underscores, or hyphens.');
        }
        if (! is_bool($active)) {
            throw new InvalidArgumentException('Journal active status must be boolean.');
        }

        return ['code' => $code, 'label' => trim($label), 'type' => $type,
            'numbering_prefix' => $prefix, 'is_active' => $active];
    }
}
