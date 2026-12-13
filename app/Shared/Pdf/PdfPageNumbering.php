<?php

declare(strict_types=1);

namespace App\Shared\Pdf;

use Dompdf\Dompdf;

final class PdfPageNumbering
{
    /**
     * Add a page counter anchored to the bottom-right corner of every page.
     *
     * Must be called after Dompdf::render(), when the page count is known.
     */
    public static function add(Dompdf $pdf): void
    {
        $canvas = $pdf->getCanvas();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $width = $canvas->get_width();
        $height = $canvas->get_height();

        $canvas->page_text(
            $width - 76,
            $height - 24,
            '{PAGE_NUM} / {PAGE_COUNT}',
            $font,
            8,
            [0.40, 0.44, 0.50],
        );
    }
}
