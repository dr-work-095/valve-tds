<?php

namespace App\Http\Controllers;

use App\Support\SeoManager;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = SeoManager::all()
            ->filter(fn ($page) => $page->isIndexable())
            ->values();

        $xml = view('seo.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $sitemapUrl = url('/sitemap.xml');
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /dashboard',
            'Disallow: /sales-orders',
            'Disallow: /purchase-orders',
            'Disallow: /datasheets',
            'Disallow: /contacts',
            'Disallow: /materials',
            'Disallow: /valve-models',
            'Disallow: /tax-groups',
            'Disallow: /settings',
            'Disallow: /reports',
            '',
            "Sitemap: {$sitemapUrl}",
            '',
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
