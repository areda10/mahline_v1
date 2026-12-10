<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_invoice_email_dispatches', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('invoice_id')->unique();
            $table->timestamp('queued_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_invoice_email_dispatches');
    }
};
