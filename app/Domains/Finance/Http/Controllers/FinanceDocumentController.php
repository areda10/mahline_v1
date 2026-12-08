<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Models\CodReceipt;
use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Services\InvoicePdfService;
use App\Domains\Finance\Services\InvoiceReconciliationService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class FinanceDocumentController
{
    public function invoices(Request $request, InvoiceReconciliationService $reconciliation): View
    {
        if ($request->user()->hasRole('customer')) {
            $reconciliation->reconcileCustomer((string) $request->user()->getKey());
        }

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
        $receipts = CodReceipt::query()
            ->where('customer_id', (string) $request->user()->getKey())
            ->with('allocations')
            ->orderByDesc('issued_at')
            ->paginate(20);

        return view('finance.receipts.index', compact('receipts'));
    }

    public function receipt(Request $request, string $receiptId): View
    {
        $receipt = CodReceipt::query()
            ->where('customer_id', (string) $request->user()->getKey())
            ->with('allocations')
            ->whereKey($receiptId)
            ->firstOrFail();

        return view('finance.receipts.show', compact('receipt'));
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
