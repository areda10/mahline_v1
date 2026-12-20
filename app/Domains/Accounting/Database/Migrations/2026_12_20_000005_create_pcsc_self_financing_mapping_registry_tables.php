<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_pcsc_self_financing_mapping_sets', function (Blueprint $table): void {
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

            $table->foreign('chart_version_id', 'pcsc_self_fin_map_chart_fk')
                ->references('id')->on('accounting_chart_versions')->restrictOnDelete();
            $table->unique(['chart_version_id', 'version_code'], 'pcsc_self_fin_map_chart_version_unique');
            $table->index(['chart_version_id', 'status'], 'pcsc_self_fin_map_chart_status_idx');
        });

        Schema::create('accounting_pcsc_self_financing_mappings', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('mapping_set_id');
            $table->string('account_code', 12);
            $table->string('operation_category_code', 1);
            $table->string('component_code', 40);
            $table->string('amount_side', 6);
            $table->string('label', 160);
            $table->timestamps();

            $table->foreign('mapping_set_id', 'pcsc_self_fin_mapping_set_fk')
                ->references('id')->on('accounting_pcsc_self_financing_mapping_sets')->cascadeOnDelete();
            $table->unique(
                ['mapping_set_id', 'account_code', 'operation_category_code'],
                'pcsc_self_fin_mapping_source_unique'
            );
            $table->index(['mapping_set_id', 'component_code'], 'pcsc_self_fin_mapping_component_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_pcsc_self_financing_mappings');
        Schema::dropIfExists('accounting_pcsc_self_financing_mapping_sets');
    }
};
