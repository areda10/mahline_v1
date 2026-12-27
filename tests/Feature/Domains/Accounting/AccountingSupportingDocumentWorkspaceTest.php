<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Accounting;

use App\Domains\Accounting\Models\AccountingPeriod;
use App\Domains\Accounting\Models\AccountingPcscEticDisclosure;
use App\Domains\Accounting\Models\AccountingSupportingDocument;
use App\Domains\Accounting\Services\AccountingPeriodService;
use App\Domains\Accounting\Services\AccountingSupportingDocumentService;
use App\Domains\Accounting\Services\PcscEticDisclosureRegistry;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Http\Middleware\EnsureActiveAuthenticationSession;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Media\Enums\MediaCategory;
use App\Domains\Media\Models\Media;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class AccountingSupportingDocumentWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->withoutMiddleware(EnsureActiveAuthenticationSession::class);
        Storage::fake('local');
    }

    public function test_cooperative_admin_can_register_and_read_private_accounting_evidence(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $period = $this->openPeriod((string) $cooperative->getKey());

        $this->assertTrue($actor->isAuthorized());
        $this->assertTrue($actor->hasPermission('accounting.documents.manage'));
        $this->assertTrue(MediaCategory::ACCOUNTING_EVIDENCE->allowsOwner(AccountingSupportingDocument::class));
        $pendingEvidence = new AccountingSupportingDocument([
            'cooperative_id' => (string) $cooperative->getKey(),
            'status' => 'active',
        ]);
        $pendingMedia = new Media(['category' => MediaCategory::ACCOUNTING_EVIDENCE->value]);
        $pendingMedia->setRelation('mediable', $pendingEvidence);
        $this->assertTrue(
            Gate::forUser($actor)->allows(
                'upload',
                [$pendingMedia, $pendingEvidence, MediaCategory::ACCOUNTING_EVIDENCE->value],
            ),
            'The MediaPolicy must authorize a cooperative admin to upload evidence in their own cooperative.',
        );

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.documents.index', $cooperative->getKey()))
            ->assertOk()
            ->assertSee('Pièces justificatives comptables')
            ->assertSee('Enregistrer une pièce');

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.documents.store', $cooperative->getKey()), [
                'documentable_type' => 'accounting_period',
                'documentable_id' => $period->getKey(),
                'document_type' => 'bank_statement',
                'reference' => 'RELEVE-2026-12',
                'description' => 'Relevé bancaire de clôture mensuelle',
                'document_date' => '2026-12-20',
                'file' => UploadedFile::fake()->createWithContent(
                    'releve.pdf',
                    "%PDF-1.4\nMAHLINE TEST EVIDENCE\n%%EOF",
                ),
            ])
            ->assertRedirect(route('backoffice.accounting.documents.index', $cooperative->getKey()));

        $document = AccountingSupportingDocument::query()->firstOrFail();
        $media = $document->media()->firstOrFail();

        $this->assertSame((string) $cooperative->getKey(), (string) $document->cooperative_id);
        $this->assertSame((string) $period->getKey(), (string) $document->documentable_id);
        $this->assertSame('bank_statement', $document->document_type);
        $this->assertSame('accounting_evidence', $media->category);
        $this->assertSame('private', $media->visibility);
        Storage::disk('local')->assertExists($media->path);
        $this->assertSame(
            hash_file('sha256', Storage::disk('local')->path($media->path)),
            $media->metadata['checksums']['original'],
        );
        $this->assertFalse(MediaCategory::ACCOUNTING_EVIDENCE->isImage());
        $this->assertFalse(MediaCategory::ACCOUNTING_EVIDENCE->isPublic());
        $this->assertTrue(Gate::forUser($actor)->denies('update', $media));
        $this->assertTrue(Gate::forUser($actor)->denies('delete', $media));
        $root = $this->userWithRole('super_admin_root');
        $this->assertTrue(Gate::forUser($root)->denies('update', $media));
        $this->assertTrue(Gate::forUser($root)->denies('delete', $media));
        $this->assertTrue(Gate::forUser($root)->denies('restore', $media));

        try {
            $media->update(['original_name' => 'preuve-remplacee.pdf']);
            $this->fail('Accounting evidence media metadata must be immutable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('immuable', $exception->getMessage());
        }

        try {
            $media->delete();
            $this->fail('Accounting evidence media must not be soft-deleted.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('supprimé', $exception->getMessage());
        }

        try {
            $document->update(['description' => 'Tentative de modification']);
            $this->fail('Registered supporting document metadata must be immutable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('immuable', $exception->getMessage());
        }

        if (DB::getDriverName() === 'mysql') {
            $this->assertDatabaseMutationRejected(
                fn () => DB::table('accounting_supporting_documents')
                    ->where('id', $document->getKey())
                    ->update(['description' => 'SQL direct interdit']),
            );
            $this->assertDatabaseMutationRejected(
                fn () => DB::table('accounting_supporting_documents')
                    ->where('id', $document->getKey())
                    ->delete(),
            );
            $this->assertDatabaseMutationRejected(
                fn () => DB::table('media')
                    ->where('id', $media->getKey())
                    ->update(['original_name' => 'preuve-remplacee.pdf']),
            );
            $this->assertDatabaseMutationRejected(
                fn () => DB::table('media')
                    ->where('id', $media->getKey())
                    ->delete(),
            );
        }

        $this->actingAs($actor)
            ->get(route('media.private', $media->getKey()))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($actor)
            ->get(route('media.private', $media->getKey()).'?download=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="releve.pdf"');

        Storage::disk('local')->put($media->path, '%PDF-1.4\\nTAMPERED EVIDENCE\\n%%EOF');

        $this->actingAs($actor)
            ->get(route('media.private', $media->getKey()))
            ->assertStatus(409);
    }

    public function test_etic_disclosure_approval_requires_private_hash_verified_uploaded_evidence(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $contents = "%PDF-1.4\nETIC A1 APPROVAL EVIDENCE\n%%EOF";
        $disclosure = app(PcscEticDisclosureRegistry::class)->createDraft([
            'cooperative_id' => (string) $cooperative->getKey(),
            'accounting_model' => 'normal',
            'form_code' => 'A1',
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
            'payload' => ['valuation_method' => 'historical_cost'],
            'source_references' => ['PV-ETIC-A1-2026'],
            'evidence_reference' => 'PV-ETIC-A1-2026',
            'evidence_sha256' => hash('sha256', $contents),
            'created_by' => (string) \Illuminate\Support\Str::ulid(),
        ]);

        try {
            app(PcscEticDisclosureRegistry::class)->approve((string) $disclosure->getKey(), (string) \Illuminate\Support\Str::ulid(), 'Approbation ETIC');
            $this->fail('ETIC approval must require a private uploaded evidence file.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('private uploaded evidence', $exception->getMessage());
        }

        app(AccountingSupportingDocumentService::class)->register(
            $actor,
            (string) $cooperative->getKey(),
            $disclosure,
            [
                'document_type' => 'other',
                'description' => 'Pièce justificative de l’annexe ETIC A1',
                'reference' => 'PV-ETIC-A1-2026',
            ],
            UploadedFile::fake()->createWithContent('etic-a1.pdf', $contents),
        );

        $approved = app(PcscEticDisclosureRegistry::class)->approve(
            (string) $disclosure->getKey(),
            (string) \Illuminate\Support\Str::ulid(),
            'Approbation ETIC après contrôle de la pièce privée',
        );

        $this->assertSame('approved', $approved->status);
        $this->assertSame('private', $approved->supportingDocuments()->with('media')->firstOrFail()->media->firstOrFail()->visibility);

        try {
            app(AccountingSupportingDocumentService::class)->register(
                $actor,
                (string) $cooperative->getKey(),
                $approved,
                [
                    'document_type' => 'other',
                    'description' => 'Tentative de pièce après approbation ETIC',
                    'reference' => 'PV-ETIC-A1-2026-ADD',
                ],
                UploadedFile::fake()->createWithContent('etic-a1-add.pdf', $contents),
            );
            $this->fail('No evidence may be attached after ETIC disclosure approval.');
        } catch (\\Illuminate\\Validation\\ValidationException $exception) {
            $this->assertStringContainsString('brouillon', implode(' ', $exception->errors()['documentable_id'] ?? []));
        }

        $this->assertDatabaseCount('accounting_supporting_documents', 1);
    }

    public function test_etic_disclosure_approval_rejects_tampered_private_evidence(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $contents = "%PDF-1.4\nETIC B4 SOURCE\n%%EOF";
        $disclosure = app(PcscEticDisclosureRegistry::class)->createDraft([
            'cooperative_id' => (string) $cooperative->getKey(),
            'accounting_model' => 'normal',
            'form_code' => 'B4',
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
            'payload' => ['securities' => []],
            'source_references' => ['PV-ETIC-B4-2026'],
            'evidence_reference' => 'PV-ETIC-B4-2026',
            'evidence_sha256' => hash('sha256', $contents),
            'created_by' => (string) \Illuminate\Support\Str::ulid(),
        ]);

        app(AccountingSupportingDocumentService::class)->register(
            $actor,
            (string) $cooperative->getKey(),
            $disclosure,
            [
                'document_type' => 'other',
                'description' => 'Pièce justificative de l’annexe ETIC B4',
                'reference' => 'PV-ETIC-B4-2026',
            ],
            UploadedFile::fake()->createWithContent('etic-b4.pdf', $contents),
        );

        $media = $disclosure->supportingDocuments()->with('media')->firstOrFail()->media->firstOrFail();
        Storage::disk($media->disk)->put($media->path, "%PDF-1.4\nTAMPERED ETIC EVIDENCE\n%%EOF");

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('private uploaded evidence file');
        app(PcscEticDisclosureRegistry::class)->approve(
            (string) $disclosure->getKey(),
            (string) \Illuminate\Support\Str::ulid(),
            'Approbation ETIC refusée',
        );
    }

    public function test_accounting_evidence_is_not_visible_to_another_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $owner = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $outsider = $this->userWithRole('cooperative_admin', (string) $otherCooperative->getKey());
        $period = $this->openPeriod((string) $cooperative->getKey());

        $this->actingAs($owner)->post(route('backoffice.accounting.documents.store', $cooperative->getKey()), [
            'documentable_type' => 'accounting_period',
            'documentable_id' => $period->getKey(),
            'document_type' => 'other',
            'description' => 'Justificatif comptable confidentiel',
            'file' => UploadedFile::fake()->createWithContent('preuve.pdf', "%PDF-1.4\nCONFIDENTIAL\n%%EOF"),
        ])->assertRedirect();

        $media = Media::query()->firstOrFail();

        $this->actingAs($outsider)
            ->get(route('media.private', $media->getKey()))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->get(route('backoffice.accounting.documents.index', $cooperative->getKey()))
            ->assertForbidden();
    }

    public function test_super_admin_scope_and_root_global_access_are_enforced_for_private_evidence(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $assignedAdmin = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $period = $this->openPeriod((string) $cooperative->getKey());

        $this->actingAs($assignedAdmin)->post(route('backoffice.accounting.documents.store', $cooperative->getKey()), [
            'documentable_type' => 'accounting_period',
            'documentable_id' => $period->getKey(),
            'document_type' => 'other',
            'description' => 'Justificatif à accès contrôlé',
            'file' => UploadedFile::fake()->createWithContent('preuve.pdf', "%PDF-1.4\nPRIVATE\n%%EOF"),
        ])->assertRedirect();

        $media = Media::query()->firstOrFail();
        $assignedSuperAdmin = $this->userWithRole('super_admin');
        $assignedSuperAdmin->cooperatives()->attach($cooperative->getKey());
        $unassignedSuperAdmin = $this->userWithRole('super_admin');
        $root = $this->userWithRole('super_admin_root');

        $this->actingAs($assignedSuperAdmin)
            ->get(route('media.private', $media->getKey()))
            ->assertOk();

        $this->actingAs($unassignedSuperAdmin)
            ->get(route('media.private', $media->getKey()))
            ->assertForbidden();

        $this->actingAs($root)
            ->get(route('media.private', $media->getKey()))
            ->assertOk();
    }

    public function test_accounting_document_register_rejects_a_target_from_another_cooperative(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $otherCooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('cooperative_admin', (string) $cooperative->getKey());
        $foreignPeriod = $this->openPeriod((string) $otherCooperative->getKey());

        $this->actingAs($actor)
            ->post(route('backoffice.accounting.documents.store', $cooperative->getKey()), [
                'documentable_type' => 'accounting_period',
                'documentable_id' => $foreignPeriod->getKey(),
                'document_type' => 'invoice',
                'description' => 'Tentative de rattachement externe',
                'file' => UploadedFile::fake()->createWithContent('facture.pdf', "%PDF-1.4\nTEST\n%%EOF"),
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('accounting_supporting_documents', 0);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_document_upload_requires_accounting_document_permission(): void
    {
        $cooperative = Cooperative::factory()->active()->create();
        $actor = $this->userWithRole('user', (string) $cooperative->getKey());

        $this->actingAs($actor)
            ->get(route('backoffice.accounting.documents.index', $cooperative->getKey()))
            ->assertForbidden();
    }

    private function assertDatabaseMutationRejected(callable $mutation): void
    {
        try {
            $mutation();
            $this->fail('The database must reject direct mutations of accounting evidence.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    private function openPeriod(string $cooperativeId): AccountingPeriod
    {
        return app(AccountingPeriodService::class)->open(
            $cooperativeId,
            'FY'.uniqid(),
            '2026-01-01',
            '2026-12-31',
        );
    }

    private function userWithRole(string $roleSlug, ?string $cooperativeId = null): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $cooperativeId,
        ]);
        $user->roles()->attach($role->getKey());

        return $user;
    }
}
