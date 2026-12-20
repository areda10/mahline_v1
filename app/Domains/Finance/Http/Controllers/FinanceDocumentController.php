<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Services\CodReceiptPdfService;
use App\Domains\Finance\Services\InvoicePdfService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class FinanceDocumentController
{
    public function invoices(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'cooperative' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:40'],
            'issued_from' => ['nullable', 'date'],
            'issued_to' => ['nullable', 'date', 'after_or_equal:issued_from'],
            'amount_min' => ['nullable', 'numeric', 'min:0'],
            'amount_max' => ['nullable', 'numeric', 'min:0', 'gte:amount_min'],
        ]);

        $query = $this->scopeInvoices(Invoice::query(), $request->user());

        if (($filters['q'] ?? '') !== '') {
            $term = trim($filters['q']);
            $query->where(static function ($builder) use ($term): void {
                $builder->where('number', 'like', '%'.$term.'%')
                    ->orWhere('snapshot->order_reference', 'like', '%'.$term.'%')
                    ->orWhere('snapshot->cooperative_order_reference', 'like', '%'.$term.'%');
            });
        }

        if (($filters['cooperative'] ?? '') !== '') {
            $term = trim($filters['cooperative']);
            $query->where('snapshot->cooperative_name', 'like', '%'.$term.'%');
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (($filters['issued_from'] ?? '') !== '') {
            $query->whereDate('issued_at', '>=', $filters['issued_from']);
        }

        if (($filters['issued_to'] ?? '') !== '') {
            $query->whereDate('issued_at', '<=', $filters['issued_to']);
        }

        if (isset($filters['amount_min'])) {
            $query->where('grand_total', '>=', $filters['amount_min']);
        }

        if (isset($filters['amount_max'])) {
            $query->where('grand_total', '<=', $filters['amount_max']);
        }

        $invoices = $query->orderByDesc('issued_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $invoicesByOrder = $invoices->getCollection()->groupBy('order_id');

        return view('finance.invoices.index', compact('invoices', 'invoicesByOrder'));
    }

    public function invoice(Request $request, string $invoiceId): View
    {
        $invoice = $this->scopeInvoices(Invoice::query(), $request->user())
            ->with('lines')
            ->whereKey($invoiceId)
            ->firstOrFail();

        return view('finance.invoices.show', compact('invoice'));
    }

    public function invoicePdf(Request $request, string $invoiceId, InvoicePdfService $pdf): Response
    {
        $invoice = $this->scopeInvoices(Invoice::query(), $request->user())
            ->with('lines')
            ->whereKey($invoiceId)
            ->firstOrFail();

        return response($pdf->render($invoice, app()->getLocale()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function receipts(Request $request): View
    {
        $user = $request->user();
        $query = CodReceipt::query();

        if ($user->hasRole('customer')) {
            $query->where('customer_id', (string) $user->getKey())->with('allocations');
        } else {
            $this->scopeReceiptsToAuthorizedCooperatives($query, $user);
        }

        $receipts = $query->orderByDesc('issued_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $this->limitReceiptAmountsToVisibleAllocations($receipts->getCollection(), $user);

        return view('finance.receipts.index', compact('receipts'));
    }

    public function receipt(Request $request, string $receiptId): View
    {
        $user = $request->user();
        $receipt = $this->scopedReceipt($user, $receiptId);
        $this->limitReceiptAmountsToVisibleAllocations(collect([$receipt]), $user);

        return view('finance.receipts.show', compact('receipt'));
    }

    public function receiptPdf(Request $request, string $receiptId, CodReceiptPdfService $pdf): Response
    {
        $user = $request->user();
        $query = CodReceipt::query()->whereKey($receiptId);

        if ($user->hasRole('customer')) {
            $query->where('customer_id', (string) $user->getKey())->with('allocations');
        } else {
            $this->scopeReceiptsToAuthorizedCooperatives($query, $user);
        }

        $receipt = $query->firstOrFail();
        $this->limitReceiptAmountsToVisibleAllocations(collect([$receipt]), $user);

        return response($pdf->render($receipt, app()->getLocale()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$receipt->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function scopedReceipt(User $user, string $receiptId): CodReceipt
    {
        $query = CodReceipt::query()->whereKey($receiptId);

        if ($user->hasRole('customer')) {
            $query->where('customer_id', (string) $user->getKey())->with('allocations');
        } else {
            $this->scopeReceiptsToAuthorizedCooperatives($query, $user);
        }

        return $query->firstOrFail();
    }

    /**
     * Scope both receipt visibility and its eager-loaded breakdown. Final COD
     * receipts can aggregate allocations from several cooperatives; filtering
     * only the parent receipt would otherwise expose every cooperative's lines.
     *
     * @return list<string>|null Null means unrestricted root access.
     */
    private function scopeReceiptsToAuthorizedCooperatives($query, User $user): ?array
    {
        if ($user->hasRole('super_admin_root')) {
            $query->with('allocations');

            return null;
        }

        if ($user->hasRole('super_admin')) {
            $cooperativeIds = $user->cooperatives()->pluck('cooperatives.id')->map(fn ($id): string => (string) $id)->all();
        } elseif ($user->hasRole('cooperative_admin')) {
            $cooperativeIds = $user->cooperative_id === null ? [] : [(string) $user->cooperative_id];
        } else {
            abort(403);
        }

        $query->whereHas('allocations', static fn ($allocations) => $allocations->whereIn('cooperative_id', $cooperativeIds))
            ->with(['allocations' => static fn ($allocations) => $allocations->whereIn('cooperative_id', $cooperativeIds)]);

        return $cooperativeIds;
    }

    /**
     * The persisted amount on a final receipt is order-wide. Backoffice users
     * must only see the subtotal represented by allocations in their scope.
     *
     * @param  Collection<int, CodReceipt>  $receipts
     */
    private function limitReceiptAmountsToVisibleAllocations($receipts, User $user): void
    {
        if ($user->hasRole('customer') || $user->hasRole('super_admin_root')) {
            return;
        }

        foreach ($receipts as $receipt) {
            $minorUnits = $receipt->allocations->sum(
                fn ($allocation): int => $this->amountToMinorUnits((string) $allocation->amount),
            );

            $receipt->setAttribute('amount', $this->formatMinorUnits($minorUnits));
        }
    }

    private function amountToMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function scopeInvoices($query, User $user)
    {
        if ($user->hasRole('customer')) {
            return $query->where('customer_id', (string) $user->getKey());
        }

        if ($user->hasRole('super_admin_root')) {
            return $query;
        }

        if ($user->hasRole('super_admin')) {
            $cooperativeIds = $user->cooperatives()->pluck('cooperatives.id')->all();

            return $query->whereIn('cooperative_id', $cooperativeIds);
        }

        if ($user->hasRole('cooperative_admin')) {
            return $query->where('cooperative_id', (string) $user->cooperative_id);
        }

        abort(403);
    }
}
