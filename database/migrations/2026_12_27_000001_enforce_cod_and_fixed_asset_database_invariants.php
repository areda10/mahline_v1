<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FIXED_ASSET_TABLES = [
        'accounting_fixed_asset_acquisitions' => 'fa_acq',
        'accounting_fixed_asset_depreciation_events' => 'fa_dep',
        'accounting_fixed_asset_impairment_events' => 'fa_imp',
        'accounting_fixed_asset_disposals' => 'fa_dis',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // A separate, locked accumulator avoids querying the allocation table
        // from its own INSERT trigger and serializes allocations across remittances.
        if (! Schema::hasTable('finance_carrier_cod_mission_remittance_totals')) {
            Schema::create('finance_carrier_cod_mission_remittance_totals', function (Blueprint $table): void {
                $table->ulid('delivery_mission_id')->primary();
                $table->decimal('allocated_amount', 14, 2)->default(0);
                $table->timestamps();
                $table->foreign('delivery_mission_id', 'fccr_mission_totals_mission_fk')
                    ->references('id')
                    ->on('delivery_missions')
                    ->restrictOnDelete();
            });
        }

        DB::statement(<<<'SQL'
INSERT INTO finance_carrier_cod_mission_remittance_totals
    (delivery_mission_id, allocated_amount, created_at, updated_at)
SELECT delivery_mission_id, SUM(amount), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM finance_carrier_cod_remittance_allocations
GROUP BY delivery_mission_id
ON DUPLICATE KEY UPDATE
    allocated_amount = VALUES(allocated_amount),
    updated_at = CURRENT_TIMESTAMP
SQL);

        $this->createTrigger('fccra_insert_guard_v2', <<<'SQL'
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

        $this->createTrigger('fccr_confirmation_guard_v2', <<<'SQL'
CREATE TRIGGER fccr_confirmation_guard_v2
BEFORE UPDATE ON finance_carrier_cod_remittances
FOR EACH ROW
BEGIN
    DECLARE v_allocated DECIMAL(14,2) DEFAULT 0.00;

    IF NEW.status <> OLD.status
        AND NOT (OLD.status = 'pending' AND NEW.status = 'confirmed') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Invalid carrier COD remittance status transition.';
    END IF;

    IF OLD.status = 'pending' AND NEW.status = 'confirmed' THEN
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
                SET MESSAGE_TEXT = 'COD remittance confirmation totals or metadata are inconsistent.';
        END IF;
    END IF;
END
SQL);

        foreach (self::FIXED_ASSET_TABLES as $table => $prefix) {
            $insertTrigger = $prefix.'_draft_insert_guard_v2';
            $updateTrigger = $prefix.'_maker_checker_update_guard_v2';

            $this->createTrigger($insertTrigger, "CREATE TRIGGER {$insertTrigger}
BEFORE INSERT ON {$table}
FOR EACH ROW
BEGIN
    IF NEW.status <> 'draft'
        OR NEW.created_by IS NULL
        OR UPPER(NEW.created_by) NOT REGEXP '^[0-7][0-9A-HJKMNP-TV-Z]{25}$' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Fixed-asset records must be created as drafts with a valid maker identity';
    END IF;
END");

            $this->createTrigger($updateTrigger, "CREATE TRIGGER {$updateTrigger}
BEFORE UPDATE ON {$table}
FOR EACH ROW
BEGIN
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
            OR UPPER(NEW.created_by) NOT REGEXP '^[0-7][0-9A-HJKMNP-TV-Z]{25}$'
            OR UPPER(NEW.approved_by) NOT REGEXP '^[0-7][0-9A-HJKMNP-TV-Z]{25}$' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Fixed-asset approval requires distinct valid maker and checker identities and evidence';
        END IF;
    END IF;
END");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ([
            'fccra_insert_guard_v2',
            'fccr_confirmation_guard_v2',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }

        foreach (self::FIXED_ASSET_TABLES as $prefix) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$prefix.'_draft_insert_guard_v2');
            DB::unprepared('DROP TRIGGER IF EXISTS '.$prefix.'_maker_checker_update_guard_v2');
        }

        Schema::dropIfExists('finance_carrier_cod_mission_remittance_totals');
    }

    private function createTrigger(string $name, string $statement): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
        DB::unprepared($statement);
    }
};
