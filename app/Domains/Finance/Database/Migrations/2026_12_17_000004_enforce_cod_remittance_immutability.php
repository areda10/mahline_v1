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

        $triggers = [
            'fccr_immutable_before_update' => <<<'SQL'
                CREATE TRIGGER fccr_immutable_before_update
                BEFORE UPDATE ON finance_carrier_cod_remittances
                FOR EACH ROW
                BEGIN
                    IF OLD.status = 'confirmed' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Confirmed carrier COD remittances are immutable.';
                    END IF;
                END
            SQL,
            'fccr_immutable_before_delete' => <<<'SQL'
                CREATE TRIGGER fccr_immutable_before_delete
                BEFORE DELETE ON finance_carrier_cod_remittances
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Carrier COD remittances cannot be deleted.';
                END
            SQL,
            'fccra_immutable_before_update' => <<<'SQL'
                CREATE TRIGGER fccra_immutable_before_update
                BEFORE UPDATE ON finance_carrier_cod_remittance_allocations
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Carrier COD remittance allocations are immutable.';
                END
            SQL,
            'fccra_immutable_before_delete' => <<<'SQL'
                CREATE TRIGGER fccra_immutable_before_delete
                BEFORE DELETE ON finance_carrier_cod_remittance_allocations
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Carrier COD remittance allocations cannot be deleted.';
                END
            SQL,
            'fccre_immutable_before_update' => <<<'SQL'
                CREATE TRIGGER fccre_immutable_before_update
                BEFORE UPDATE ON finance_carrier_cod_remittance_events
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Carrier COD remittance events are immutable.';
                END
            SQL,
            'fccre_immutable_before_delete' => <<<'SQL'
                CREATE TRIGGER fccre_immutable_before_delete
                BEFORE DELETE ON finance_carrier_cod_remittance_events
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Carrier COD remittance events cannot be deleted.';
                END
            SQL,
        ];

        foreach ($triggers as $name => $statement) {
            $exists = DB::table('information_schema.TRIGGERS')
                ->where('TRIGGER_SCHEMA', DB::getDatabaseName())
                ->where('TRIGGER_NAME', $name)
                ->exists();

            if (! $exists) {
                DB::unprepared($statement);
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ([
            'fccre_immutable_before_delete',
            'fccre_immutable_before_update',
            'fccra_immutable_before_delete',
            'fccra_immutable_before_update',
            'fccr_immutable_before_delete',
            'fccr_immutable_before_update',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }
};
