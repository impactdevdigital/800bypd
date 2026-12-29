<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Search engine files: /sitemap.xml and /robots.txt.
 *
 * The sitemap is built from the live catalogue, so new or switched-off
 * products and categories are picked up automatically (cached for an hour).
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap.xml', now()->addHour(), function () {
            $latestProduct = Product::where('is_active', true)->max('updated_at');
            $lastmod = $latestProduct ? \Illuminate\Support\Carbon::parse($latestProduct)->toAtomString() : null;

            $urls = [
                ['loc' => route('home'), 'lastmod' => $lastmod, 'changefreq' => 'weekly', 'priority' => '1.0'],
                ['loc' => route('catalog.index'), 'lastmod' => $lastmod, 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => route('bundles.index'), 'lastmod' => $lastmod, 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => route('audios.index'), 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.6'],
                ['loc' => route('faq'), 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => route('legal.privacy'), 'lastmod' => null, 'changefreq' => 'yearly', 'priority' => '0.3'],
                ['loc' => route('legal.terms'), 'lastmod' => null, 'changefreq' => 'yearly', 'priority' => '0.3'],
            ];

            foreach (Category::active()->orderBy('name')->get() as $category) {
                $urls[] = [
                    'loc' => route('catalog.index', ['category' => $category->slug]),
                    'lastmod' => optional($category->updated_at)->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }

            $products = Product::with(['primaryImage', 'images', 'category'])
                ->where('is_active', true)->inActiveCategory()
                ->orderBy('name')->get();

            foreach ($products as $product) {
                $urls[] = [
                    'loc' => route('catalog.show', $product->slug),
                    'lastmod' => optional($product->updated_at)->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                    'image' => $product->image_url,
                    'image_title' => $product->name,
                ];
            }

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /orders/',
            'Disallow: /paystack/',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /*?*search=',
            'Disallow: /*?*sort=',
            '',
            'Sitemap: ' . route('seo.sitemap'),
            '',
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
