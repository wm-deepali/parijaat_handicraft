<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Country;
use App\Models\CountryShippingRate;
use App\Models\CustomerAddress;
use App\Models\InvoiceSetting;
use App\Models\ShippingMethod;
use App\Models\ShippingSetting;
use App\Models\ShippingZoneRate;
use App\Support\Region;
use Illuminate\Support\Collection;

class ShippingCalculator
{
    public const CLASSES = ['pcs', 'weight', 'dimension'];

    /** India is the only country with Local / State / Inter State zones. */
    public static function isIndia(?Country $country): bool
    {
        return $country && strtoupper((string) $country->iso2) === 'IN';
    }

    /**
     * Charge for the cart's selected delivery method ($cart->shipping_method), or $methodCode if given.
     * Keys: charge, known, free, zone, method, name, note, min_days, max_days.
     * An unknown / unavailable method falls back to Standard.
     */
    public static function forCart(Cart $cart, ?float $payable = null, ?string $methodCode = null): array
    {
        $country = app(Region::class)->current();
        $methods = self::methods($country);

        $method = $methods->firstWhere('code', $methodCode ?: ($cart->shipping_method ?: ShippingMethod::STANDARD))
            ?? $methods->firstWhere('code', ShippingMethod::STANDARD)
            ?? $methods->first();

        if (!$method) {
            return self::result(0, false);
        }

        return self::compute($cart, $payable, $country, $method);
    }

    /** One result per delivery method the customer can choose (checkout radio list). */
    public static function options(Cart $cart, ?float $payable = null): array
    {
        $country = app(Region::class)->current();

        return self::methods($country)
            ->map(fn($m) => self::compute($cart, $payable, $country, $m))
            ->all();
    }

    /**
     * Active methods available for this country.
     * India: all active methods.
     * Any other country (even the default one): only methods that have a rate saved on the Shipping Rates page.
     */
    public static function methods(?Country $country): Collection
    {
        $all = ShippingMethod::active()->orderBy('sort_order')->get();

        if ($country && !self::isIndia($country)) {
            $priced = CountryShippingRate::where('country_id', $country->id)
                ->pluck('shipping_method_id')
                ->unique();

            return $all->filter(fn($m) => $priced->contains($m->id))->values();
        }

        return $all;
    }

    protected static function compute(Cart $cart, ?float $payable, ?Country $country, ShippingMethod $method): array
    {
        $s = ShippingSetting::first();
        $isIntl = $country && !self::isIndia($country);

        // Basis for free delivery: items total minus coupon discount (default currency)
        $payable ??= max(0, (float) $cart->items()->sum('total') - (float) $cart->discount);

        // Free Standard Delivery: one universal amount (default currency), same for every country.
        // Expedited is always charged.
        if (
            $s
            && $method->code === ShippingMethod::STANDARD
            && $s->free_delivery_threshold > 0
            && $payable >= (float) $s->free_delivery_threshold
        ) {
            return self::result(0, true, true, $isIntl ? 'intl' : null, $method);
        }

        if ($isIntl) {
            // every non-India country: one rate per country, no state / inter-state split
            $zone = 'intl';
            $rates = CountryShippingRate::where('country_id', $country->id)
                ->where('shipping_method_id', $method->id)
                ->get()
                ->keyBy('shipping_class');
            $s ??= new ShippingSetting();
        } else {
            // India: Local / State / Inter State
            if (!$s) {
                return self::result(0, true, false, null, $method);
            }

            $address = self::addressFor($cart);

            if (!$address) {
                return self::result(0, false, false, null, $method);
            }

            $zone = self::zone($address);
            $rates = ShippingZoneRate::where('shipping_method_id', $method->id)
                ->where('zone', $zone)
                ->get()
                ->keyBy('shipping_class');
        }

        $cart->load('items.product.category', 'items.product.subcategory');
        $items = $cart->items->filter(fn($i) => $i->product);

        // Every shipping class in the cart is charged on its own, charges are added.
        $charge = 0.0;
        $missing = false;

        foreach ($items->groupBy(fn($i) => self::classOf($i, $s)) as $class => $group) {
            $rate = $rates->get($class);

            if (!$rate) {
                $missing = $missing || $isIntl;   // abroad: no rate for this class = cannot ship
                continue;
            }

            $charge += self::chargeFor($class, $group, $s, $rate);
        }

        return self::result($charge, !$missing, false, $zone, $method);
    }

    /** Category -> shipping class mapping plugs in here later; for now every item uses the default class. */
    /** Sub category class first, then the parent category's class, then the default class. */
    protected static function classOf($item, ShippingSetting $s): string
    {
        $p = $item->product;
        $class = $p->subcategory->shipping_class ?? $p->category->shipping_class ?? null;

        if (in_array($class, self::CLASSES, true)) {
            return $class;
        }

        return in_array($s->default_class, self::CLASSES, true) ? $s->default_class : 'weight';
    }

    /** $rate is a ShippingZoneRate or a CountryShippingRate (both have base_charge / extra_charge). */
    protected static function chargeFor(string $class, Collection $items, ShippingSetting $s, $rate): float
    {
        $base = (float) $rate->base_charge;
        $extra = (float) $rate->extra_charge;

        switch ($class) {
            case 'pcs':
                $pcs = (int) $items->sum('quantity');
                return $base + max(0, $pcs - (int) $s->min_pcs) * $extra;

            case 'dimension':
                // chargeable weight per unit = bigger of actual and volumetric weight (L x W x H cm / divisor)
                $div = max(1, (int) ($s->dim_divisor ?: 5000));
                $grams = $items->sum(function ($i) use ($div) {
                    $p = $i->product;
                    $volumetric = ((float) $p->length * (float) $p->width * (float) $p->height) / $div * 1000;

                    return max((float) $p->weight, $volumetric) * $i->quantity;
                });
                $step = (int) ($s->dim_step ?: 500);
                $steps = (int) ceil(max(0, $grams - (int) $s->dim_min_weight) / $step);
                return $base + $steps * $extra;

            default: // weight (grams)
                $grams = (int) $items->sum(fn($i) => (int) ($i->product->weight ?? 0) * $i->quantity);
                $step = (int) ($s->weight_step ?: 500);
                $steps = (int) ceil(max(0, $grams - (int) $s->min_weight) / $step);
                return $base + $steps * $extra;
        }
    }

    /** Customer ka default address; guest ke liye checkout page ne jo address session me rakha hai. */
    protected static function addressFor(Cart $cart): ?CustomerAddress
    {
        if ($cart->customer_id) {
            return CustomerAddress::where('customer_id', $cart->customer_id)->where('is_default', 1)->first();
        }

        $g = request()->hasSession() ? session('guest_checkout_address') : null;

        if (!$g || empty($g['state_id'])) {
            return null;
        }

        return (new CustomerAddress())->forceFill([
            'state_id' => $g['state_id'],
            'city_id' => $g['city_id'] ?? null,
        ]);
    }

    protected static function zone(CustomerAddress $address): string
    {
        $company = InvoiceSetting::first();

        if (!$company || !$company->company_state) {
            return 'state';
        }
        if ((int) $address->state_id !== (int) $company->company_state) {
            return 'inter';
        }

        return (int) $address->city_id === (int) $company->company_city ? 'local' : 'state';
    }

    protected static function result(float $charge, bool $known, bool $free = false, ?string $zone = null, ?ShippingMethod $m = null): array
    {
        return [
            'charge' => round($charge, 2),
            'known' => $known,
            'free' => $free,
            'zone' => $zone,
            'method' => $m?->code,
            'name' => $m?->name,
            'note' => $m?->note,
            'min_days' => (int) ($m?->min_days ?? 0),
            'max_days' => (int) ($m?->max_days ?? 0),
        ];
    }
}