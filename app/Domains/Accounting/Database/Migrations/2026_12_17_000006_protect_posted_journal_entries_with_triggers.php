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

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_entries_prevent_posted_update
BEFORE UPDATE ON accounting_journal_entries
FOR EACH ROW
BEGIN
    IF OLD.status = 'posted' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Posted journal entries are immutable.';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_entries_prevent_posted_delete
BEFORE DELETE ON accounting_journal_entries
FOR EACH ROW
BEGIN
    IF OLD.status = 'posted' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Posted journal entries cannot be deleted.';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_lines_prevent_posted_insert
BEFORE INSERT ON accounting_journal_lines
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM accounting_journal_entries
        WHERE id = NEW.journal_entry_id
          AND status = 'posted'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cannot add lines to a posted journal entry.';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_lines_prevent_posted_update
BEFORE UPDATE ON accounting_journal_lines
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM accounting_journal_entries
        WHERE id = OLD.journal_entry_id
          AND status = 'posted'
    ) OR EXISTS (
        SELECT 1
        FROM accounting_journal_entries
        WHERE id = NEW.journal_entry_id
          AND status = 'posted'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lines belonging to posted journal entries are immutable.';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_lines_prevent_posted_delete
BEFORE DELETE ON accounting_journal_lines
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM accounting_journal_entries
        WHERE id = OLD.journal_entry_id
          AND status = 'posted'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lines belonging to posted journal entries cannot be deleted.';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_lines_prevent_posted_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_lines_prevent_posted_update');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_lines_prevent_posted_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_prevent_posted_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_prevent_posted_update');
    }
};
