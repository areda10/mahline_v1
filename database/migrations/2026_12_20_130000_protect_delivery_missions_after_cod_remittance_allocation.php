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

        // MySQL DDL is not transactional; remove a trigger left by a partial run.
        DB::unprepared('DROP TRIGGER IF EXISTS delivery_missions_cod_remittance_immutable');

        DB::unprepared(<<<'SQL'
CREATE TRIGGER delivery_missions_cod_remittance_immutable
BEFORE UPDATE ON delivery_missions
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM finance_carrier_cod_remittance_allocations
        WHERE delivery_mission_id = OLD.id
    ) AND (
        NOT (OLD.carrier_id <=> NEW.carrier_id)
        OR NOT (OLD.cooperative_order_id <=> NEW.cooperative_order_id)
        OR NOT (OLD.status <=> NEW.status)
        OR NOT (OLD.cod_expected_amount <=> NEW.cod_expected_amount)
        OR NOT (OLD.cod_collected_amount <=> NEW.cod_collected_amount)
        OR NOT (OLD.picked_at <=> NEW.picked_at)
        OR NOT (OLD.delivered_at <=> NEW.delivered_at)
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Delivery mission with COD remittance allocation is immutable';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS delivery_missions_cod_remittance_immutable');
    }
};
