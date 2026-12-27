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

        $triggers = [
            'fccr_immutable_before_update' => <<<'SQL'
                CREATE TRIGGER fccr_immutable_before_update
                BEFORE UPDATE ON finance_carrier_cod_remittances
                FOR EACH ROW
                BEGIN
                    DECLARE v_allocated DECIMAL(14,2) DEFAULT 0.00;

                    IF OLD.status = 'confirmed' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Confirmed carrier COD remittances are immutable.';
                    END IF;

                    IF NEW.status <> OLD.status
                        AND NOT (OLD.status = 'pending' AND NEW.status = 'confirmed') THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Invalid carrier COD remittance status transition.';
                    END IF;

                    IF NEW.status = 'confirmed' THEN
                        SELECT COALESCE(SUM(amount), 0.00)
                        INTO v_allocated
                        FROM finance_carrier_cod_remittance_allocations
                        WHERE remittance_id = OLD.id;

                        IF NEW.received_amount IS NULL OR NEW.received_amount <= 0
                            OR NEW.confirmed_at IS NULL OR NEW.confirmed_by_user_id IS NULL
                            OR NEW.unapplied_amount < 0
                            OR v_allocated > NEW.received_amount
                            OR NEW.unapplied_amount <> NEW.received_amount - v_allocated THEN
                            SIGNAL SQLSTATE '45000'
                                SET MESSAGE_TEXT = 'Carrier COD remittance confirmation totals or metadata are inconsistent.';
                        END IF;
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
            'fccra_validate_before_insert' => <<<'SQL'
                CREATE TRIGGER fccra_validate_before_insert
                BEFORE INSERT ON finance_carrier_cod_remittance_allocations
                FOR EACH ROW
                BEGIN
                    DECLARE v_status VARCHAR(20);
                    DECLARE v_carrier_id CHAR(26);
                    DECLARE v_period_start DATE;
                    DECLARE v_period_end DATE;
                    DECLARE v_mission_carrier_id CHAR(26);
                    DECLARE v_mission_status VARCHAR(30);
                    DECLARE v_delivered_at TIMESTAMP;
                    DECLARE v_collected DECIMAL(14,2);
                    DECLARE v_already_allocated DECIMAL(14,2) DEFAULT 0.00;

                    SELECT status, carrier_id, period_start, period_end
                    INTO v_status, v_carrier_id, v_period_start, v_period_end
                    FROM finance_carrier_cod_remittances
                    WHERE id = NEW.remittance_id
                    FOR UPDATE;

                    IF v_status IS NULL OR v_status <> 'pending' THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Allocations may only be added to pending carrier COD remittances.';
                    END IF;

                    SELECT carrier_id, status, delivered_at, cod_collected_amount
                    INTO v_mission_carrier_id, v_mission_status, v_delivered_at, v_collected
                    FROM delivery_missions
                    WHERE id = NEW.delivery_mission_id
                    FOR UPDATE;

                    SELECT COALESCE(SUM(amount), 0.00)
                    INTO v_already_allocated
                    FROM finance_carrier_cod_remittance_allocations
                    WHERE delivery_mission_id = NEW.delivery_mission_id;

                    IF NEW.amount <= 0
                        OR v_mission_carrier_id IS NULL
                        OR v_mission_carrier_id <> v_carrier_id
                        OR v_mission_status <> 'delivered'
                        OR v_delivered_at IS NULL
                        OR DATE(v_delivered_at) < v_period_start
                        OR DATE(v_delivered_at) > v_period_end
                        OR v_collected IS NULL
                        OR v_already_allocated + NEW.amount > v_collected THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Carrier COD allocation does not match an eligible outstanding delivered mission.';
                    END IF;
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
            'fccra_validate_before_insert',
            'fccra_immutable_before_delete',
            'fccra_immutable_before_update',
            'fccr_immutable_before_delete',
            'fccr_immutable_before_update',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }
};
