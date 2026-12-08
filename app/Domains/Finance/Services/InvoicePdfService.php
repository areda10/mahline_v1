<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;

final class InvoicePdfService
{
    public function render(Invoice $invoice, ?string $locale = null): string
    {
        $html = $this->renderHtml($invoice, $locale);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }

    public function renderHtml(Invoice $invoice, ?string $locale = null): string
    {
        $invoice->loadMissing('lines');

        $previousLocale = app()->getLocale();
        $targetLocale = is_string($locale) && in_array($locale, ['fr', 'ar', 'en'], true)
            ? $locale
            : $previousLocale;

        try {
            app()->setLocale($targetLocale);

            return view('finance.invoices.pdf', ['invoice' => $invoice])->render();
        } finally {
            app()->setLocale($previousLocale);
        }
    }
}
