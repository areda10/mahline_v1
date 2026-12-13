<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\Invoice;
use App\Shared\Pdf\PdfPageNumbering;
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
        PdfPageNumbering::add($pdf);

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

            return view('finance.invoices.pdf', [
                'invoice' => $invoice,
                'logoDataUri' => $this->logoDataUri(),
            ])->render();
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('images/branding/mahline-logo.jpg');

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        if (! is_string($contents) || $contents === '') {
            return null;
        }

        // Embedding the local JPEG avoids Dompdf path/chroot differences.
        return 'data:image/jpeg;base64,'.base64_encode($contents);
    }
}
