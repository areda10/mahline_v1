<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE cooperative_member_status_histories DROP CHECK coop_member_history_transition_check');

        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_member_status_histories
            ADD CONSTRAINT coop_member_history_transition_check
            CHECK (
                (from_status IS NULL AND to_status = 'pending')
                OR (
                    from_status IS NOT NULL
                    AND from_status = 'pending'
                    AND to_status IN ('active', 'resigned', 'excluded')
                )
                OR (
                    from_status IS NOT NULL
                    AND from_status = 'active'
                    AND to_status IN ('suspended', 'resigned', 'excluded')
                )
                OR (
                    from_status IS NOT NULL
                    AND from_status = 'suspended'
                    AND to_status IN ('active', 'resigned', 'excluded')
                )
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE cooperative_member_status_histories DROP CHECK coop_member_history_transition_check');

        DB::statement(<<<'SQL'
            ALTER TABLE cooperative_member_status_histories
            ADD CONSTRAINT coop_member_history_transition_check
            CHECK (
                (from_status IS NULL AND to_status = 'pending')
                OR (from_status = 'pending' AND to_status IN ('active', 'resigned', 'excluded'))
                OR (from_status = 'active' AND to_status IN ('suspended', 'resigned', 'excluded'))
                OR (from_status = 'suspended' AND to_status IN ('active', 'resigned', 'excluded'))
            )
        SQL);
    }
};
