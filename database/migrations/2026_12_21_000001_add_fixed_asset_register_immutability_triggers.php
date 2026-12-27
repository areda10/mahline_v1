<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = [
        'accounting_fixed_asset_acquisitions' => ['fa_acq_immutable_upd', 'fa_acq_immutable_del'],
        'accounting_fixed_asset_depreciation_events' => ['fa_dep_immutable_upd', 'fa_dep_immutable_del'],
        'accounting_fixed_asset_impairment_events' => ['fa_imp_immutable_upd', 'fa_imp_immutable_del'],
        'accounting_fixed_asset_disposals' => ['fa_dis_immutable_upd', 'fa_dis_immutable_del'],
    ];

    public function up(): void
    {
        // MySQL is the production database. Model guards remain active on every
        // driver; these triggers close the direct-SQL/query-builder bypass.
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TABLES as $table => [$updateTrigger, $deleteTrigger]) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$updateTrigger}");
            DB::unprepared("DROP TRIGGER IF EXISTS {$deleteTrigger}");

            DB::unprepared("CREATE TRIGGER {$updateTrigger} BEFORE UPDATE ON {$table}
                FOR EACH ROW
                BEGIN
                    IF OLD.status = 'approved' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Approved fixed-asset register records are immutable';
                    END IF;

                    IF NEW.status NOT IN ('draft', 'approved') THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Invalid fixed-asset register status';
                    END IF;

                    IF OLD.status = 'draft' AND NEW.status = 'approved' THEN
                        IF NEW.created_by IS NULL
                            OR NEW.approved_by IS NULL
                            OR UPPER(NEW.created_by) = UPPER(NEW.approved_by)
                            OR NEW.approved_at IS NULL
                            OR NEW.approval_evidence IS NULL
                            OR CHAR_LENGTH(TRIM(NEW.approval_evidence)) = 0
                            OR NEW.created_by NOT REGEXP '^[0-7][0-9A-HJKMNP-TV-Z]{25}
                END");

            DB::unprepared("CREATE TRIGGER {$deleteTrigger} BEFORE DELETE ON {$table}
                FOR EACH ROW
                BEGIN
                    IF OLD.status = 'approved' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Approved fixed-asset register records are immutable';
                    END IF;
                END");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TABLES as [$updateTrigger, $deleteTrigger]) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$updateTrigger);
            DB::unprepared('DROP TRIGGER IF EXISTS '.$deleteTrigger);
        }
    }
};

                            OR NEW.approved_by NOT REGEXP '^[0-7][0-9A-HJKMNP-TV-Z]{25}
                END");

            DB::unprepared("CREATE TRIGGER {$deleteTrigger} BEFORE DELETE ON {$table}
                FOR EACH ROW
                BEGIN
                    IF OLD.status = 'approved' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Approved fixed-asset register records are immutable';
                    END IF;
                END");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TABLES as [$updateTrigger, $deleteTrigger]) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$updateTrigger);
            DB::unprepared('DROP TRIGGER IF EXISTS '.$deleteTrigger);
        }
    }
};
 THEN
                            SIGNAL SQLSTATE '45000'
                                SET MESSAGE_TEXT = 'Fixed-asset approval requires distinct valid maker and checker identities and evidence';
                        END IF;
                    END IF;
                END");

            DB::unprepared("CREATE TRIGGER {$deleteTrigger} BEFORE DELETE ON {$table}
                FOR EACH ROW
                BEGIN
                    IF OLD.status = 'approved' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Approved fixed-asset register records are immutable';
                    END IF;
                END");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TABLES as [$updateTrigger, $deleteTrigger]) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$updateTrigger);
            DB::unprepared('DROP TRIGGER IF EXISTS '.$deleteTrigger);
        }
    }
};
