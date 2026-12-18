<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\CodReceipt;
use App\Shared\Pdf\PdfPageNumbering;
use Dompdf\Dompdf;
use Dompdf\Options;

final class CodReceiptPdfService
{
    public function render(CodReceipt $receipt, ?string $locale = null): string
    {
        $html = $this->renderHtml($receipt, $locale);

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

    public function renderHtml(CodReceipt $receipt, ?string $locale = null): string
    {
        $receipt->loadMissing('allocations');

        $previousLocale = app()->getLocale();
        $targetLocale = is_string($locale) && in_array($locale, ['fr', 'ar', 'en'], true)
            ? $locale
            : $previousLocale;

        try {
            app()->setLocale($targetLocale);

            return view('finance.receipts.pdf', [
                'receipt' => $receipt,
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

        return 'data:image/jpeg;base64,'.base64_encode($contents);
    }
}
