<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_fixed_asset_impairment_events', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->string('asset_reference', 80);
            $table->date('impairment_date');
            $table->decimal('impairment_amount', 15, 2);
            $table->string('expense_account_code', 12);
            $table->string('accumulated_impairment_account_code', 12);
            $table->ulid('journal_entry_id');
            $table->string('evidence_reference', 500);
            $table->char('evidence_sha256', 64);
            $table->string('status', 16)->default('draft');
            $table->ulid('created_by')->nullable();
            $table->ulid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_evidence')->nullable();
            $table->timestamps();

            $table->foreign('journal_entry_id', 'accounting_asset_impairment_entry_fk')
                ->references('id')->on('accounting_journal_entries')->restrictOnDelete();
            $table->unique(['cooperative_id', 'asset_reference', 'impairment_date'], 'accounting_asset_impairment_date_unique');
            $table->index(['cooperative_id', 'impairment_date', 'status'], 'accounting_asset_impairment_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_fixed_asset_impairment_events');
    }
};
