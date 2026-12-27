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

        DB::unprepared('DROP TRIGGER IF EXISTS accounting_pcsc_etic_disclosures_no_approved_update');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_pcsc_etic_disclosures_no_approved_delete');

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_pcsc_etic_disclosures_no_approved_update
BEFORE UPDATE ON accounting_pcsc_etic_disclosures
FOR EACH ROW
BEGIN
    IF OLD.status = 'approved' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Approved ETIC disclosures are immutable';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER accounting_pcsc_etic_disclosures_no_approved_delete
BEFORE DELETE ON accounting_pcsc_etic_disclosures
FOR EACH ROW
BEGIN
    IF OLD.status = 'approved' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Approved ETIC disclosures are append-only';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS accounting_pcsc_etic_disclosures_no_approved_update');
        DB::unprepared('DROP TRIGGER IF EXISTS accounting_pcsc_etic_disclosures_no_approved_delete');
    }
};
