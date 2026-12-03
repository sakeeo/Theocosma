<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Seo\SitemapGeneratorService;
use App\Settings\SeoDefaultSettings;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(SitemapGeneratorService $generator): Response
    {
        return response($generator->getXml(), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    public function robots(SeoDefaultSettings $seoDefaults): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /preview/',
        ];

        $custom = trim((string) ($seoDefaults->robots_txt_custom_rules ?? ''));
        if ($custom !== '') {
            $lines[] = '';
            $lines[] = $custom;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
