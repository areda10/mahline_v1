<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_order_notification_outbox', function (Blueprint $table): void {
            $table->uuid('lease_token')->nullable()->after('sent_at');
            $table->timestamp('lease_expires_at')->nullable()->after('lease_token');
            $table->index(['status', 'lease_expires_at'], 'customer_order_notice_lease_idx');
        });
    }

    public function down(): void
    {
        Schema::table('customer_order_notification_outbox', function (Blueprint $table): void {
            $table->dropIndex('customer_order_notice_lease_idx');
            $table->dropColumn(['lease_token', 'lease_expires_at']);
        });
    }
};
