<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_invoice_email_dispatches', function (Blueprint $table): void {
            $table->string('recipient_email', 255)->nullable();
            $table->string('status', 20)->default('legacy_unknown')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable()->index();
            $table->timestamp('last_enqueued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('finance_invoice_email_dispatches', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropIndex(['available_at']);
            $table->dropColumn([
                'recipient_email',
                'status',
                'attempts',
                'available_at',
                'last_enqueued_at',
                'sent_at',
                'last_error',
            ]);
        });
    }
};
