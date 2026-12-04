<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cooperatives', function (Blueprint $table): void {
            $table->timestamp('marketplace_published_at')->nullable()->after('status')->index();
            $table->foreignUlid('marketplace_published_by')
                ->nullable()
                ->after('marketplace_published_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cooperatives', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('marketplace_published_by');
            $table->dropIndex(['marketplace_published_at']);
            $table->dropColumn('marketplace_published_at');
        });
    }
};
