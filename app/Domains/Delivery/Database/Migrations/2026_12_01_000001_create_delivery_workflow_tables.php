<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_carriers', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->string('name', 160);
            $table->foreignUlid('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->boolean('is_global')->default(true)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('delivery_missions', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->foreignUlid('carrier_id')->nullable()->constrained('delivery_carriers')->restrictOnDelete();
            $table->foreignUlid('cooperative_order_id')->unique()->constrained('cooperative_orders')->restrictOnDelete();
            $table->string('status', 30)->default('awaiting_pickup');
            $table->decimal('cod_expected_amount', 14, 2);
            $table->decimal('cod_collected_amount', 14, 2)->nullable();
            $table->timestamp('picked_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['carrier_id', 'status', 'created_at'], 'delivery_missions_carrier_status_idx');
        });

        Schema::create('delivery_shipment_events', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->foreignUlid('delivery_mission_id')->constrained('delivery_missions')->restrictOnDelete();
            $table->string('event_type', 30);
            $table->foreignUlid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->index(['delivery_mission_id', 'occurred_at'], 'delivery_events_mission_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_shipment_events');
        Schema::dropIfExists('delivery_missions');
        Schema::dropIfExists('delivery_carriers');
    }
};
