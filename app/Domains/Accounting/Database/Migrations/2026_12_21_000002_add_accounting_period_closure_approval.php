<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_periods', function (Blueprint $table): void {
            $table->ulid('closure_requested_by')->nullable()->index();
            $table->timestamp('closure_requested_at')->nullable();
            $table->ulid('closure_approved_by')->nullable()->index();
            $table->timestamp('closure_approved_at')->nullable();
            $table->ulid('closure_rejected_by')->nullable()->index();
            $table->timestamp('closure_rejected_at')->nullable();
            $table->string('closure_rejection_reason', 500)->nullable();
            $table->json('closure_snapshot')->nullable();
            $table->char('closure_snapshot_sha256', 64)->nullable();
        });

        Schema::create('accounting_period_closure_events', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->ulid('accounting_period_id')->index();
            $table->string('event_type', 24);
            $table->ulid('actor_id')->nullable()->index();
            $table->string('note', 500)->nullable();
            $table->json('payload')->nullable();
            $table->char('snapshot_sha256', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['accounting_period_id', 'created_at'], 'accounting_period_closure_history_idx');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared("CREATE TRIGGER accounting_periods_closed_no_update BEFORE UPDATE ON accounting_periods FOR EACH ROW BEGIN IF OLD.status = 'closed' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Closed accounting periods are immutable'; END IF; END");
            DB::unprepared("CREATE TRIGGER accounting_periods_closed_no_delete BEFORE DELETE ON accounting_periods FOR EACH ROW BEGIN IF OLD.status = 'closed' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Closed accounting periods cannot be deleted'; END IF; END");
            DB::unprepared("CREATE TRIGGER accounting_period_closure_events_no_update BEFORE UPDATE ON accounting_period_closure_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting period closure events are append-only'");
            DB::unprepared("CREATE TRIGGER accounting_period_closure_events_no_delete BEFORE DELETE ON accounting_period_closure_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting period closure events are append-only'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS accounting_periods_closed_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS accounting_periods_closed_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS accounting_period_closure_events_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS accounting_period_closure_events_no_delete');
        }

        Schema::dropIfExists('accounting_period_closure_events');
        Schema::table('accounting_periods', function (Blueprint $table): void {
            $table->dropColumn([
                'closure_requested_by',
                'closure_requested_at',
                'closure_approved_by',
                'closure_approved_at',
                'closure_rejected_by',
                'closure_rejected_at',
                'closure_rejection_reason',
                'closure_snapshot',
                'closure_snapshot_sha256',
            ]);
        });
    }
};
