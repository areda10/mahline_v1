<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CarrierCodOutstandingBalanceService
{
    /**
     * Solde calculé à partir des reçus partiels émis, diminué des affectations
     * de remises confirmées. Les reliquats non affectés restent distincts.
     *
     * @return Collection<int, object>
     */
    public function allCarriers(): Collection
    {
        $confirmedAllocations = DB::table('finance_carrier_cod_remittance_allocations as allocations')
            ->join('finance_carrier_cod_remittances as remittances', 'remittances.id', '=', 'allocations.remittance_id')
            ->where('remittances.status', 'confirmed')
            ->select('allocations.delivery_mission_id')
            ->selectRaw('SUM(allocations.amount) as remitted_amount')
            ->groupBy('allocations.delivery_mission_id');

        $missionBalances = DB::table('delivery_missions as missions')
            ->leftJoinSub($confirmedAllocations, 'confirmed_allocations', function ($join): void {
                $join->on('confirmed_allocations.delivery_mission_id', '=', 'missions.id');
            })
            ->where('missions.status', 'delivered')
            ->whereNotNull('missions.delivered_at')
            ->whereNotNull('missions.cod_collected_amount')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('finance_cod_receipt_allocations as receipt_allocations')
                    ->join('finance_cod_receipts as receipts', 'receipts.id', '=', 'receipt_allocations.receipt_id')
                    ->whereColumn('receipts.cooperative_order_id', 'missions.cooperative_order_id')
                    ->whereColumn('receipt_allocations.cooperative_order_id', 'missions.cooperative_order_id')
                    ->where('receipts.receipt_type', 'partial')
                    ->whereColumn('receipts.amount', 'missions.cod_collected_amount')
                    ->whereColumn('receipt_allocations.amount', 'missions.cod_collected_amount');
            })
            ->select('missions.carrier_id')
            ->selectRaw('SUM(missions.cod_collected_amount) as collected_total')
            ->selectRaw('SUM(COALESCE(confirmed_allocations.remitted_amount, 0)) as remitted_total')
            ->groupBy('missions.carrier_id');

        $unappliedRemittances = DB::table('finance_carrier_cod_remittances')
            ->where('status', 'confirmed')
            ->select('carrier_id')
            ->selectRaw('SUM(unapplied_amount) as unapplied_total')
            ->groupBy('carrier_id');

        return DB::table('delivery_carriers as carriers')
            ->leftJoinSub($missionBalances, 'mission_balances', function ($join): void {
                $join->on('mission_balances.carrier_id', '=', 'carriers.id');
            })
            ->leftJoinSub($unappliedRemittances, 'unapplied_remittances', function ($join): void {
                $join->on('unapplied_remittances.carrier_id', '=', 'carriers.id');
            })
            ->whereNull('carriers.deleted_at')
            ->orderBy('carriers.name')
            ->get([
                'carriers.id as carrier_id',
                'carriers.name as carrier_name',
                'mission_balances.collected_total',
                'mission_balances.remitted_total',
                'unapplied_remittances.unapplied_total',
            ])
            ->map(function (object $row): object {
                $collected = $this->minorUnits((string) ($row->collected_total ?? '0'));
                $remitted = $this->minorUnits((string) ($row->remitted_total ?? '0'));
                $unapplied = $this->minorUnits((string) ($row->unapplied_total ?? '0'));

                $row->collected_total = $this->formatMinorUnits($collected);
                $row->remitted_total = $this->formatMinorUnits($remitted);
                $row->outstanding_total = $this->formatMinorUnits(max(0, $collected - $remitted));
                $row->over_remitted_total = $this->formatMinorUnits(max(0, $remitted - $collected));
                $row->unapplied_total = $this->formatMinorUnits($unapplied);

                return $row;
            });
    }

    /** @return array{collected_total:string,remitted_total:string,outstanding_total:string,over_remitted_total:string,unapplied_total:string} */
    public function forCarrier(string $carrierId): array
    {
        $row = $this->allCarriers()->firstWhere('carrier_id', $carrierId);

        return [
            'collected_total' => $row->collected_total ?? '0.00',
            'remitted_total' => $row->remitted_total ?? '0.00',
            'outstanding_total' => $row->outstanding_total ?? '0.00',
            'over_remitted_total' => $row->over_remitted_total ?? '0.00',
            'unapplied_total' => $row->unapplied_total ?? '0.00',
        ];
    }

    private function minorUnits(string $amount): int
    {
        $amount = trim($amount);

        if (! preg_match('/^\d{1,14}(?:\.\d{1,2})?$/', $amount)) {
            throw new \LogicException('Montant COD agrégé invalide.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
