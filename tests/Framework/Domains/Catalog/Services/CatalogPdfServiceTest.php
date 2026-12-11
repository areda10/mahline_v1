<?php

declare(strict_types=1);

namespace Tests\Framework\Domains\Catalog\Services;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Catalog\Services\CatalogPdfService;
use App\Domains\Products\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CatalogPdfServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_a_pdf_for_active_catalog_products_in_all_locales(): void
    {
        $catalog = Catalog::factory()->create();
        $product = Product::factory()->forCooperative((string) $catalog->cooperative_id)->create([
            'name' => 'Miel du Maroc',
        ]);
        $product->forceFill([
            'translations' => [
                'en' => ['name' => 'Moroccan Honey', 'description' => 'Natural honey'],
                'ar' => ['name' => 'عسل مغربي', 'description' => 'عسل طبيعي'],
            ],
        ])->save();
        $catalog->products()->attach($product->getKey());

        foreach (['fr', 'en', 'ar'] as $locale) {
            $pdf = app(CatalogPdfService::class)->generate($catalog, $locale);

            self::assertStringStartsWith('%PDF-', $pdf);
            self::assertGreaterThan(500, strlen($pdf));
        }
    }

    public function test_catalog_pdf_html_uses_the_requested_locale_and_localized_product_content(): void
    {
        $catalog = Catalog::factory()->create();
        $product = Product::factory()->forCooperative((string) $catalog->cooperative_id)->create([
            'name' => 'Miel du Maroc',
        ]);
        $product->forceFill([
            'translations' => [
                'en' => ['name' => 'Moroccan Honey', 'description' => 'Natural honey'],
                'ar' => ['name' => 'عسل مغربي', 'description' => 'عسل طبيعي'],
            ],
        ])->save();
        $catalog->products()->attach($product->getKey());

        app()->setLocale('fr');

        $english = app(CatalogPdfService::class)->renderHtml($catalog, 'en');
        self::assertStringContainsString('<html lang="en" dir="ltr">', $english);
        self::assertStringContainsString('Moroccan Honey', $english);
        self::assertStringContainsString('Catalog generated on', $english);
        self::assertStringContainsString('data:image/jpeg;base64,', $english);

        $arabic = app(CatalogPdfService::class)->renderHtml($catalog, 'ar');
        self::assertStringContainsString('<html lang="ar" dir="rtl">', $arabic);
        self::assertStringContainsString('عسل مغربي', $arabic);
        self::assertStringContainsString('تم إنشاء الكتالوج بتاريخ', $arabic);

        self::assertSame('fr', app()->getLocale());
    }
}
