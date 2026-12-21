<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_periods_validate_status_transition
BEFORE UPDATE ON accounting_periods
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        IF OLD.status = 'open' AND NEW.status = 'closure_pending' THEN
            IF NEW.closure_requested_by IS NULL
                OR NEW.closure_requested_at IS NULL
                OR NEW.closure_note IS NULL
                OR CHAR_LENGTH(TRIM(NEW.closure_note)) < 5 THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting period closure request metadata is required';
            END IF;
        ELSEIF OLD.status = 'closure_pending' AND NEW.status = 'open' THEN
            IF NEW.closure_rejected_by IS NULL
                OR NEW.closure_rejected_at IS NULL
                OR NEW.closure_rejection_reason IS NULL
                OR CHAR_LENGTH(TRIM(NEW.closure_rejection_reason)) < 5
                OR NEW.closure_rejected_by = NEW.closure_requested_by THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting period reopening requires a distinct rejection';
            END IF;
        ELSEIF OLD.status = 'closure_pending' AND NEW.status = 'closed' THEN
            IF NEW.closure_requested_by IS NULL
                OR NEW.closure_requested_at IS NULL
                OR NEW.closure_approved_by IS NULL
                OR NEW.closure_approved_at IS NULL
                OR NEW.closed_by IS NULL
                OR NEW.closed_at IS NULL
                OR NEW.closure_snapshot IS NULL
                OR NEW.closure_snapshot_sha256 IS NULL
                OR NEW.closure_snapshot_sha256 NOT REGEXP '^[a-f0-9]{64}$'
                OR NEW.closure_requested_by = NEW.closure_approved_by
                OR NEW.closed_by <> NEW.closure_approved_by THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting period closure requires an approved request and integrity snapshot';
            END IF;
        ELSE
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid accounting period status transition';
        END IF;
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS accounting_periods_validate_status_transition');
        }
    }
};
