<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_journal_entries', function (Blueprint $table): void {
            // New entries must begin as drafts; the SQL trigger rejects direct posted inserts.
            $table->string('status', 16)->default('draft')->change();
            // Draft entries have not yet been posted and therefore have no posted timestamp.
            $table->timestamp('posted_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_journal_entries', function (Blueprint $table): void {
            // Keep posted_at nullable to avoid making rollback fail when draft entries exist.
            $table->string('status', 16)->default('posted')->change();
        });
    }
};
