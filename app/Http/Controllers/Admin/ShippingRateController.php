<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\CountryShippingRate;
use App\Models\ShippingMethod;
use App\Models\ShippingSetting;
use App\Models\ShippingZoneRate;
use App\Services\ShippingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShippingRateController extends Controller
{
    // India is the only country with Local / State / Inter State zones.
    private function indiaCountry(): ?Country
    {
        return Country::enabled()->where('iso2', 'IN')->first();
    }

    // Every enabled country except India (default country included) gets one rate.
    private function otherCountriesQuery(?Country $india)
    {
        return Country::enabled()
            ->when($india, fn($q) => $q->where('id', '!=', $india->id));
    }

    public function index(Request $request)
    {
        $defaultClass = ShippingSetting::first()?->default_class ?: 'weight';
        $requested = $request->query('class');
        $india = $this->indiaCountry();

        return view('admin.shipping-rates.index', [
            'methods' => ShippingMethod::orderBy('sort_order')->get(),
            'india' => $india,
            'default' => Country::default(),
            'otherCountries' => $this->otherCountriesQuery($india)->orderBy('name')->get(),
            'zoneRates' => ShippingZoneRate::all()
                ->keyBy(fn($r) => "{$r->shipping_class}|{$r->shipping_method_id}|{$r->zone}"),
            'countryRates' => CountryShippingRate::all()
                ->keyBy(fn($r) => "{$r->country_id}|{$r->shipping_method_id}|{$r->shipping_class}"),
            'defaultClass' => $defaultClass,
            'activeClass' => in_array($requested, ShippingCalculator::CLASSES, true) ? $requested : $defaultClass,
        ]);
    }

    public function update(Request $request)
    {
        $v = $request->validate([
            'active_class' => 'nullable|in:pcs,weight,dimension',
            'india' => 'nullable|array',
            'india.*.*.*.base' => 'nullable|numeric|min:0',
            'india.*.*.*.extra' => 'nullable|numeric|min:0',
            'countries' => 'nullable|array',
            'countries.*.*.*.base' => 'nullable|numeric|min:0',
            'countries.*.*.*.extra' => 'nullable|numeric|min:0',
        ]);

        $india = $this->indiaCountry();
        $methodIds = ShippingMethod::pluck('id')->map(fn($i) => (int) $i)->all();
        $countryIds = $this->otherCountriesQuery($india)->pluck('id')->map(fn($i) => (int) $i)->all();

        DB::transaction(function () use ($v, $india, $methodIds, $countryIds) {
            // India only: class x method x zone
            if ($india) {
                foreach ($v['india'] ?? [] as $class => $byMethod) {
                    if (!in_array($class, ShippingCalculator::CLASSES, true)) {
                        continue;
                    }
                    foreach ($byMethod as $mid => $byZone) {
                        if (!in_array((int) $mid, $methodIds, true)) {
                            continue;
                        }
                        foreach ($byZone as $zone => $f) {
                            if (!in_array($zone, ['local', 'state', 'inter'], true)) {
                                continue;
                            }
                            ShippingZoneRate::updateOrCreate(
                                ['shipping_class' => $class, 'shipping_method_id' => $mid, 'zone' => $zone],
                                ['base_charge' => $f['base'] ?? 0, 'extra_charge' => $f['extra'] ?? 0]
                            );
                        }
                    }
                }
            }

            // All other countries (incl. a non-India default): class x country x method.
            // Empty Base = not available.
            foreach ($v['countries'] ?? [] as $class => $byCountry) {
                if (!in_array($class, ShippingCalculator::CLASSES, true)) {
                    continue;
                }
                foreach ($byCountry as $cid => $byMethod) {
                    if (!in_array((int) $cid, $countryIds, true)) {
                        continue;
                    }
                    foreach ($byMethod as $mid => $f) {
                        if (!in_array((int) $mid, $methodIds, true)) {
                            continue;
                        }

                        $key = ['country_id' => $cid, 'shipping_method_id' => $mid, 'shipping_class' => $class];

                        if (filled($f['base'] ?? null)) {
                            CountryShippingRate::updateOrCreate($key, [
                                'base_charge' => $f['base'],
                                'extra_charge' => filled($f['extra'] ?? null) ? $f['extra'] : 0,
                            ]);
                        } else {
                            CountryShippingRate::where($key)->delete();
                        }
                    }
                }
            }
        });

        $redirect = redirect()
            ->route('admin.shipping-rates.index', ['class' => $v['active_class'] ?? null])
            ->with('success', 'Shipping rates saved.');

        $noRate = $this->otherCountriesQuery($india)->whereDoesntHave('shippingRates')->pluck('name');

        if ($noRate->isNotEmpty()) {
            $redirect->with('warning', 'No shipping rate set for: ' . $noRate->implode(', ')
                . '. Customers there cannot place orders until a rate is set.');
        }

        return $redirect;
    }
}