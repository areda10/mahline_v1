<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_periods', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->string('period_code', 20);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 16)->default('open');
            $table->ulid('opened_by')->nullable()->index();
            $table->timestamp('opened_at')->nullable();
            $table->ulid('closed_by')->nullable()->index();
            $table->timestamp('closed_at')->nullable();
            $table->string('closure_note', 500)->nullable();
            $table->timestamps();
            $table->unique(['cooperative_id', 'period_code'], 'accounting_period_code_unique');
            $table->index(['cooperative_id', 'starts_on', 'ends_on'], 'accounting_period_range_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_periods');
    }
};
