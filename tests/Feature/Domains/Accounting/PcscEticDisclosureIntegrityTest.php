<?php

declare(strict_types=1);

namespace Tests\\Feature\\Domains\\Accounting;

use App\\Domains\\Accounting\\Models\\AccountingPcscEticDisclosure;
use Illuminate\\Database\\QueryException;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Str;
use LogicException;
use Tests\\TestCase;

final class PcscEticDisclosureIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_etic_disclosures_are_immutable_through_eloquent(): void
    {
        $disclosure = $this->approvedDisclosure();

        try {
            $disclosure->update(['payload' => ['changed' => true]]);
            $this->fail('Approved ETIC disclosure must be immutable.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immuable', $exception->getMessage());
        }

        try {
            $disclosure->delete();
            $this->fail('Approved ETIC disclosure must not be deleted.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('ne peut pas être supprimée', $exception->getMessage());
        }
    }

    public function test_mysql_rejects_direct_sql_mutation_of_approved_etic_disclosures(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Database-level ETIC append-only triggers are MySQL-specific.');
        }

        $disclosure = $this->approvedDisclosure();

        try {
            DB::table('accounting_pcsc_etic_disclosures')
                ->where('id', $disclosure->getKey())
                ->update(['payload' => json_encode(['changed' => true], JSON_THROW_ON_ERROR)]);
            $this->fail('Direct SQL must not mutate an approved ETIC disclosure.');
        } catch (QueryException) {
            $this->assertDatabaseHas('accounting_pcsc_etic_disclosures', [
                'id' => $disclosure->getKey(),
                'status' => 'approved',
            ]);
        }

        try {
            DB::table('accounting_pcsc_etic_disclosures')
                ->where('id', $disclosure->getKey())
                ->delete();
            $this->fail('Direct SQL must not delete an approved ETIC disclosure.');
        } catch (QueryException) {
            $this->assertDatabaseHas('accounting_pcsc_etic_disclosures', [
                'id' => $disclosure->getKey(),
                'status' => 'approved',
            ]);
        }
    }

    private function approvedDisclosure(): AccountingPcscEticDisclosure
    {
        return AccountingPcscEticDisclosure::query()->create([
            'cooperative_id' => (string) Str::ulid(),
            'accounting_model' => 'normal',
            'form_code' => 'A1',
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
            'revision' => 1,
            'payload' => ['valuation_method' => 'cost'],
            'source_references' => ['PV-ETIC-001'],
            'evidence_reference' => 'ETIC/A1/PV-ETIC-001.pdf',
            'evidence_sha256' => hash('sha256', 'ETIC test evidence'),
            'status' => 'approved',
            'created_by' => (string) Str::ulid(),
            'approved_by' => (string) Str::ulid(),
            'approved_at' => now(),
            'approval_evidence' => 'PV approuvé',
        ]);
    }
}
