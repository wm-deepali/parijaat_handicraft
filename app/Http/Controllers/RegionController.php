<?php

namespace App\Http\Controllers;

use App\Support\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class RegionController extends Controller
{
    public function set(Request $request, Region $region)
    {
        $data = $request->validate(['country' => 'required|string|size:2']);

        $country = $region->options()->firstWhere('iso2', strtoupper($data['country']));
        $previous = $region->current()?->iso2;

        if ($country) {
            Cookie::queue('country', $country->iso2, 60 * 24 * 365);   // 1 saal

            // guest ka saved address purane country ke state/city ids ka hai, ab galat hoga
            if ($previous !== $country->iso2) {
                session()->forget('guest_checkout_address');
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => (bool) $country,
                'country' => $country?->iso2,
                'message' => $country ? null : 'This country is not available.',
            ], $country ? 200 : 422);
        }

        return back();
    }
}