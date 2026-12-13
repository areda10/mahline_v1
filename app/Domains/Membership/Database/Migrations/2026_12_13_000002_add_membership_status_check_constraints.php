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
            ADD CONSTRAINT coop_members_status_check
            CHECK (status IN ('pending', 'active', 'suspended', 'resigned', 'excluded'))
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_member_status_histories
            ADD CONSTRAINT coop_member_history_from_status_check
            CHECK (from_status IS NULL OR from_status IN ('pending', 'active', 'suspended', 'resigned', 'excluded'))
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_member_status_histories
            ADD CONSTRAINT coop_member_history_to_status_check
            CHECK (to_status IN ('pending', 'active', 'suspended', 'resigned', 'excluded'))
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE cooperative_member_status_histories DROP CHECK coop_member_history_to_status_check');
        DB::statement('ALTER TABLE cooperative_member_status_histories DROP CHECK coop_member_history_from_status_check');
        DB::statement('ALTER TABLE cooperative_members DROP CHECK coop_members_status_check');
    }
};
