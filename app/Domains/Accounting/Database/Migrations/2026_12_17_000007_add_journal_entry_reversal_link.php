<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_journal_entries', function (Blueprint $table): void {
            $table->ulid('reversal_of_entry_id')->nullable()->after('source_id');
            $table->foreign('reversal_of_entry_id', 'accounting_entry_reversal_fk')
                ->references('id')->on('accounting_journal_entries')->restrictOnDelete();
            $table->unique('reversal_of_entry_id', 'accounting_entry_single_reversal_unique');
        });
    }

    public function down(): void
    {
        Schema::table('accounting_journal_entries', function (Blueprint $table): void {
            $table->dropUnique('accounting_entry_single_reversal_unique');
            $table->dropForeign('accounting_entry_reversal_fk');
            $table->dropColumn('reversal_of_entry_id');
        });
    }
};
