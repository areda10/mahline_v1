<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_invoice_notification_dispatches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->char('invoice_id', 26)->unique();
            $table->timestamp('dispatched_at');
            $table->timestamps();

            $table->foreign('invoice_id')
                ->references('id')
                ->on('finance_invoices')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_invoice_notification_dispatches');
    }
};
