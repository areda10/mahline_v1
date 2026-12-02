<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_cod_receipts', function (Blueprint $table): void {
            // Receipt numbers include the full order reference and a unique suffix.
            // Keep the complete reference; never truncate an issued financial identifier.
            $table->string('number', 80)->change();
        });
    }

    public function down(): void
    {
        // Intentionally keep the widened column: shrinking it could corrupt or block
        // rollback when receipts longer than the former 40-character limit exist.
    }
};
