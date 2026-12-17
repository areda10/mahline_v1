<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_journal_entries', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->string('journal_code', 12);
            $table->string('entry_number', 40)->nullable();
            $table->date('accounting_date');
            $table->string('status', 16)->default('posted');
            $table->string('currency', 3)->default('MAD');
            $table->string('description', 500)->nullable();
            $table->string('source_type', 120)->nullable();
            $table->string('source_id', 100)->nullable();
            $table->string('idempotency_key', 160);
            $table->char('payload_hash', 64);
            $table->decimal('total_debit', 14, 2);
            $table->decimal('total_credit', 14, 2);
            $table->ulid('created_by')->nullable()->index();
            $table->timestamp('posted_at');
            $table->timestamps();
            $table->unique(['cooperative_id', 'idempotency_key'], 'accounting_entry_idempotency_unique');
            $table->unique(['cooperative_id', 'journal_code', 'entry_number'], 'accounting_entry_number_unique');
            $table->index(['cooperative_id', 'accounting_date', 'journal_code'], 'accounting_entry_date_journal_idx');
            $table->index(['cooperative_id', 'source_type', 'source_id'], 'accounting_entry_source_idx');
        });

        Schema::create('accounting_journal_lines', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->foreignUlid('journal_entry_id')->constrained('accounting_journal_entries')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_number');
            $table->string('account_code', 12);
            $table->string('description', 500)->nullable();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->string('operation_category_code', 1)->nullable();
            $table->string('auxiliary_type', 30)->nullable();
            $table->string('auxiliary_id', 100)->nullable();
            $table->timestamps();
            $table->unique(['journal_entry_id', 'line_number'], 'accounting_journal_line_number_unique');
            $table->index(['account_code', 'journal_entry_id'], 'accounting_journal_line_account_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_journal_lines');
        Schema::dropIfExists('accounting_journal_entries');
    }
};
