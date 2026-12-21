<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_supporting_documents', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->foreignUlid('cooperative_id')
                ->constrained('cooperatives')
                ->restrictOnDelete();
            $table->string('documentable_type', 120);
            $table->char('documentable_id', 26);
            $table->string('document_type', 40);
            $table->string('reference', 120)->nullable();
            $table->text('description');
            $table->date('document_date')->nullable();
            $table->foreignUlid('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(
                ['cooperative_id', 'document_date', 'id'],
                'accounting_support_docs_coop_date_index',
            );
            $table->index(
                ['documentable_type', 'documentable_id'],
                'accounting_support_docs_target_index',
            );
            $table->index(
                ['cooperative_id', 'status'],
                'accounting_support_docs_coop_status_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_supporting_documents');
    }
};
