<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_carrier_cod_remittances', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->foreignUlid('carrier_id')->constrained('delivery_carriers')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('declared_amount', 14, 2);
            $table->decimal('received_amount', 14, 2)->nullable();
            $table->decimal('unapplied_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestamp('declared_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->ulid('declared_by_user_id');
            $table->ulid('confirmed_by_user_id')->nullable();
            $table->string('transfer_reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['carrier_id', 'status', 'declared_at'], 'finance_carrier_remittance_status_idx');
        });

        Schema::create('finance_carrier_cod_remittance_allocations', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('remittance_id');
            $table->foreign('remittance_id', 'fccra_remittance_fk')
                ->references('id')
                ->on('finance_carrier_cod_remittances')
                ->restrictOnDelete();

            $table->ulid('delivery_mission_id');
            $table->foreign('delivery_mission_id', 'fccra_mission_fk')
                ->references('id')
                ->on('delivery_missions')
                ->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->json('snapshot')->nullable();
            $table->timestamps();
            $table->unique(['remittance_id', 'delivery_mission_id'], 'finance_carrier_remittance_mission_unique');
            $table->index('delivery_mission_id', 'finance_carrier_remittance_mission_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_carrier_cod_remittance_allocations');
        Schema::dropIfExists('finance_carrier_cod_remittances');
    }
};
