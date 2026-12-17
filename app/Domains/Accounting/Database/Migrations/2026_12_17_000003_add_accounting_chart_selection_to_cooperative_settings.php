<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cooperative_settings', function (Blueprint $table): void {
            $table->string('accounting_model', 16)->nullable()->after('currency');
            $table->foreignUlid('accounting_chart_version_id')
                ->nullable()
                ->after('accounting_model')
                ->constrained('accounting_chart_versions')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('cooperative_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('accounting_chart_version_id');
            $table->dropColumn('accounting_model');
        });
    }
};
