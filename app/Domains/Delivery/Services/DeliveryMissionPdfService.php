<?php

declare(strict_types=1);

namespace App\Domains\Delivery\Services;

use App\Domains\Delivery\Models\DeliveryMission;
use App\Domains\Orders\DTOs\DeliveryOrderDetails;
use App\Shared\Pdf\PdfPageNumbering;
use Dompdf\Dompdf;
use Dompdf\Options;

final class DeliveryMissionPdfService
{
    public function render(DeliveryMission $mission, DeliveryOrderDetails $details): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $logoDataUri = $this->logoDataUri();
        $pdf->loadHtml(view('delivery.missions.pdf', compact('mission', 'details', 'logoDataUri'))->render(), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        PdfPageNumbering::add($pdf);

        return $pdf->output();
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('images/branding/mahline-logo.jpg');

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        return is_string($contents) && $contents !== ''
            ? 'data:image/jpeg;base64,'.base64_encode($contents)
            : null;
    }
}
