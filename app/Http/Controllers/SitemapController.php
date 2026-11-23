<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;
use App\Models\DynamicPage;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class SitemapController extends Controller
{
    /** GET /sitemap.xml  (cached 1 hour; Cache::forget('sitemap.xml') after bulk content changes) */
    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = [];

            $add = function (string $loc, $lastmod = null, string $freq = 'weekly', string $prio = '0.5') use (&$urls) {
                $urls[] = [
                    'loc' => $loc,
                    'lastmod' => $lastmod?->toAtomString(),
                    'freq' => $freq,
                    'prio' => $prio,
                ];
            };

            // static pages
            $add(route('home'), null, 'daily', '1.0');
            $add(route('products'), null, 'daily', '0.9');
            $add(route('blogs'), null, 'weekly', '0.6');
            $add(route('about'), null, 'monthly', '0.5');
            $add(route('certifications'), null, 'monthly', '0.4');
            $add(route('contact'), null, 'monthly', '0.5');
            $add(route('faqs'), null, 'monthly', '0.4');

            // categories + sub categories
            Category::active()->parents()->orderBy('sort_order')->get()->each(function ($cat) use ($add) {
                $add(route('category.show', $cat->slug), $cat->updated_at, 'weekly', '0.8');

                $cat->children()->active()->orderBy('sort_order')->get()->each(function ($sub) use ($add, $cat) {
                    $add(route('category.show', [$cat->slug, 'sub' => $sub->slug]), $sub->updated_at, 'weekly', '0.7');
                });
            });

            // products
            Product::visible()->get()->each(function ($p) use ($add) {
                $add(route('product.show', $p->slug), $p->updated_at, 'weekly', '0.8');
            });

            // blogs
            Blog::published()->get()->each(function ($b) use ($add) {
                $add($b->url, $b->updated_at ?? null, 'monthly', '0.6');
            });

            // policy / dynamic pages
            DynamicPage::active()->get()->each(function ($p) use ($add) {
                $add(route('page.show', $p->slug), $p->updated_at, 'yearly', '0.3');
            });

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

            foreach ($urls as $u) {
                $out .= "  <url>\n";
                $out .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
                if ($u['lastmod']) {
                    $out .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
                }
                $out .= '    <changefreq>' . $u['freq'] . "</changefreq>\n";
                $out .= '    <priority>' . $u['prio'] . "</priority>\n";
                $out .= "  </url>\n";
            }

            return $out . '</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** GET /robots.txt  (delete public/robots.txt, or the web server serves that file instead) */
    public function robots()
    {
        $lines = ['User-agent: *'];

        if (config('app.env') !== 'production') {
            // staging / local: keep search engines out
            $lines[] = 'Disallow: /';
        } else {
            $path = fn(string $name) => Route::has($name) ? rtrim((string) parse_url(route($name), PHP_URL_PATH), '/') : null;

            $blocked = array_filter([
                '/admin',
                $path('cart'),
                $path('dashboard'),
                '/checkout',
                '/payment',
                '/user/',
                '/search/',
                '/login',
                '/order-success',
                '/orders/',
                '/profile/',
                '/wishlist',
            ]);

            foreach (array_unique($blocked) as $p) {
                $lines[] = 'Disallow: ' . $p;
            }

            // internal search + sort/filter combinations
            $lines[] = 'Disallow: /*?q=';
            $lines[] = 'Disallow: /*?*sort=';
            $lines[] = 'Disallow: /*?*price_min=';
            $lines[] = 'Disallow: /*?*price_max=';
            $lines[] = 'Disallow: /*?*availability';
            $lines[] = 'Disallow: /*?*rating=';
        }

        $lines[] = '';
        $lines[] = 'Sitemap: ' . route('sitemap');

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}