<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->string('asset_account_code', 12)->after('accumulated_depreciation');
            $table->string('accumulated_depreciation_account_code', 12)->after('asset_account_code');
        });
    }

    public function down(): void
    {
        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->dropColumn(['asset_account_code', 'accumulated_depreciation_account_code']);
        });
    }
};
