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

        // MySQL DDL is not transactional; make a retry safe after a partial run.
        DB::unprepared('DROP TRIGGER IF EXISTS coop_member_history_consistency_before_insert');

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER coop_member_history_consistency_before_insert
            BEFORE INSERT ON cooperative_member_status_histories
            FOR EACH ROW
            BEGIN
                DECLARE current_member_status VARCHAR(24);
                DECLARE latest_history_status VARCHAR(24);

                SELECT status
                INTO current_member_status
                FROM cooperative_members
                WHERE id = NEW.cooperative_member_id;

                SET latest_history_status = (
                    SELECT to_status
                    FROM cooperative_member_status_histories
                    WHERE cooperative_member_id = NEW.cooperative_member_id
                    ORDER BY changed_at DESC, id DESC
                    LIMIT 1
                );

                IF NOT (NEW.to_status <=> current_member_status) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Membership history target status must match the member status.';
                END IF;

                IF latest_history_status IS NULL THEN
                    IF NEW.from_status IS NOT NULL THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'The first membership history entry must have a null source status.';
                    END IF;
                ELSEIF NOT (NEW.from_status <=> latest_history_status) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Membership history source status must match the latest history status.';
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS coop_member_history_consistency_before_insert');
    }
};
