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
            $table->decimal('disposal_proceeds', 15, 2)->nullable()->after('net_book_value');
            $table->decimal('disposal_costs', 15, 2)->nullable()->after('disposal_proceeds');
            $table->decimal('disposal_vat', 15, 2)->nullable()->after('disposal_costs');
            $table->ulid('proceeds_journal_entry_id')->nullable()->after('disposal_journal_entry_id');
            $table->foreign('proceeds_journal_entry_id', 'accounting_asset_disposal_proceeds_entry_fk')
                ->references('id')->on('accounting_journal_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->dropForeign('accounting_asset_disposal_proceeds_entry_fk');
            $table->dropColumn(['disposal_proceeds', 'disposal_costs', 'disposal_vat', 'proceeds_journal_entry_id']);
        });
    }
};
