<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_members
            ADD CONSTRAINT coop_members_ended_date_status_check
            CHECK (
                (status IN ('resigned', 'excluded') AND ended_on IS NOT NULL)
                OR
                (status IN ('pending', 'active', 'suspended') AND ended_on IS NULL)
            )
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_members
            ADD CONSTRAINT coop_members_status_reason_check
            CHECK (
                status NOT IN ('suspended', 'resigned', 'excluded')
                OR (status_reason IS NOT NULL AND CHAR_LENGTH(TRIM(status_reason)) > 0)
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE cooperative_members DROP CHECK coop_members_status_reason_check');
        DB::statement('ALTER TABLE cooperative_members DROP CHECK coop_members_ended_date_status_check');
    }
};
