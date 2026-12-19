<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $triggers = [
        'accounting_chart_versions_validate_published_insert',
        'accounting_chart_versions_prevent_published_update',
        'accounting_chart_versions_prevent_published_delete',
        'accounting_chart_accounts_prevent_published_insert',
        'accounting_chart_accounts_prevent_published_update',
        'accounting_chart_accounts_prevent_published_delete',
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach ($this->triggers as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_versions_validate_published_insert
BEFORE INSERT ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF NEW.status = 'published' AND (
        NEW.accounting_model NOT IN ('normal', 'simplified')
        OR NEW.validated_by IS NULL OR TRIM(NEW.validated_by) = ''
        OR NEW.validated_at IS NULL
        OR NEW.source_sha256 IS NULL
        OR NEW.source_sha256 NOT REGEXP '^[A-Fa-f0-9]{64}BEFORE UPDATE ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF OLD.status = 'published' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published accounting chart versions are immutable; create a new version';
    END IF;

    IF NEW.status = 'published' AND (
        NEW.accounting_model NOT IN ('normal', 'simplified')
        OR NEW.validated_by IS NULL OR TRIM(NEW.validated_by) = ''
        OR NEW.validated_at IS NULL
        OR NEW.source_sha256 IS NULL
        OR NEW.source_sha256 NOT REGEXP '^[A-Fa-f0-9]{64}
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_versions_prevent_published_delete
BEFORE DELETE ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF OLD.status = 'published' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published accounting chart versions cannot be deleted';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_insert
BEFORE INSERT ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot add accounts to a published accounting chart version';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_update
BEFORE UPDATE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) OR EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version are immutable';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_delete
BEFORE DELETE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version cannot be deleted';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (array_reverse($this->triggers) as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
    }
};

        OR (NEW.effective_from IS NOT NULL AND NEW.effective_until IS NOT NULL AND NEW.effective_from > NEW.effective_until)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting chart cannot be published without complete validation metadata and valid effective dates';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_versions_prevent_published_update
BEFORE UPDATE ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF OLD.status = 'published' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published accounting chart versions are immutable; create a new version';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_versions_prevent_published_delete
BEFORE DELETE ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF OLD.status = 'published' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published accounting chart versions cannot be deleted';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_insert
BEFORE INSERT ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot add accounts to a published accounting chart version';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_update
BEFORE UPDATE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) OR EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version are immutable';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_delete
BEFORE DELETE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version cannot be deleted';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (array_reverse($this->triggers) as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
    }
};

        OR (NEW.effective_from IS NOT NULL AND NEW.effective_until IS NOT NULL AND NEW.effective_from > NEW.effective_until)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting chart cannot be published without complete validation metadata and valid effective dates';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_versions_prevent_published_delete
BEFORE DELETE ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF OLD.status = 'published' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published accounting chart versions cannot be deleted';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_insert
BEFORE INSERT ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot add accounts to a published accounting chart version';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_update
BEFORE UPDATE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) OR EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version are immutable';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_delete
BEFORE DELETE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version cannot be deleted';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (array_reverse($this->triggers) as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
    }
};

        OR (NEW.effective_from IS NOT NULL AND NEW.effective_until IS NOT NULL AND NEW.effective_from > NEW.effective_until)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting chart cannot be published without complete validation metadata and valid effective dates';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_versions_prevent_published_update
BEFORE UPDATE ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF OLD.status = 'published' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published accounting chart versions are immutable; create a new version';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_versions_prevent_published_delete
BEFORE DELETE ON accounting_chart_versions
FOR EACH ROW
BEGIN
    IF OLD.status = 'published' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published accounting chart versions cannot be deleted';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_insert
BEFORE INSERT ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot add accounts to a published accounting chart version';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_update
BEFORE UPDATE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) OR EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = NEW.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version are immutable';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_chart_accounts_prevent_published_delete
BEFORE DELETE ON accounting_chart_accounts
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM accounting_chart_versions
        WHERE id = OLD.chart_version_id AND status = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts in a published accounting chart version cannot be deleted';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (array_reverse($this->triggers) as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
    }
};
