<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Services;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Media\Models\Media;
use App\Shared\Pdf\PdfPageNumbering;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

final class CatalogPdfService
{
    public function generate(Catalog $catalog, ?string $locale = null): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->renderHtml($catalog, $locale), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        PdfPageNumbering::add($dompdf);

        return $dompdf->output();
    }

    public function renderHtml(Catalog $catalog, ?string $locale = null): string
    {
        $previousLocale = app()->getLocale();
        $targetLocale = is_string($locale) && in_array($locale, ['fr', 'ar', 'en'], true)
            ? $locale
            : $previousLocale;

        try {
            app()->setLocale($targetLocale);

            $products = $catalog->products()
                ->where('products.is_active', true)
                ->with(['primaryImage', 'activeVariants'])
                ->orderBy('products.name')
                ->get()
                ->map(function ($product): array {
                    $media = $product->primaryImage;

                    return [
                        'name' => $product->localized_name,
                        'description' => $product->localized_description,
                        'image' => $media instanceof Media ? $this->imageDataUri($media) : null,
                        'variants' => $product->activeVariants
                            ->map(static fn ($variant): string => $variant->label)
                            ->all(),
                    ];
                });

            return view('backoffice.catalogs.pdf', [
                'catalog' => $catalog,
                'products' => $products,
                'generatedAt' => now(),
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

        return is_string($contents) && $contents !== ''
            ? 'data:image/jpeg;base64,'.base64_encode($contents)
            : null;
    }

    private function imageDataUri(Media $media): ?string
    {
        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->path)) {
            return null;
        }

        $contents = $disk->get($media->path);
        $mime = $media->mime_type;

        if ($mime === 'image/webp') {
            if (! function_exists('imagecreatefromstring')) {
                return null;
            }

            $image = @imagecreatefromstring($contents);

            if (! ($image instanceof \GdImage)) {
                return null;
            }

            ob_start();
            imagepng($image);
            $png = ob_get_clean();
            imagedestroy($image);

            if (! is_string($png) || $png === '') {
                return null;
            }

            $contents = $png;
            $mime = 'image/png';
        }

        if (! in_array($mime, ['image/jpeg', 'image/png'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
