<?php

declare(strict_types=1);

namespace App\\Support\\Http\\Controllers;

use App\\Support\\Seo\\SitemapGenerator;
use Symfony\\Component\\HttpFoundation\\Response;

final class SitemapController
{
    public function __invoke(SitemapGenerator $sitemap): Response
    {
        return $sitemap->index($this->baseUrl());
    }

    public function chunk(string $type, int $page, SitemapGenerator $sitemap): Response
    {
        return $sitemap->chunk($type, $page, $this->baseUrl());
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('app.url'), '/');
    }
}
