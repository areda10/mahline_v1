<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_journals', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->string('code', 12);
            $table->string('label', 120);
            $table->string('type', 20);
            $table->string('numbering_prefix', 12);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['cooperative_id', 'code'], 'accounting_journal_coop_code_unique');
            $table->index(['cooperative_id', 'is_active'], 'accounting_journal_coop_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_journals');
    }
};
