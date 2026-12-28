<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // MySQL DDL is not transactional. Remove remnants of a partially
        // failed attempt before recreating the complete immutable-history set.
        DB::unprepared('DROP TRIGGER IF EXISTS coop_member_history_immutable_before_update');
        DB::unprepared('DROP TRIGGER IF EXISTS coop_member_history_immutable_before_delete');

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER coop_member_history_immutable_before_update
            BEFORE UPDATE ON cooperative_member_status_histories
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Cooperative member status history is immutable.';
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER coop_member_history_immutable_before_delete
            BEFORE DELETE ON cooperative_member_status_histories
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Cooperative member status history cannot be deleted.';
            END
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS coop_member_history_immutable_before_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS coop_member_history_immutable_before_update');
    }
};
