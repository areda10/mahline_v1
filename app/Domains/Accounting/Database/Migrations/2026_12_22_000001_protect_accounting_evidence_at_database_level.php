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

        DB::unprepared("CREATE TRIGGER accounting_support_docs_no_update BEFORE UPDATE ON accounting_supporting_documents FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting supporting documents are immutable'");
        DB::unprepared("CREATE TRIGGER accounting_support_docs_no_delete BEFORE DELETE ON accounting_supporting_documents FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting supporting documents are append-only'");
        DB::unprepared("CREATE TRIGGER media_accounting_evidence_no_update BEFORE UPDATE ON media FOR EACH ROW BEGIN IF OLD.category = 'accounting_evidence' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting evidence media are immutable'; END IF; END");
        DB::unprepared("CREATE TRIGGER media_accounting_evidence_no_delete BEFORE DELETE ON media FOR EACH ROW BEGIN IF OLD.category = 'accounting_evidence' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting evidence media cannot be deleted'; END IF; END");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS accounting_support_docs_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_support_docs_no_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS media_accounting_evidence_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS media_accounting_evidence_no_delete');
    }
};
