<?php

namespace App\Support;

use App\Models\Blog;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Builds schema.org JSON-LD arrays. Controllers pass the result through
 * SchemaBuilder::encode() into Seo::for(['schema_markup' => ...]) and the
 * partials.seo view prints it.
 */
class SchemaBuilder
{
    /** Drops null / '' / [] recursively so empty fields never reach the page. */
    public static function clean(array $data): array
    {
        $isList = array_is_list($data);

        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $v = self::clean($v);
            }

            if ($v === null || $v === '' || $v === []) {
                unset($data[$k]);
                continue;
            }

            $data[$k] = $v;
        }

        return $isList ? array_values($data) : $data;
    }

    public static function encode(array $data): string
    {
        return json_encode(
            self::clean($data),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        );
    }

    /** One @context with several nodes. */
    public static function graph(?array ...$nodes): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter($nodes)),
        ];
    }

    /** @param array<int, array{0:string,1:string}> $crumbs [[name, url], ...] */
    public static function breadcrumbs(array $crumbs): array
    {
        $items = [];

        foreach (array_values($crumbs) as $i => [$name, $url]) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $name,
                'item' => $url,
            ];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /* ------------------------------------------------------------------ */
    /*  Site wide                                                          */
    /* ------------------------------------------------------------------ */

    public static function organization(Setting $g, string $site): array
    {
        $root = rtrim(url('/'), '/');

        return [
            '@type' => 'Organization',
            '@id' => $root . '/#organization',
            'name' => $site,
            'url' => $root . '/',
            'logo' => $g->header_logo_url ?: null,
            'email' => $g->contact_email ?: null,
            'telephone' => $g->phone ?: null,
            'address' => $g->business_address ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $g->business_address,
            ] : null,
            'contactPoint' => $g->phone ? [
                '@type' => 'ContactPoint',
                'telephone' => $g->phone,
                'contactType' => 'customer service',
            ] : null,
            'sameAs' => collect($g->socials ?: [])->pluck('url')->filter()->values()->all(),
        ];
    }

    public static function website(string $site): array
    {
        $root = rtrim(url('/'), '/');

        return [
            '@type' => 'WebSite',
            '@id' => $root . '/#website',
            'url' => $root . '/',
            'name' => $site,
            'publisher' => ['@id' => $root . '/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('products') . '?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Product                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * @param \Illuminate\Support\Collection $reviews approved ProductReview models (customer relation loaded)
     */
    public static function product(Product $product, Region $region, $reviews, string $site): array
    {
        $url = url()->current();
        $code = $region->current()?->currency_code;
        $fmt = fn($n) => number_format((float) $region->convert((float) $n), 2, '.', '');

        $images = $product->images
            ->map(fn($i) => asset('storage/' . ltrim($i->image, '/')))
            ->values()
            ->all();

        // ---- offers: one Offer, or an AggregateOffer when variants have different prices ----
        $variants = $product->variants->filter(fn($v) => $v->status)->values();
        $prices = $variants->pluck('price')->map(fn($p) => (float) $p)->filter(fn($p) => $p > 0);

        if ($prices->isEmpty()) {
            $low = $high = (float) $product->price;
            $inStock = (int) $product->stock > 0;
        } else {
            $low = $prices->min();
            $high = $prices->max();
            $inStock = $variants->contains(fn($v) => $v->is_available !== false && (int) $v->stock > 0);
        }

        $offer = null;

        if ($code) {
            $common = [
                'priceCurrency' => $code,
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'url' => $url,
                'seller' => ['@type' => 'Organization', 'name' => $site],
            ];

            $offer = abs($low - $high) < 0.005
                ? ['@type' => 'Offer', 'price' => $fmt($low)] + $common
                : [
                    '@type' => 'AggregateOffer',
                    'lowPrice' => $fmt($low),
                    'highPrice' => $fmt($high),
                    'offerCount' => $variants->count(),
                ] + $common;
        }

        // ---- reviews: latest 5, first name + last initial only ----
        $reviewNodes = $reviews->take(5)->map(fn($rv) => [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => self::shortName($rv->customer?->name)],
            'datePublished' => $rv->created_at?->toDateString(),
            'name' => $rv->title ?: null,
            'reviewBody' => trim((string) $rv->review) ?: null,
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => (int) $rv->rating,
                'bestRating' => 5,
                'worstRating' => 1,
            ],
        ])->values()->all();

        $description = Str::limit(trim(strip_tags((string) ($product->short_description ?? ''))), 300, '')
            ?: ($product->meta_description ?: $product->name);

        return [
            '@type' => 'Product',
            '@id' => $url . '#product',
            'name' => $product->name,
            'description' => $description,
            'sku' => $product->sku ?? $variants->first()?->sku,
            'image' => $images,
            'category' => $product->category?->name,
            'brand' => ['@type' => 'Brand', 'name' => $site],
            'url' => $url,
            'aggregateRating' => ($product->reviews_count ?? 0) > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => round((float) $product->avg_rating, 1),
                'reviewCount' => (int) $product->reviews_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
            'review' => $reviewNodes,
            'offers' => $offer,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Category / sub category                                            */
    /* ------------------------------------------------------------------ */

    /**
     * @param \Illuminate\Pagination\LengthAwarePaginator $products items are the toCard() arrays
     */
    public static function category($category, $sub, $products, string $canonical, ?string $description = null): array
    {
        $current = $sub ?? $category;
        $image = $current->image ?: $category->image;
        $offset = ($products->currentPage() - 1) * $products->perPage();

        $items = $products->getCollection()->values()->map(fn($c, $i) => [
            '@type' => 'ListItem',
            'position' => $offset + $i + 1,
            'url' => $c['url'],
            'name' => $c['name'],
        ])->all();

        return [
            '@type' => 'CollectionPage',
            '@id' => $canonical . '#collection',
            'url' => $canonical,
            'name' => $current->name,
            'description' => $description,
            'image' => $image ? asset('storage/' . ltrim($image, '/')) : null,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->total(),
                'itemListElement' => $items,
            ],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  FAQ + Blog                                                         */
    /* ------------------------------------------------------------------ */

    /** @param \Illuminate\Support\Collection $categories FaqCategory models with active faqs loaded */
    public static function faq($categories): ?array
    {
        $questions = $categories->flatMap(fn($c) => $c->faqs)->map(fn($f) => [
            '@type' => 'Question',
            'name' => trim(strip_tags((string) $f->question)),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => trim(strip_tags((string) $f->answer, '<p><br><ul><ol><li><a><b><strong><em>')),
            ],
        ])->values()->all();

        if (!$questions) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $questions,
        ];
    }

    public static function blog(Blog $blog, string $site, ?Setting $g = null): array
    {
        $url = url()->current();

        return [
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'headline' => Str::limit($blog->meta_title ?: $blog->title, 110, ''),
            'description' => $blog->meta_description ?: Str::limit(strip_tags((string) $blog->excerpt), 155),
            'image' => $blog->image_url ?: null,
            'datePublished' => $blog->display_date?->toIso8601String(),
            'dateModified' => ($blog->updated_at ?? $blog->display_date)?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $blog->author ?: $site],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $site,
                'logo' => $g?->header_logo_url ? ['@type' => 'ImageObject', 'url' => $g->header_logo_url] : null,
            ],
        ];
    }

    /* ------------------------------------------------------------------ */

    private static function shortName(?string $full): string
    {
        $parts = preg_split('/\s+/', trim($full ?: 'Customer'));

        return count($parts) > 1
            ? $parts[0] . ' ' . Str::upper(Str::substr(end($parts), 0, 1)) . '.'
            : $parts[0];
    }
}