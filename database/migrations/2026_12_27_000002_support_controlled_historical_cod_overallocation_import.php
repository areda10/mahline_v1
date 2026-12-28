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

        // Replace the original guard so existing installations receive the
        // same controlled legacy-import behavior as fresh installations.
        DB::unprepared('DROP TRIGGER IF EXISTS fccra_insert_guard_v2');
        DB::unprepared('DROP TRIGGER IF EXISTS fccra_insert_guard_v3');

        DB::unprepared(<<<'SQL'
CREATE TRIGGER fccra_insert_guard_v3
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
    DECLARE v_cooperative_order_id CHAR(26);
    DECLARE v_already_allocated DECIMAL(14,2) DEFAULT 0.00;
    DECLARE v_historical_import BOOLEAN DEFAULT FALSE;

    SELECT status, carrier_id, period_start, period_end
    INTO v_status, v_carrier_id, v_period_start, v_period_end
    FROM finance_carrier_cod_remittances
    WHERE id = NEW.remittance_id
    FOR UPDATE;

    SELECT carrier_id, status, delivered_at, cod_collected_amount, cooperative_order_id
    INTO v_mission_carrier_id, v_mission_status, v_delivered_at, v_collected, v_cooperative_order_id
    FROM delivery_missions
    WHERE id = NEW.delivery_mission_id
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'pending'
        OR NEW.amount <= 0
        OR v_mission_carrier_id IS NULL
        OR v_mission_carrier_id <> v_carrier_id
        OR v_mission_status <> 'delivered'
        OR v_delivered_at IS NULL
        OR DATE(v_delivered_at) < v_period_start
        OR DATE(v_delivered_at) > v_period_end
        OR v_collected IS NULL
        OR NOT EXISTS (
            SELECT 1
            FROM finance_cod_receipt_allocations AS receipt_allocations
            INNER JOIN finance_cod_receipts AS receipts
                ON receipts.id = receipt_allocations.receipt_id
            WHERE receipts.cooperative_order_id = v_cooperative_order_id
                AND receipt_allocations.cooperative_order_id = v_cooperative_order_id
                AND receipts.receipt_type = 'partial'
                AND receipts.amount = v_collected
                AND receipt_allocations.amount = v_collected
        ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'COD allocation must target an outstanding eligible mission on a pending remittance.';
    END IF;

    SET v_historical_import =
        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(NEW.snapshot, '$.historical_over_allocation')) = 'true', FALSE)
        AND COALESCE(@mahline_allow_historical_cod_overallocation, 0) = 1;

    INSERT INTO finance_carrier_cod_mission_remittance_totals
        (delivery_mission_id, allocated_amount, created_at, updated_at)
    VALUES (NEW.delivery_mission_id, 0.00, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ON DUPLICATE KEY UPDATE delivery_mission_id = VALUES(delivery_mission_id);

    SELECT allocated_amount
    INTO v_already_allocated
    FROM finance_carrier_cod_mission_remittance_totals
    WHERE delivery_mission_id = NEW.delivery_mission_id
    FOR UPDATE;

    IF v_already_allocated + NEW.amount > v_collected
        AND NOT v_historical_import THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'COD mission allocations exceed the amount collected by the carrier.';
    END IF;

    UPDATE finance_carrier_cod_mission_remittance_totals
    SET allocated_amount = allocated_amount + NEW.amount,
        updated_at = CURRENT_TIMESTAMP
    WHERE delivery_mission_id = NEW.delivery_mission_id;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS fccra_insert_guard_v3');

        DB::unprepared(<<<'SQL'
CREATE TRIGGER fccra_insert_guard_v2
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
    DECLARE v_cooperative_order_id CHAR(26);
    DECLARE v_already_allocated DECIMAL(14,2) DEFAULT 0.00;

    SELECT status, carrier_id, period_start, period_end
    INTO v_status, v_carrier_id, v_period_start, v_period_end
    FROM finance_carrier_cod_remittances
    WHERE id = NEW.remittance_id
    FOR UPDATE;

    SELECT carrier_id, status, delivered_at, cod_collected_amount, cooperative_order_id
    INTO v_mission_carrier_id, v_mission_status, v_delivered_at, v_collected, v_cooperative_order_id
    FROM delivery_missions
    WHERE id = NEW.delivery_mission_id
    FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'pending'
        OR NEW.amount <= 0
        OR v_mission_carrier_id IS NULL
        OR v_mission_carrier_id <> v_carrier_id
        OR v_mission_status <> 'delivered'
        OR v_delivered_at IS NULL
        OR DATE(v_delivered_at) < v_period_start
        OR DATE(v_delivered_at) > v_period_end
        OR v_collected IS NULL
        OR NOT EXISTS (
            SELECT 1
            FROM finance_cod_receipt_allocations AS receipt_allocations
            INNER JOIN finance_cod_receipts AS receipts
                ON receipts.id = receipt_allocations.receipt_id
            WHERE receipts.cooperative_order_id = v_cooperative_order_id
                AND receipt_allocations.cooperative_order_id = v_cooperative_order_id
                AND receipts.receipt_type = 'partial'
                AND receipts.amount = v_collected
                AND receipt_allocations.amount = v_collected
        ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'COD allocation must target an outstanding eligible mission on a pending remittance.';
    END IF;

    INSERT INTO finance_carrier_cod_mission_remittance_totals
        (delivery_mission_id, allocated_amount, created_at, updated_at)
    VALUES (NEW.delivery_mission_id, 0.00, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ON DUPLICATE KEY UPDATE delivery_mission_id = VALUES(delivery_mission_id);

    SELECT allocated_amount
    INTO v_already_allocated
    FROM finance_carrier_cod_mission_remittance_totals
    WHERE delivery_mission_id = NEW.delivery_mission_id
    FOR UPDATE;

    IF v_already_allocated + NEW.amount > v_collected THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'COD mission allocations exceed the amount collected by the carrier.';
    END IF;

    UPDATE finance_carrier_cod_mission_remittance_totals
    SET allocated_amount = allocated_amount + NEW.amount,
        updated_at = CURRENT_TIMESTAMP
    WHERE delivery_mission_id = NEW.delivery_mission_id;
END
SQL);
    }
};
