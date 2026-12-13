<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_members
            ADD CONSTRAINT coop_members_admission_date_status_check
            CHECK (
                (status IN ('active', 'suspended') AND admitted_on IS NOT NULL)
                OR (status = 'pending' AND admitted_on IS NULL)
                OR status IN ('resigned', 'excluded')
            )
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_members
            ADD CONSTRAINT coop_members_admission_end_date_order_check
            CHECK (
                admitted_on IS NULL
                OR ended_on IS NULL
                OR ended_on >= admitted_on
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE cooperative_members DROP CHECK coop_members_admission_end_date_order_check');
        DB::statement('ALTER TABLE cooperative_members DROP CHECK coop_members_admission_date_status_check');
    }
};
