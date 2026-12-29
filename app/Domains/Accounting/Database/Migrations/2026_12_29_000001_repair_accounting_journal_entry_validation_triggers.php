<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Repair only the two entry-level guards missing from some imported databases.
        // MySQL DDL is not transactional; DROP + CREATE also makes a retry deterministic.
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_prevent_posted_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_validate_update');

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_entries_prevent_posted_insert
BEFORE INSERT ON accounting_journal_entries
FOR EACH ROW
BEGIN
    IF NEW.status NOT IN ('draft', 'posted') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid journal entry status';
    END IF;

    IF NEW.status = 'posted' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal entries must be created as draft and posted after line validation';
    END IF;

    IF NEW.total_debit < 0 OR NEW.total_credit < 0 OR NEW.total_debit <> NEW.total_credit THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal entry totals must be non-negative and balanced';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_entries_validate_update
BEFORE UPDATE ON accounting_journal_entries
FOR EACH ROW
BEGIN
    IF NEW.status NOT IN ('draft', 'posted') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid journal entry status';
    END IF;

    IF NEW.total_debit < 0 OR NEW.total_credit < 0 OR NEW.total_debit <> NEW.total_credit THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal entry totals must be non-negative and balanced';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        // Intentionally irreversible: these guards repair a production schema gap.
        // Removing them on rollback would silently weaken journal-entry integrity.
    }
};
