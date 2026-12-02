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

        $query = $this->scopeInvoices(Invoice::query(), $request->user());

        $invoices = $query->orderByDesc('issued_at')->orderByDesc('id')->paginate(20);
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

        return response($pdf->render($invoice), 200, [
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
