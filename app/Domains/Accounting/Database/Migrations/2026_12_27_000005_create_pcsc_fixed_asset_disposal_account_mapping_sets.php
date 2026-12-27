<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_pcsc_fixed_asset_disposal_mapping_sets', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('chart_version_id');
            $table->string('version_code', 40);
            $table->string('status', 16)->default('draft');
            $table->string('title', 160);
            $table->string('receivable_account_code', 12);
            $table->string('disposal_revenue_account_code', 12);
            $table->string('vat_payable_account_code', 12);
            $table->string('disposal_cost_expense_account_code', 12);
            $table->string('disposal_cost_settlement_account_code', 12);
            $table->ulid('created_by')->nullable();
            $table->ulid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_evidence')->nullable();
            $table->string('source_title', 160)->nullable();
            $table->char('source_sha256', 64)->nullable();
            $table->timestamps();

            $table->foreign('chart_version_id', 'pcsc_asset_disposal_map_chart_fk')
                ->references('id')->on('accounting_chart_versions')->restrictOnDelete();
            $table->unique(['chart_version_id', 'version_code'], 'pcsc_asset_disposal_map_version_unique');
            $table->index(['chart_version_id', 'status'], 'pcsc_asset_disposal_map_status_idx');
        });

        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->ulid('disposal_account_mapping_set_id')->nullable()->after('disposal_costs_journal_entry_id');
            $table->foreign('disposal_account_mapping_set_id', 'pcsc_asset_disposal_map_fk')
                ->references('id')->on('accounting_pcsc_fixed_asset_disposal_mapping_sets')
                ->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->dropForeign('pcsc_asset_disposal_map_fk');
            $table->dropColumn('disposal_account_mapping_set_id');
        });

        Schema::dropIfExists('accounting_pcsc_fixed_asset_disposal_mapping_sets');
    }
};
