<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageBanner extends Model
{
    /** Rows that only carry an image (title/subtitle are not used). */
    public const IMAGE_ONLY = ['default', 'blog-detail'];

    protected $fillable = ['key', 'label', 'title', 'subtitle', 'image'];

    /** All banners, loaded once per request. */
    public static function forKey(string $key): ?self
    {
        static $all = null;

        $all ??= static::all()->keyBy('key');

        return $all[$key] ?? null;
    }

    /** Image used when a page has no banner image of its own. */
    public static function fallbackImage(): ?string
    {
        return static::forKey('default')?->image_url;
    }

    public function getImageOnlyAttribute(): bool
    {
        return in_array($this->key, self::IMAGE_ONLY, true);
    }

    /** Accepts a storage path, a public asset path (assets/...) or a full URL. */
    public function getImageUrlAttribute(): ?string
    {
        $p = trim((string) $this->image);

        if ($p === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $p)) {
            return $p;
        }

        if (str_starts_with($p, 'assets/')) {
            return asset($p);
        }

        return asset('storage/' . ltrim($p, '/'));
    }
}