<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\HomeCard;
use App\Models\ShippingSetting;

/**
 * Data for the storefront offer popup (layouts/app.blade.php).
 * Returns null when there is no live coupon, so the popup is not rendered at all.
 */
class OfferPopup
{
    private static $cache = false;

    public static function build(): ?array
    {
        if (self::$cache !== false) {
            return self::$cache;
        }

        $coupon = Coupon::available()->latest('id')->first();

        if (!$coupon) {
            return self::$cache = null;
        }

        $region = app(Region::class);

        $v = rtrim(rtrim(number_format((float) $coupon->discount_value, 2, '.', ''), '0'), '.');
        $amount = $coupon->is_percent ? "{$v}%" : $region->format($coupon->discount_value);

        // free shipping only applies in the default currency (same rule as the product page)
        $cur = $region->current();
        $threshold = ($cur && !$cur->is_default)
            ? 0.0
            : (float) (ShippingSetting::first()?->free_delivery_threshold ?? 0);

        $image = HomeCard::active()->section('offer')->ordered()->first()?->image_url;

        return self::$cache = [
            'code' => $coupon->code,
            'amount' => $amount,                                   // "10%" or "₹500"
            'desc' => filled($coupon->offer_text) ? trim($coupon->offer_text) : null,
            'free_ship' => $threshold > 0 ? $region->format($threshold) : null,
            'image' => $image ?: null,
        ];
    }
}