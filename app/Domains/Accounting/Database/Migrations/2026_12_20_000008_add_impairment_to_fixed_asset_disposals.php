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
            $table->decimal('accumulated_impairment', 15, 2)->default(0)->after('accumulated_depreciation');
            $table->string('impairment_account_code', 12)->after('accumulated_depreciation_account_code');
        });
    }

    public function down(): void
    {
        Schema::table('accounting_fixed_asset_disposals', function (Blueprint $table): void {
            $table->dropColumn(['accumulated_impairment', 'impairment_account_code']);
        });
    }
};
