<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->ulid('disposal_costs_journal_entry_id')->nullable()->after('proceeds_journal_entry_id');
            $table->foreign('disposal_costs_journal_entry_id', 'accounting_asset_disposal_costs_entry_fk')
                ->references('id')->on('accounting_journal_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->dropForeign('accounting_asset_disposal_costs_entry_fk');
            $table->dropColumn('disposal_costs_journal_entry_id');
        });
    }
};
