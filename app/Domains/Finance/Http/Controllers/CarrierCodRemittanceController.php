<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Delivery\Models\DeliveryCarrier;
use App\Domains\Finance\Models\CarrierCodRemittance;
use App\Domains\Finance\Services\CarrierCodOutstandingBalanceService;
use App\Domains\Finance\Services\CarrierCodRemittanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class CarrierCodRemittanceController
{
    public function carrierIndex(Request $request, CarrierCodOutstandingBalanceService $balanceService): View
    {
        $carrier = $this->carrierFor($request);

        $remittances = CarrierCodRemittance::query()
            ->where('carrier_id', $carrier->getKey())
            ->with(['allocations.mission', 'events'])
            ->orderByDesc('declared_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summary = CarrierCodRemittance::query()
            ->where('carrier_id', $carrier->getKey())
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count")
            ->selectRaw('COALESCE(SUM(declared_amount), 0) as declared_total')
            ->selectRaw('COALESCE(SUM(received_amount), 0) as received_total')
            ->first();

        $codBalance = $balanceService->forCarrier((string) $carrier->getKey());

        return view('delivery.cod-remittances.index', compact('carrier', 'remittances', 'summary', 'codBalance'));
    }

    public function store(
        Request $request,
        CarrierCodRemittanceService $service,
    ): RedirectResponse {
        $data = $request->validate([
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'declared_amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
            'payment_method' => ['required', 'in:bank_transfer,cash'],
            'transfer_reference' => ['nullable', 'required_if:payment_method,bank_transfer', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $carrier = $this->carrierFor($request);

        $service->declare(
            (string) $carrier->getKey(),
            (string) $request->user()->getKey(),
            $data['period_start'],
            $data['period_end'],
            (string) $data['declared_amount'],
            $data['transfer_reference'] ?? null,
            $data['notes'] ?? null,
            $data['payment_method'],
        );

        return redirect()->route('delivery.cod-remittances.index')
            ->with('success', __('delivery.remittance_declared'));
    }

    public function adminIndex(Request $request, CarrierCodOutstandingBalanceService $balanceService): View
    {
        Gate::authorize('finance.carrier_cod_remittances.confirm');

        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,confirmed'],
            'q' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = CarrierCodRemittance::query()
            ->with(['carrier', 'allocations.mission', 'events']);

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (($filters['q'] ?? '') !== '') {
            $term = trim($filters['q']);
            $query->where(function ($builder) use ($term): void {
                $builder->where('reference', 'like', '%'.$term.'%')
                    ->orWhere('transfer_reference', 'like', '%'.$term.'%')
                    ->orWhere('payment_reference', 'like', '%'.$term.'%')
                    ->orWhereHas('carrier', fn ($carrier) => $carrier->where('name', 'like', '%'.$term.'%'));
            });
        }

        if (($filters['from'] ?? '') !== '') {
            $query->whereDate('declared_at', '>=', $filters['from']);
        }

        if (($filters['to'] ?? '') !== '') {
            $query->whereDate('declared_at', '<=', $filters['to']);
        }

        $remittances = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('declared_at')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $remittances->getCollection()->each(function (CarrierCodRemittance $remittance): void {
            $declared = $this->toMinorUnits((string) $remittance->declared_amount);
            $received = $remittance->received_amount === null
                ? null
                : $this->toMinorUnits((string) $remittance->received_amount);

            $remittance->setAttribute(
                'received_difference',
                $received === null ? null : $this->formatMinorUnits($received - $declared),
            );
        });

        $pendingCount = CarrierCodRemittance::query()->where('status', 'pending')->count();

        $carrierBalances = $balanceService->allCarriers();

        return view('finance.carrier-cod-remittances.index', compact('remittances', 'pendingCount', 'filters', 'carrierBalances'));
    }

    public function confirm(
        Request $request,
        string $remittanceId,
        CarrierCodRemittanceService $service,
    ): RedirectResponse {
        Gate::authorize('finance.carrier_cod_remittances.confirm');

        $data = $request->validate([
            'received_amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
        ]);

        $service->confirm(
            $remittanceId,
            (string) $request->user()->getKey(),
            (string) $data['received_amount'],
        );

        return redirect()->route('root.backoffice.carrier-cod-remittances.index', request()->only(['status', 'q', 'from', 'to']))
            ->with('success', __('finance.carrier_remittance_confirmed'));
    }

    private function toMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMinorUnits(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absolute = abs($amount);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    private function carrierFor(Request $request): DeliveryCarrier
    {
        return DeliveryCarrier::query()
            ->where('user_id', (string) $request->user()->getKey())
            ->where('is_global', true)
            ->where('is_active', true)
            ->firstOrFail();
    }
}
