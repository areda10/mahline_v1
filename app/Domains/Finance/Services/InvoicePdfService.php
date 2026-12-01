<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;

final class InvoicePdfService
{
    public function render(Invoice $invoice): string
    {
        $invoice->loadMissing('lines');
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('finance.invoices.pdf', ['invoice' => $invoice])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }
}
