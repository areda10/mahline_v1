<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    private const TABLES = [
        'accounting_fixed_asset_acquisitions',
        'accounting_fixed_asset_depreciation_events',
        'accounting_fixed_asset_impairment_events',
        'accounting_fixed_asset_disposals',
    ];

    public function up(): void
    {
        // MySQL is the production database. Model guards remain active on every
        // driver; these triggers close the direct-SQL/query-builder bypass.
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::TABLES as $table) {
            $updateTrigger = $table.'_approved_immutable_update';
            $deleteTrigger = $table.'_approved_immutable_delete';

            DB::unprepared("CREATE TRIGGER {$updateTrigger} BEFORE UPDATE ON {$table}
                FOR EACH ROW
                BEGIN
                    IF OLD.status = 'approved' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Approved fixed-asset register records are immutable';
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

        foreach (self::TABLES as $table) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$table.'_approved_immutable_update');
            DB::unprepared('DROP TRIGGER IF EXISTS '.$table.'_approved_immutable_delete');
        }
    }
};
