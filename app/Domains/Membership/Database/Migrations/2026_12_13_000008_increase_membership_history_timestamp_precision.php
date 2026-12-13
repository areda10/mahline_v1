<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE cooperative_member_status_histories MODIFY changed_at TIMESTAMP(6) NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE cooperative_member_status_histories MODIFY changed_at TIMESTAMP NOT NULL');
    }
};
