<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_pcsc_etic_disclosures', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id');
            $table->string('accounting_model', 16);
            $table->string('form_code', 16);
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('revision');
            $table->json('payload');
            $table->json('source_references');
            $table->string('evidence_reference', 500);
            $table->char('evidence_sha256', 64);
            $table->string('status', 16)->default('draft');
            $table->ulid('created_by');
            $table->ulid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_evidence')->nullable();
            $table->timestamps();

            $table->unique(
                ['cooperative_id', 'accounting_model', 'form_code', 'period_start', 'period_end', 'revision'],
                'accounting_pcsc_etic_disclosure_revision_unique',
            );
            $table->index(
                ['cooperative_id', 'accounting_model', 'period_start', 'period_end', 'status'],
                'accounting_pcsc_etic_disclosure_scope_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_pcsc_etic_disclosures');
    }
};
