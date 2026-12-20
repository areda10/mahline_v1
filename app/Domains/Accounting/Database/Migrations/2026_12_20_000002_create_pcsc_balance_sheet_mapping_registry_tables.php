<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_pcsc_balance_sheet_mapping_sets', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('chart_version_id');
            $table->string('version_code', 40);
            $table->string('status', 16)->default('draft');
            $table->string('title', 160);
            $table->string('source_title', 160)->nullable();
            $table->char('source_sha256', 64)->nullable();
            $table->ulid('created_by')->nullable();
            $table->ulid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_evidence')->nullable();
            $table->timestamps();

            $table->foreign('chart_version_id', 'pcsc_bs_map_chart_fk')
                ->references('id')->on('accounting_chart_versions')->restrictOnDelete();
            $table->unique(['chart_version_id', 'version_code'], 'pcsc_bs_map_chart_version_unique');
            $table->index(['chart_version_id', 'status'], 'pcsc_bs_map_chart_status_idx');
        });

        Schema::create('accounting_pcsc_balance_sheet_mappings', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('mapping_set_id');
            $table->string('account_code', 8);
            $table->string('group', 16);
            $table->timestamps();

            $table->foreign('mapping_set_id', 'pcsc_bs_mapping_set_fk')
                ->references('id')->on('accounting_pcsc_balance_sheet_mapping_sets')->cascadeOnDelete();
            $table->unique(['mapping_set_id', 'account_code'], 'pcsc_bs_mapping_account_unique');
            $table->index(['mapping_set_id', 'group'], 'pcsc_bs_mapping_group_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_pcsc_balance_sheet_mappings');
        Schema::dropIfExists('accounting_pcsc_balance_sheet_mapping_sets');
    }
};
