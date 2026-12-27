<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // MySQL DDL is not transactional: a failed migration can leave earlier
        // triggers behind. Drop them first so rerunning this migration is safe.
        foreach ([
            'accounting_journal_lines_prevent_posted_delete',
            'accounting_journal_lines_prevent_posted_update',
            'accounting_journal_lines_prevent_posted_insert',
            'accounting_journal_entries_validate_update',
            'accounting_journal_entries_prevent_posted_insert',
            'accounting_journal_entries_prevent_posted_delete',
            'accounting_journal_entries_prevent_posted_update',
        ] as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }

        Schema::table('accounting_journal_lines', function (Blueprint $table): void {
            $table->dropForeign(['journal_entry_id']);
            $table->foreign('journal_entry_id')
                ->references('id')
                ->on('accounting_journal_entries')
                ->restrictOnDelete();
        });

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_entries_prevent_posted_update
BEFORE UPDATE ON accounting_journal_entries
FOR EACH ROW
BEGIN
    DECLARE v_line_count BIGINT DEFAULT 0;
    DECLARE v_debit DECIMAL(16,2) DEFAULT 0.00;
    DECLARE v_credit DECIMAL(16,2) DEFAULT 0.00;

    IF OLD.status = 'posted' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted journal entries are immutable';
    END IF;

    IF NEW.status = 'posted' AND OLD.status <> 'posted' THEN
        SELECT COUNT(*), COALESCE(SUM(debit), 0), COALESCE(SUM(credit), 0)
        INTO v_line_count, v_debit, v_credit
        FROM accounting_journal_lines
        WHERE journal_entry_id = NEW.id;

        IF v_line_count < 2 OR v_debit <= 0 OR v_debit <> v_credit
            OR v_debit <> NEW.total_debit OR v_credit <> NEW.total_credit THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal entry must be balanced before posting';
        END IF;
    END IF;
END
SQL);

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

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_entries_prevent_posted_delete
BEFORE DELETE ON accounting_journal_entries
FOR EACH ROW
BEGIN
    IF OLD.status = 'posted' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted journal entries cannot be deleted';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_lines_prevent_posted_insert
BEFORE INSERT ON accounting_journal_lines
FOR EACH ROW
BEGIN
    IF NEW.debit < 0 OR NEW.credit < 0 OR (NEW.debit > 0 AND NEW.credit > 0)
        OR (NEW.debit = 0 AND NEW.credit = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal line must have one positive debit or credit';
    END IF;

    IF EXISTS (SELECT 1 FROM accounting_journal_entries WHERE id = NEW.journal_entry_id AND status = 'posted') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot add lines to a posted journal entry';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_lines_prevent_posted_update
BEFORE UPDATE ON accounting_journal_lines
FOR EACH ROW
BEGIN
    IF NEW.debit < 0 OR NEW.credit < 0 OR (NEW.debit > 0 AND NEW.credit > 0)
        OR (NEW.debit = 0 AND NEW.credit = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal line must have one positive debit or credit';
    END IF;

    IF EXISTS (SELECT 1 FROM accounting_journal_entries WHERE id = OLD.journal_entry_id AND status = 'posted')
        OR EXISTS (SELECT 1 FROM accounting_journal_entries WHERE id = NEW.journal_entry_id AND status = 'posted') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted journal entry lines are immutable';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_journal_lines_prevent_posted_delete
BEFORE DELETE ON accounting_journal_lines
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM accounting_journal_entries WHERE id = OLD.journal_entry_id AND status = 'posted') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted journal entry lines cannot be deleted';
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
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_validate_update');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_prevent_posted_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_prevent_posted_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_journal_entries_prevent_posted_update');

        // Restore the original migration's ON DELETE CASCADE behavior on rollback.
        Schema::table('accounting_journal_lines', function (Blueprint $table): void {
            $table->dropForeign(['journal_entry_id']);
            $table->foreign('journal_entry_id')
                ->references('id')
                ->on('accounting_journal_entries')
                ->cascadeOnDelete();
        });
    }
};
