<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_order_notification_outbox', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->char('dispatch_key', 64)->unique();
            $table->ulid('recipient_id')->index();
            $table->ulid('order_id')->index();
            $table->ulid('cooperative_order_id')->nullable()->index();
            $table->string('event', 80);
            $table->text('reason')->nullable();
            $table->string('channel', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->index();
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['status', 'available_at', 'created_at'], 'customer_order_notice_due_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_notification_outbox');
    }
};
