<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Finance;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Finance\Models\CarrierCodRemittance;
use App\Domains\Finance\Services\CarrierCodOutstandingBalanceService;
use App\Domains\Finance\Services\CarrierCodRemittanceService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CarrierCodRemittanceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cod_outstanding_balance_reconciles_confirmed_allocations_and_keeps_excess_separate(): void
    {
        [$carrierA, $userA] = $this->carrierWithUser();

        $this->deliveredMission($carrierA, '60.00', now()->subDays(2));
        $this->deliveredMission($carrierA, '40.00', now()->subDay());

        $firstRemittance = $this->declare($carrierA, $userA, '50.00');
        app(CarrierCodRemittanceService::class)->confirm(
            (string) $firstRemittance->getKey(),
            (string) $userA->getKey(),
            '50.00',
        );

        $secondRemittance = $this->declare($carrierA, $userA, '70.00');
        $pendingBalance = app(CarrierCodOutstandingBalanceService::class)->forCarrier((string) $carrierA->getKey());
        $this->assertSame('50.00', $pendingBalance['outstanding_total']);

        app(CarrierCodRemittanceService::class)->confirm(
            (string) $secondRemittance->getKey(),
            (string) $userA->getKey(),
            '70.00',
        );

        $balances = app(CarrierCodOutstandingBalanceService::class);
        $balanceA = $balances->forCarrier((string) $carrierA->getKey());
        $unknownCarrierBalance = $balances->forCarrier((string) Str::ulid());

        $this->assertSame('100.00', $balanceA['collected_total']);
        $this->assertSame('100.00', $balanceA['remitted_total']);
        $this->assertSame('0.00', $balanceA['outstanding_total']);
        $this->assertSame('20.00', $balanceA['unapplied_total']);

        $this->assertSame('0.00', $unknownCarrierBalance['collected_total']);
        $this->assertSame('0.00', $unknownCarrierBalance['remitted_total']);
        $this->assertSame('0.00', $unknownCarrierBalance['outstanding_total']);
        $this->assertSame('0.00', $unknownCarrierBalance['over_remitted_total']);
        $this->assertSame('0.00', $unknownCarrierBalance['unapplied_total']);
    }

    public function test_outstanding_balance_excludes_receipts_whose_header_references_another_order(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $this->deliveredMission(
            $carrier,
            '30.00',
            now()->subDay(),
            receiptCooperativeOrderId: (string) Str::ulid(),
        );

        $balance = app(CarrierCodOutstandingBalanceService::class)
            ->forCarrier((string) $carrier->getKey());

        $this->assertSame('0.00', $balance['collected_total']);
        $this->assertSame('0.00', $balance['remitted_total']);
        $this->assertSame('0.00', $balance['outstanding_total']);
    }

    public function test_balance_exposes_historical_over_allocation_instead_of_hiding_it(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '30.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '30.00');
        // Simule une anomalie historique préexistante avant confirmation :
        // l'affectation est insérée une seule fois, puis la remise passe à confirmed.
        // On ne doit pas appeler confirm(), qui créerait déjà l'affectation FIFO normale.
        // This fixture represents a controlled legacy-data import. The database
        // trigger accepts the historical marker only while this connection-scoped
        // import flag is explicitly enabled; ordinary application inserts remain blocked.
        DB::statement('SET @mahline_allow_historical_cod_overallocation = 1');

        try {
            DB::table('finance_carrier_cod_remittance_allocations')->insert([
                'id' => (string) Str::ulid(),
                'remittance_id' => $remittance->getKey(),
                'delivery_mission_id' => $mission->getKey(),
                'amount' => '35.00',
                'snapshot' => json_encode([
                    'delivery_mission_id' => $mission->getKey(),
                    'historical_over_allocation' => true,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            DB::statement('SET @mahline_allow_historical_cod_overallocation = NULL');
        }

        // La transition pending -> confirmed reste autorisée par le trigger.
        DB::table('finance_carrier_cod_remittances')
            ->where('id', $remittance->getKey())
            ->update([
                'status' => 'confirmed',
                'received_amount' => '35.00',
                'unapplied_amount' => '0.00',
                'confirmed_at' => now(),
                'confirmed_by_user_id' => $user->getKey(),
                'updated_at' => now(),
            ]);

        $balance = app(CarrierCodOutstandingBalanceService::class)
            ->forCarrier((string) $carrier->getKey());

        $this->assertSame('30.00', $balance['collected_total']);
        $this->assertSame('35.00', $balance['remitted_total']);
        $this->assertSame('0.00', $balance['outstanding_total']);
        $this->assertSame('5.00', $balance['over_remitted_total']);
    }

    public function test_historical_overallocation_marker_is_rejected_without_import_session_flag(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '30.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '30.00');

        $this->expectException(QueryException::class);

        DB::table('finance_carrier_cod_remittance_allocations')->insert([
            'id' => (string) Str::ulid(),
            'remittance_id' => $remittance->getKey(),
            'delivery_mission_id' => $mission->getKey(),
            'amount' => '35.00',
            'snapshot' => json_encode([
                'delivery_mission_id' => $mission->getKey(),
                'historical_over_allocation' => true,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_several_partial_remittances_never_allocate_more_than_one_missions_collected_cod(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '60.00', now()->subDay());
        $service = app(CarrierCodRemittanceService::class);

        $first = $this->declare($carrier, $user, '25.00');
        $service->confirm((string) $first->getKey(), (string) $user->getKey(), '25.00');

        $middleBalance = app(CarrierCodOutstandingBalanceService::class)->forCarrier((string) $carrier->getKey());
        $this->assertSame('60.00', $middleBalance['collected_total']);
        $this->assertSame('25.00', $middleBalance['remitted_total']);
        $this->assertSame('35.00', $middleBalance['outstanding_total']);

        $second = $this->declare($carrier, $user, '50.00');
        $confirmedSecond = $service->confirm((string) $second->getKey(), (string) $user->getKey(), '50.00');

        $this->assertCount(1, $confirmedSecond->allocations);
        $this->assertSame('35.00', $confirmedSecond->allocations->first()->amount);
        $this->assertSame('15.00', $confirmedSecond->unapplied_amount);

        $finalBalance = app(CarrierCodOutstandingBalanceService::class)->forCarrier((string) $carrier->getKey());
        $this->assertSame('60.00', $finalBalance['collected_total']);
        $this->assertSame('60.00', $finalBalance['remitted_total']);
        $this->assertSame('0.00', $finalBalance['outstanding_total']);
        $this->assertSame('15.00', $finalBalance['unapplied_total']);

        $this->assertDatabaseCount('finance_carrier_cod_remittance_allocations', 2);
        $this->assertDatabaseHas('finance_carrier_cod_remittance_allocations', [
            'remittance_id' => $first->getKey(),
            'delivery_mission_id' => $mission->getKey(),
            'amount' => '25.00',
        ]);
        $this->assertDatabaseHas('finance_carrier_cod_remittance_allocations', [
            'remittance_id' => $second->getKey(),
            'delivery_mission_id' => $mission->getKey(),
            'amount' => '35.00',
        ]);
    }

    public function test_declaration_and_confirmation_create_immutable_audit_events(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $this->deliveredMission($carrier, '60.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '50.00', 'cash', 'CASH-TRACE-001');

        $this->assertDatabaseHas('finance_carrier_cod_remittance_events', [
            'remittance_id' => $remittance->getKey(),
            'actor_user_id' => $user->getKey(),
            'event_type' => 'declared',
        ]);
        $declaredEvent = $remittance->events()->firstOrFail();
        $this->assertSame('cash', $declaredEvent->payload['payment_method']);
        $this->assertSame('CASH-TRACE-001', $declaredEvent->payload['payment_reference']);

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '60.00',
        );

        $this->assertCount(2, $confirmed->events);
        $confirmationEvent = $confirmed->events->last();
        $this->assertSame('confirmed', $confirmationEvent->event_type);
        $this->assertSame('50.00', $confirmationEvent->payload['declared_amount']);
        $this->assertSame('60.00', $confirmationEvent->payload['received_amount']);
        $this->assertSame('10.00', $confirmationEvent->payload['difference_amount']);
        $this->assertSame('60.00', $confirmationEvent->payload['allocated_amount']);
        $this->assertSame('0.00', $confirmationEvent->payload['unapplied_amount']);

        try {
            $confirmationEvent->delete();
            $this->fail('Un événement de traçabilité ne doit pas être supprimable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('supprimé', $exception->getMessage());
        }

        try {
            $confirmationEvent->payload = ['tampered' => true];
            $confirmationEvent->save();
            $this->fail('Un événement de traçabilité ne doit pas être modifiable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('immuable', $exception->getMessage());
        }
    }

    public function test_cash_remittance_can_be_declared_without_a_bank_reference(): void
    {
        [$carrier, $user] = $this->carrierWithUser();

        $remittance = $this->declare($carrier, $user, '35.00', 'cash', null);

        $this->assertSame('cash', $remittance->payment_method);
        $this->assertNull($remittance->payment_reference);
        $this->assertNull($remittance->transfer_reference);
        $this->assertSame('pending', $remittance->status);
    }

    public function test_cash_remittance_can_keep_an_optional_handover_reference(): void
    {
        [$carrier, $user] = $this->carrierWithUser();

        $remittance = $this->declare($carrier, $user, '35.00', 'cash', 'RECU-CAISSE-001');

        $this->assertSame('cash', $remittance->payment_method);
        $this->assertSame('RECU-CAISSE-001', $remittance->payment_reference);
        $this->assertNull($remittance->transfer_reference);
    }

    public function test_bank_transfer_remittance_requires_a_reference_at_service_level(): void
    {
        [$carrier, $user] = $this->carrierWithUser();

        $this->expectException(ValidationException::class);

        app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $user->getKey(),
            now()->subDay()->toDateString(),
            now()->toDateString(),
            '35.00',
            null,
            null,
            'bank_transfer',
        );
    }

    public function test_bank_transfer_remittance_persists_its_reference_in_both_compatibility_fields(): void
    {
        [$carrier, $user] = $this->carrierWithUser();

        $remittance = $this->declare($carrier, $user, '35.00', 'bank_transfer', 'VIR-2026-001');

        $this->assertSame('bank_transfer', $remittance->payment_method);
        $this->assertSame('VIR-2026-001', $remittance->payment_reference);
        $this->assertSame('VIR-2026-001', $remittance->transfer_reference);
    }

    public function test_confirmed_remittance_cannot_be_updated_or_deleted(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $this->deliveredMission($carrier, '35.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '35.00');
        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '35.00',
        );

        try {
            $confirmed->notes = 'Modification interdite';
            $confirmed->save();
            $this->fail('Une remise confirmée ne doit pas être modifiable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('immuable', $exception->getMessage());
        }

        try {
            $confirmed->delete();
            $this->fail('Une remise confirmée ne doit pas être supprimable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('supprimée', $exception->getMessage());
        }

        $this->assertDatabaseHas('finance_carrier_cod_remittances', [
            'id' => $confirmed->getKey(),
            'status' => 'confirmed',
            'notes' => null,
        ]);
    }

    public function test_mysql_rejects_direct_sql_update_of_confirmed_remittance(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $this->deliveredMission($carrier, '20.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '20.00');
        app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '20.00',
        );

        $this->expectException(QueryException::class);

        DB::table('finance_carrier_cod_remittances')
            ->where('id', $remittance->getKey())
            ->update(['notes' => 'SQL bypass attempt']);
    }

    public function test_mission_financial_context_is_immutable_after_cod_remittance_allocation(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '35.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '35.00');
        app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '35.00',
        );

        $mission->refresh();
        $mission->cod_collected_amount = '1.00';

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('affectation de remise COD');

        $mission->save();
    }

    public function test_mysql_rejects_direct_sql_update_of_allocated_delivery_mission(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Le trigger de protection est spécifique à MySQL.');
        }

        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '20.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '20.00');
        app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '20.00',
        );

        $this->expectException(QueryException::class);

        DB::table('delivery_missions')
            ->where('id', $mission->getKey())
            ->update(['cod_collected_amount' => '1.00']);
    }

    public function test_mission_picked_timestamp_is_immutable_after_cod_remittance_allocation(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '20.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '20.00');
        app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '20.00',
        );

        $mission->refresh();
        $mission->picked_at = now()->subDays(2);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('affectation de remise COD');

        $mission->save();
    }

    public function test_mysql_rejects_direct_sql_update_of_fifo_allocation(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $this->deliveredMission($carrier, '20.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '20.00');
        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '20.00',
        );
        $allocation = $confirmed->allocations->firstOrFail();

        $this->expectException(QueryException::class);

        DB::table('finance_carrier_cod_remittance_allocations')
            ->where('id', $allocation->getKey())
            ->update(['amount' => '1.00']);
    }

    public function test_mysql_rejects_direct_sql_delete_of_remittance_event(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $remittance = $this->declare($carrier, $user, '20.00');
        $event = $remittance->events()->firstOrFail();

        $this->expectException(QueryException::class);

        DB::table('finance_carrier_cod_remittance_events')
            ->where('id', $event->getKey())
            ->delete();
    }

    public function test_fifo_remittance_allocation_cannot_be_updated_or_deleted(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $this->deliveredMission($carrier, '35.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '35.00');
        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '35.00',
        );
        $allocation = $confirmed->allocations->firstOrFail();

        try {
            $allocation->amount = '1.00';
            $allocation->save();
            $this->fail('Une affectation FIFO ne doit pas être modifiable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('immuable', $exception->getMessage());
        }

        try {
            $allocation->delete();
            $this->fail('Une affectation FIFO ne doit pas être supprimable.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('supprimée', $exception->getMessage());
        }

        $this->assertDatabaseHas('finance_carrier_cod_remittance_allocations', [
            'id' => $allocation->getKey(),
            'remittance_id' => $remittance->getKey(),
            'amount' => '35.00',
        ]);
    }

    public function test_confirmed_remittance_allocates_received_amount_to_oldest_missions_first(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $oldest = $this->deliveredMission($carrier, '60.00', now()->subDays(3));
        $newest = $this->deliveredMission($carrier, '50.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '150.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '80.00',
        );

        $this->assertSame('confirmed', $confirmed->status);
        $this->assertSame('150.00', $confirmed->declared_amount);
        $this->assertSame('80.00', $confirmed->received_amount);
        $this->assertSame('0.00', $confirmed->unapplied_amount);
        $this->assertDatabaseHas('finance_carrier_cod_remittance_allocations', [
            'remittance_id' => $remittance->getKey(),
            'delivery_mission_id' => $oldest->getKey(),
            'amount' => '60.00',
        ]);
        $this->assertDatabaseHas('finance_carrier_cod_remittance_allocations', [
            'remittance_id' => $remittance->getKey(),
            'delivery_mission_id' => $newest->getKey(),
            'amount' => '20.00',
        ]);
    }

    public function test_confirmation_allocates_only_missions_delivered_inside_declared_period(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $outsidePeriod = $this->deliveredMission($carrier, '40.00', now()->subDays(4));
        $insidePeriod = $this->deliveredMission($carrier, '60.00', now()->subDays(2));

        $remittance = app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $user->getKey(),
            now()->subDays(3)->toDateString(),
            now()->subDay()->toDateString(),
            '100.00',
            'VIR-PERIOD-001',
        );

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '100.00',
        );

        $this->assertCount(1, $confirmed->allocations);
        $this->assertSame($insidePeriod->getKey(), $confirmed->allocations->first()->delivery_mission_id);
        $this->assertSame('60.00', $confirmed->allocations->first()->amount);
        $this->assertSame('40.00', $confirmed->unapplied_amount);

        $this->assertDatabaseMissing('finance_carrier_cod_remittance_allocations', [
            'remittance_id' => $remittance->getKey(),
            'delivery_mission_id' => $outsidePeriod->getKey(),
        ]);
    }

    public function test_confirmed_received_amount_is_used_even_when_it_differs_from_the_carrier_declaration(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '80.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '50.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '80.00',
        );

        $this->assertSame('50.00', $confirmed->declared_amount);
        $this->assertSame('80.00', $confirmed->received_amount);
        $this->assertDatabaseHas('finance_carrier_cod_remittance_allocations', [
            'remittance_id' => $remittance->getKey(),
            'delivery_mission_id' => $mission->getKey(),
            'amount' => '80.00',
        ]);
    }

    public function test_missions_with_the_same_delivery_timestamp_use_ulid_as_fifo_tiebreaker(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $deliveredAt = now()->subDay();
        $firstCreated = $this->deliveredMission($carrier, '20.00', $deliveredAt);
        $secondCreated = $this->deliveredMission($carrier, '20.00', $deliveredAt);
        $expectedFirst = strcmp((string) $firstCreated->getKey(), (string) $secondCreated->getKey()) < 0
            ? $firstCreated
            : $secondCreated;
        $remittance = $this->declare($carrier, $user, '10.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '10.00',
        );

        $this->assertCount(1, $confirmed->allocations);
        $this->assertSame($expectedFirst->getKey(), $confirmed->allocations->first()->delivery_mission_id);
    }

    public function test_received_amount_above_outstanding_cod_is_kept_unapplied(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission($carrier, '75.25', now()->subDay());
        $remittance = $this->declare($carrier, $user, '100.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '100.00',
        );

        $this->assertSame('75.25', $confirmed->allocations->first()->amount);
        $this->assertSame('24.75', $confirmed->unapplied_amount);
        $this->assertDatabaseHas('finance_carrier_cod_remittance_allocations', [
            'remittance_id' => $remittance->getKey(),
            'delivery_mission_id' => $mission->getKey(),
            'amount' => '75.25',
        ]);
    }

    public function test_confirmation_is_not_replayed_or_allocated_twice(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $this->deliveredMission($carrier, '40.00', now()->subDay());
        $remittance = $this->declare($carrier, $user, '40.00');
        $service = app(CarrierCodRemittanceService::class);

        $service->confirm((string) $remittance->getKey(), (string) $user->getKey(), '40.00');

        try {
            $service->confirm((string) $remittance->getKey(), (string) $user->getKey(), '40.00');
            $this->fail('Une remise déjà confirmée ne doit pas être traitée une seconde fois.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('finance_carrier_cod_remittance_allocations', 1);
        }
    }

    public function test_remittance_period_rejects_invalid_calendar_dates(): void
    {
        [$carrier, $user] = $this->carrierWithUser();

        $this->expectException(ValidationException::class);

        app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $user->getKey(),
            '2026-02-31',
            '2026-03-01',
            '10.00',
        );
    }

    public function test_remittance_period_end_cannot_precede_period_start(): void
    {
        [$carrier, $user] = $this->carrierWithUser();

        $this->expectException(ValidationException::class);

        app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $user->getKey(),
            '2026-12-10',
            '2026-12-09',
            '10.00',
        );
    }

    public function test_carrier_can_only_declare_its_own_remittance(): void
    {
        [$carrier] = $this->carrierWithUser();
        $anotherUser = User::factory()->create(['email_verified_at' => now()]);

        $this->expectException(ValidationException::class);

        app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $anotherUser->getKey(),
            now()->toDateString(),
            now()->toDateString(),
            '10.00',
        );
    }

    public function test_mission_is_not_eligible_when_receipt_header_references_another_cooperative_order(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission(
            $carrier,
            '30.00',
            now()->subDay(),
            receiptCooperativeOrderId: (string) Str::ulid(),
        );
        $remittance = $this->declare($carrier, $user, '30.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '30.00',
        );

        $this->assertCount(0, $confirmed->allocations);
        $this->assertSame('30.00', $confirmed->unapplied_amount);
        $this->assertDatabaseMissing('finance_carrier_cod_remittance_allocations', [
            'delivery_mission_id' => $mission->getKey(),
        ]);
    }

    public function test_mission_with_a_partial_receipt_amount_mismatch_is_not_eligible_for_remittance(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission(
            $carrier,
            '30.00',
            now()->subDay(),
            receiptAmount: '29.00',
            allocationAmount: '30.00',
        );
        $remittance = $this->declare($carrier, $user, '30.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '30.00',
        );

        $this->assertCount(0, $confirmed->allocations);
        $this->assertSame('30.00', $confirmed->unapplied_amount);
        $this->assertDatabaseMissing('finance_carrier_cod_remittance_allocations', [
            'delivery_mission_id' => $mission->getKey(),
        ]);
    }

    public function test_mission_with_a_partial_allocation_amount_mismatch_is_not_eligible_for_remittance(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = $this->deliveredMission(
            $carrier,
            '30.00',
            now()->subDay(),
            receiptAmount: '30.00',
            allocationAmount: '29.00',
        );
        $remittance = $this->declare($carrier, $user, '30.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '30.00',
        );

        $this->assertCount(0, $confirmed->allocations);
        $this->assertSame('30.00', $confirmed->unapplied_amount);
        $this->assertDatabaseMissing('finance_carrier_cod_remittance_allocations', [
            'delivery_mission_id' => $mission->getKey(),
        ]);
    }

    public function test_only_missions_with_an_issued_partial_cod_receipt_are_eligible(): void
    {
        [$carrier, $user] = $this->carrierWithUser();
        $mission = DeliveryMission::query()->forceCreate([
            'id' => (string) Str::ulid(),
            'carrier_id' => $carrier->getKey(),
            'cooperative_order_id' => (string) Str::ulid(),
            'status' => 'delivered',
            'cod_expected_amount' => '30.00',
            'cod_collected_amount' => '30.00',
            'delivered_at' => now()->subDay(),
        ]);
        $remittance = $this->declare($carrier, $user, '30.00');

        $confirmed = app(CarrierCodRemittanceService::class)->confirm(
            (string) $remittance->getKey(),
            (string) $user->getKey(),
            '30.00',
        );

        $this->assertCount(0, $confirmed->allocations);
        $this->assertSame('30.00', $confirmed->unapplied_amount);
        $this->assertDatabaseMissing('finance_carrier_cod_remittance_allocations', [
            'delivery_mission_id' => $mission->getKey(),
        ]);
    }

    /**
     * @return array{DeliveryCarrier, User}
     */
    private function carrierWithUser(): array
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $carrier = DeliveryCarrier::query()->forceCreate([
            'id' => (string) Str::ulid(),
            'name' => 'Transporteur COD test',
            'user_id' => $user->getKey(),
            'contact_email' => 'carrier-'.Str::lower(Str::random(10)).'@example.test',
            'is_global' => true,
            'is_active' => true,
        ]);

        return [$carrier, $user];
    }

    private function deliveredMission(
        DeliveryCarrier $carrier,
        string $amount,
        $deliveredAt,
        ?string $receiptAmount = null,
        ?string $allocationAmount = null,
        ?string $receiptCooperativeOrderId = null,
    ): DeliveryMission {
        $mission = DeliveryMission::query()->forceCreate([
            'id' => (string) Str::ulid(),
            'carrier_id' => $carrier->getKey(),
            'cooperative_order_id' => (string) Str::ulid(),
            'status' => 'delivered',
            'cod_expected_amount' => $amount,
            'cod_collected_amount' => $amount,
            'delivered_at' => $deliveredAt,
        ]);

        $receiptId = (string) Str::ulid();
        DB::table('finance_cod_receipts')->insert([
            'id' => $receiptId,
            'order_id' => (string) Str::ulid(),
            'cooperative_order_id' => $receiptCooperativeOrderId ?? $mission->cooperative_order_id,
            'customer_id' => (string) Str::ulid(),
            'receipt_type' => 'partial',
            'number' => 'REC-'.Str::upper(Str::random(16)),
            'currency' => 'MAD',
            'amount' => $receiptAmount ?? $amount,
            'snapshot' => json_encode(['mission_id' => $mission->getKey()], JSON_THROW_ON_ERROR),
            'issued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('finance_cod_receipt_allocations')->insert([
            'id' => (string) Str::ulid(),
            'receipt_id' => $receiptId,
            'cooperative_order_id' => $mission->cooperative_order_id,
            'cooperative_id' => (string) Str::ulid(),
            'amount' => $allocationAmount ?? $amount,
            'snapshot' => json_encode(['mission_id' => $mission->getKey()], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $mission;
    }

    private function declare(
        DeliveryCarrier $carrier,
        User $user,
        string $amount,
        string $paymentMethod = 'bank_transfer',
        ?string $paymentReference = 'VIR-TEST-001',
    ): CarrierCodRemittance {
        return app(CarrierCodRemittanceService::class)->declare(
            (string) $carrier->getKey(),
            (string) $user->getKey(),
            now()->subDays(7)->toDateString(),
            now()->toDateString(),
            $amount,
            $paymentReference,
            null,
            $paymentMethod,
        );
    }
}
