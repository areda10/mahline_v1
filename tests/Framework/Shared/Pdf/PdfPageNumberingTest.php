<?php

declare(strict_types=1);

namespace Tests\Framework\Shared\Pdf;

use App\Shared\Pdf\PdfPageNumbering;
use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Mockery;
use Tests\TestCase;

final class PdfPageNumberingTest extends TestCase
{
    public function test_it_places_a_page_counter_at_the_bottom_right_of_each_page(): void
    {
        $canvas = Mockery::mock(Canvas::class);
        $canvas->shouldReceive('get_width')->once()->andReturn(595.28);
        $canvas->shouldReceive('get_height')->once()->andReturn(841.89);
        $canvas->shouldReceive('page_text')
            ->once()
            ->withArgs(function (
                float $x,
                float $y,
                string $text,
                string $font,
                int $size,
                array $color,
            ): bool {
                self::assertEqualsWithDelta(519.28, $x, 0.01);
                self::assertEqualsWithDelta(817.89, $y, 0.01);
                self::assertSame('{PAGE_NUM} / {PAGE_COUNT}', $text);
                self::assertSame('test-font', $font);
                self::assertSame(8, $size);
                self::assertSame([0.40, 0.44, 0.50], $color);

                return true;
            });

        $fontMetrics = Mockery::mock(FontMetrics::class);
        $fontMetrics->shouldReceive('getFont')
            ->once()
            ->with('DejaVu Sans', 'normal')
            ->andReturn('test-font');

        $pdf = Mockery::mock(Dompdf::class);
        $pdf->shouldReceive('getCanvas')->once()->andReturn($canvas);
        $pdf->shouldReceive('getFontMetrics')->once()->andReturn($fontMetrics);

        PdfPageNumbering::add($pdf);
    }
}
