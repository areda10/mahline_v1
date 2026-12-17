<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_carrier_cod_remittance_events', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('remittance_id');
            $table->foreign('remittance_id', 'fccre_remittance_fk')
                ->references('id')
                ->on('finance_carrier_cod_remittances')
                ->restrictOnDelete();
            $table->ulid('actor_user_id');
            $table->string('event_type', 32);
            $table->timestamp('occurred_at');
            $table->json('payload');
            $table->timestamps();
            $table->index(['remittance_id', 'occurred_at'], 'fccre_remittance_timeline_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_carrier_cod_remittance_events');
    }
};
