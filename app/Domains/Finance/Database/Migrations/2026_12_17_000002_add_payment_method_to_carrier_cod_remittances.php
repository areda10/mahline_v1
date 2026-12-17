<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_carrier_cod_remittances', function (Blueprint $table): void {
            $table->string('payment_method', 24)->default('bank_transfer')->after('transfer_reference');
            $table->string('payment_reference', 120)->nullable()->after('payment_method');
        });

        DB::table('finance_carrier_cod_remittances')
            ->whereNull('payment_reference')
            ->whereNotNull('transfer_reference')
            ->update(['payment_reference' => DB::raw('transfer_reference')]);
    }

    public function down(): void
    {
        Schema::table('finance_carrier_cod_remittances', function (Blueprint $table): void {
            $table->dropColumn(['payment_method', 'payment_reference']);
        });
    }
};
