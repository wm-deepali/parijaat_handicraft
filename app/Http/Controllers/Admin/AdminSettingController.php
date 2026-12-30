<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\City;
use App\Models\State;
use App\Models\Setting;
use App\Models\Courier;
use App\Models\TaxClass;
use App\Models\SmtpSetting;
use Illuminate\Http\Request;
use App\Models\GoogleSetting;
use App\Models\PaymentSetting;
use App\Models\InvoiceSetting;
use App\Models\ShippingSetting;
use App\Models\ShippingMethod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminSettingController extends Controller
{
    // ðŸ”¹ Show form
    public function index(Request $request)
    {
        $states = State::all();
        $general = Setting::first();
        $smtp = SmtpSetting::first();
        $payment = PaymentSetting::first();
        $couriers = Courier::latest()->get();
        $shipping = ShippingSetting::first();
        $google_setting = GoogleSetting::current();
        $invoice_setting = InvoiceSetting::first();
        $taxClasses = TaxClass::orderBy('name')->get();
        $shippingMethods = ShippingMethod::orderBy('sort_order')->get();
        $brands = Brand::where('status', 1)->orderBy('name')->get();
        $activeTab = $request->tab ?? 'general';

        return view(
            'admin.admin-settings.index',
            compact(
                'smtp',
                'payment',
                'general',
                'states',
                'couriers',
                'shipping',
                'activeTab',
                'google_setting',
                'invoice_setting',
                'taxClasses',
                'shippingMethods',
                'brands'
            )
        );
    }

    public function invoiceSettingStore(Request $request)
    {
        $rules = [
            // Company
            'company_name' => 'required|string|max:255',
            'company_address' => 'required|string',
            'company_state' => 'required|exists:states,id',
            'company_city' => 'required|exists:cities,id',
            'company_pincode' => 'required|string|max:10',
            'company_phone' => 'nullable|string|max:20',
            'company_email' => 'nullable|email|max:255',
            // Invoice
            'invoice_prefix' => 'required|string|max:20',
            'invoice_serial' => 'required|integer|min:1',
            'export_invoice_prefix' => 'required|string|max:20|different:invoice_prefix',
            'export_invoice_serial' => 'required|integer|min:1',
            'invoice_year_format' => 'nullable|in:none,slash,year',
            'invoice_separator' => 'nullable|string|max:5',
            'invoice_date_format' => 'nullable|in:d/m/Y,d M Y,m-d-Y',
            // Tax
            'tax_type' => 'nullable|in:inclusive,exclusive',
            'business_type' => 'nullable|in:registered,unregistered',
            // Footer
            'terms_conditions' => 'nullable|string',
        ];

        $registered = $request->business_type == 'registered';

        if ($registered) {
            $rules['company_gstin'] = 'required|string|max:15';
            $rules['company_pan'] = 'required|string|max:10';
            $rules['classes'] = 'required|array|min:1';
            $rules['classes.*.name'] = 'required|string|max:100';
            $rules['classes.*.gst_rate'] = 'required|numeric|min:0|max:100';
            $rules['default_class'] = 'required';
        }

        $validated = $request->validate($rules);

        // Tax classes ko InvoiceSetting ke data se alag karo
        $classes = $validated['classes'] ?? [];
        $defaultKey = (string) ($validated['default_class'] ?? '');
        unset($validated['classes'], $validated['default_class']);

        $removeIds = collect();

        if ($registered) {
            if (!array_key_exists($defaultKey, $classes)) {
                return back()->withInput()->withErrors(['Please select a Default tax class.']);
            }

            $names = collect($classes)->pluck('name')->map(fn($n) => mb_strtolower(trim($n)));
            if ($names->count() !== $names->unique()->count()) {
                return back()->withInput()->withErrors(['Tax class names must be unique.']);
            }

            // jo class list se hata di gayi hai, wo agar use me hai to delete nahi hogi
            $keepIds = collect(array_keys($classes))->filter(fn($k) => is_numeric($k))->map(fn($k) => (int) $k);
            $removed = TaxClass::whereNotIn('id', $keepIds)->withCount(['categories', 'products'])->get();

            foreach ($removed as $r) {
                if ($r->categories_count || $r->products_count) {
                    return back()->withInput()->withErrors(["Tax class '{$r->name}' is used by categories/products. Change them first, then remove it."]);
                }
            }
            $removeIds = $removed->pluck('id');
        }

        // Checkboxes
        $validated['show_gst_breakup'] = $request->has('show_gst_breakup');
        $validated['auto_generate_invoice'] = $request->has('auto_generate_invoice');
        $validated['email_invoice_customer'] = $request->has('email_invoice_customer');

        // Unregistered Business
        if (!$registered) {
            $validated['company_gstin'] = null;
            $validated['company_pan'] = null;
            $validated['cgst'] = 0;
            $validated['sgst'] = 0;
            $validated['igst'] = 0;
            $validated['show_gst_breakup'] = 0;
        }

        // Logo Upload
        if ($request->hasFile('company_logo')) {
            $validated['company_logo'] = $request->file('company_logo')->store('company', 'public');
        }

        DB::transaction(function () use ($validated, $classes, $defaultKey, $removeIds) {
            InvoiceSetting::updateOrCreate(['id' => 1], $validated);

            foreach ($classes as $key => $row) {
                $data = [
                    'name' => trim($row['name']),
                    'gst_rate' => $row['gst_rate'],
                    'is_default' => (string) $key === $defaultKey,
                ];

                if (is_numeric($key)) {
                    TaxClass::whereKey($key)->update($data);
                } else {
                    TaxClass::create($data);
                }
            }

            if ($removeIds->isNotEmpty()) {
                TaxClass::whereIn('id', $removeIds)->delete();
            }
        });

        return redirect()
            ->route('admin.admin-setting.index', ['tab' => 'gst'])
            ->with('success', 'Invoice & GST settings updated successfully.');
    }

    public static function generateInvoiceNumber(string $type = 'india')
    {
        return DB::transaction(function () use ($type) {
            $setting = InvoiceSetting::lockForUpdate()->first();

            $isExport = $type === 'export';
            $prefixCol = $isExport ? 'export_invoice_prefix' : 'invoice_prefix';
            $serialCol = $isExport ? 'export_invoice_serial' : 'invoice_serial';

            if (!$setting) {
                return ($isExport ? 'EXP' : 'INV') . '/00001';
            }

            $serial = (int) ($setting->{$serialCol} ?: 1);

            // Financial year: April se March (Jan-Mar me pichla saal start hota hai)
            $fyStart = now()->month >= 4 ? now()->year : now()->year - 1;
            $fyEnd = substr((string) ($fyStart + 1), -2);

            $yearPart = match ($setting->invoice_year_format) {
                'slash' => $fyStart . '-' . $fyEnd,
                'year' => (string) $fyStart,
                default => '',
            };

            $parts = [];
            if (!empty($setting->{$prefixCol})) {
                $parts[] = $setting->{$prefixCol};
            }
            if ($yearPart !== '') {
                $parts[] = $yearPart;
            }
            $parts[] = str_pad($serial, 5, '0', STR_PAD_LEFT);

            $invoiceNumber = implode($setting->invoice_separator ?: '/', $parts);

            $setting->increment($serialCol);

            return $invoiceNumber;
        });
    }

    public function getCities(Request $request)
    {
        return City::where('state_id', $request->state_id)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function smtpSettingStore(Request $request)
    {
        $validated = $request->validate([
            'smtp_host' => 'required|string|max:255',
            'smtp_port' => 'required|integer',
            'smtp_username' => 'required|string|max:255',
            'smtp_password' => 'required|string',
            'smtp_encryption' => 'required|in:tls,ssl,none',
            'from_name' => 'nullable|string|max:255',
            'from_email' => 'nullable|email|max:255',
            'reply_to_name' => 'nullable|string|max:255',
            'reply_to_email' => 'nullable|email|max:255',
        ]);

        $validated['order_confirmation']
            = $request->has('order_confirmation');
        $validated['order_shipped']
            = $request->has('order_shipped');
        $validated['order_delivered']
            = $request->has('order_delivered');
        $validated['password_reset']
            = $request->has('password_reset');
        $validated['new_order_alert']
            = $request->has('new_order_alert');
        $validated['low_stock_alert']
            = $request->has('low_stock_alert');

        SmtpSetting::updateOrCreate(
            ['id' => 1],
            $validated
        );

        return back()->with(
            'success',
            'SMTP settings saved successfully.'
        );
    }

    public function paymentSettingStore(Request $request)
    {
        $validated = $request->validate([
            'active_gateway' => 'required|in:cashfree,razorpay',

            'cf_test_app_id' => 'nullable|string|max:255',
            'cf_test_secret' => 'nullable|string',
            'cf_live_app_id' => 'nullable|string|max:255',
            'cf_live_secret' => 'nullable|string',

            'test_key_id' => 'nullable|string|max:255',
            'test_key_secret' => 'nullable|string',
            'live_key_id' => 'nullable|string|max:255',
            'live_key_secret' => 'nullable|string',
            'test_webhook_secret' => 'nullable|string|max:255',
            'live_webhook_secret' => 'nullable|string|max:255',
        ]);

        // blank secret = keep the saved one
        foreach (['cf_test_secret', 'cf_live_secret', 'test_key_secret', 'live_key_secret', 'test_webhook_secret', 'live_webhook_secret'] as $field) {
            if (blank($validated[$field] ?? null)) {
                unset($validated[$field]);
            }
        }

        $validated['live_mode'] = $request->has('live_mode');

        // the selected gateway must have keys for the selected mode
        $mode = $validated['live_mode'] ? 'live' : 'test';
        $required = $validated['active_gateway'] === 'razorpay'
            ? ["{$mode}_key_id", "{$mode}_key_secret"]
            : ["cf_{$mode}_app_id", "cf_{$mode}_secret"];

        $current = PaymentSetting::first();

        foreach ($required as $field) {
            // secrets fall back to the saved value, ids must be in the form
            $value = array_key_exists($field, $validated) ? $validated[$field] : $current?->{$field};

            if (blank($value)) {
                return back()->withInput()->withErrors([
                    'Enter the ' . ucfirst($mode) . ' keys for ' . ucfirst($validated['active_gateway']) . ' before enabling it.',
                ]);
            }
        }

        PaymentSetting::updateOrCreate(['id' => 1], $validated);

        return redirect()
            ->route('admin.admin-setting.index', ['tab' => 'payment'])
            ->with('success', 'Payment settings saved successfully.');
    }

    public function generalSettingStore(Request $request)
    {
        $general = Setting::first();

        $validated = $request->validate([
            'site_name' => 'nullable|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'admin_email' => 'nullable|email|max:255',
            'support_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'business_address' => 'nullable|string',
            'business_hours' => 'nullable|string|max:500',
            'google_map_url' => 'nullable|string|max:2000',
            'footer_description' => 'nullable|string',
            'facebook' => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'twitter' => 'nullable|url|max:255',
            'linkedin' => 'nullable|url|max:255',
            'youtube' => 'nullable|url|max:255',
            'pinterest' => 'nullable|url|max:255',
            'currency' => 'nullable|string|max:10',
            'currency_symbol' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:100',
            'header_logo' => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'footer_logo' => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'favicon' => 'nullable|image|mimes:jpg,jpeg,png,ico,webp|max:1024',
            'admin_login_logo' => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'admin_dashboard_logo' => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'shipping_delivery' => 'nullable|string',
            'returns_exchange' => 'nullable|string',
            'default_brand_id' => 'nullable|exists:brands,id',
        ]);

        if (
            !empty($validated['google_map_url'])
            && preg_match('/src=["\']([^"\']+)["\']/', $validated['google_map_url'], $m)
        ) {
            $validated['google_map_url'] = html_entity_decode($m[1]);
        }

        $validated['maintenance_mode'] = $request->has('maintenance_mode');
        $validated['product_reviews'] = $request->has('product_reviews');
        $validated['wishlist'] = $request->has('wishlist');
        $validated['stock_alerts'] = $request->has('stock_alerts');
        $validated['cod_enabled'] = $request->has('cod_enabled');

        // Header Logo
        if ($request->hasFile('header_logo')) {
            if ($general && $general->header_logo && Storage::disk('public')->exists($general->header_logo)) {
                Storage::disk('public')->delete($general->header_logo);
            }
            $validated['header_logo'] = $request->file('header_logo')->store('settings', 'public');
        }

        // Footer Logo
        if ($request->hasFile('footer_logo')) {
            if ($general && $general->footer_logo && Storage::disk('public')->exists($general->footer_logo)) {
                Storage::disk('public')->delete($general->footer_logo);
            }
            $validated['footer_logo'] = $request->file('footer_logo')->store('settings', 'public');
        }

        // Favicon
        if ($request->hasFile('favicon')) {
            if ($general && $general->favicon && Storage::disk('public')->exists($general->favicon)) {
                Storage::disk('public')->delete($general->favicon);
            }
            $validated['favicon'] = $request->file('favicon')->store('settings', 'public');
        }

        // Admin Login Page Logo
        if ($request->hasFile('admin_login_logo')) {
            if ($general && $general->admin_login_logo && Storage::disk('public')->exists($general->admin_login_logo)) {
                Storage::disk('public')->delete($general->admin_login_logo);
            }
            $validated['admin_login_logo'] = $request->file('admin_login_logo')->store('settings', 'public');
        }

        // Admin Dashboard Logo
        if ($request->hasFile('admin_dashboard_logo')) {
            if ($general && $general->admin_dashboard_logo && Storage::disk('public')->exists($general->admin_dashboard_logo)) {
                Storage::disk('public')->delete($general->admin_dashboard_logo);
            }
            $validated['admin_dashboard_logo'] = $request->file('admin_dashboard_logo')->store('settings', 'public');
        }

        Setting::updateOrCreate(
            ['id' => 1],
            $validated
        );

        return back()->with(
            'success',
            'General settings updated successfully.'
        );
    }

    public function courierStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'website_url' => 'nullable|url|max:255',
        ]);

        $validated['is_active'] =
            $request->has('is_active');

        Courier::updateOrCreate(
            ['id' => $request->id],
            $validated
        );

        return redirect()
            ->route(
                'admin.admin-setting.index',
                ['tab' => 'couriers']
            )
            ->with(
                'success',
                'Courier saved successfully.'
            );
    }

    public function courierDelete(Courier $courier)
    {
        $courier->delete();

        return redirect()
            ->route(
                'admin.admin-setting.index',
                ['tab' => 'couriers']
            )
            ->with(
                'success',
                'Courier deleted successfully.'
            );
    }

    public function googleSettingStore(Request $request)
    {
        $request->validate([
            'gtm_container_id' => 'nullable|string|max:50',
            'ga4_measurement_id' => 'nullable|string|max:50',
            'gads_conversion_id' => 'nullable|string|max:50',
            'meta_pixel_id' => 'nullable|string|max:50',
            'gsc_verify_method' => 'nullable|in:meta,file,dns',
            'gads_currency' => 'nullable|string|max:5',
        ]);

        $checkboxFields = [
            'gtm_enabled',
            'gtm_all_pages',
            'gtm_datalayer_events',
            'ga4_enabled',
            'ga4_ev_view_item',
            'ga4_ev_add_to_cart',
            'ga4_ev_remove_from_cart',
            'ga4_ev_begin_checkout',
            'ga4_ev_add_payment',
            'ga4_ev_purchase',
            'ga4_ev_refund',
            'ga4_ev_search',
            'ga4_ev_login',
            'ga4_ev_sign_up',
            'gads_enabled',
            'gads_enhanced_conversions',
            'gads_send_order_value',
            'gsc_auto_sitemap',
            'meta_enabled',
            'meta_ev_page_view',
            'meta_ev_view_content',
            'meta_ev_add_to_cart',
            'meta_ev_add_to_wishlist',
            'meta_ev_initiate_checkout',
            'meta_ev_add_payment',
            'meta_ev_purchase',
            'meta_ev_lead',
            'meta_ev_complete_reg',
            'meta_ev_search',
            'meta_advanced_matching',
        ];

        $data = $request->except(['_token']);

        foreach ($checkboxFields as $field) {
            $data[$field] = $request->boolean($field);
        }

        GoogleSetting::updateOrCreate(['id' => 1], $data);

        return redirect()
            ->route('admin.admin-setting.index', ['tab' => 'tracking'])
            ->with('success', 'Tracking settings saved successfully.');
    }


    public function shippingSettingStore(Request $request)
    {
        $v = $request->validate([
            'default_class' => 'required|in:pcs,weight,dimension',
            'free_delivery_threshold' => 'nullable|numeric|min:0',
            'min_pcs' => 'nullable|integer|min:1',
            'min_weight' => 'nullable|integer|min:0',
            'weight_step' => 'nullable|in:100,200,250,500,1000',
            'dim_divisor' => 'nullable|integer|min:1000|max:100000',
            'dim_min_weight' => 'nullable|integer|min:0',
            'dim_step' => 'nullable|in:100,200,250,500,1000',

            'methods' => 'required|array',
            'methods.*.name' => 'required|string|max:60',
            'methods.*.note' => 'nullable|string|max:120',
            'methods.*.min_days' => 'required|integer|min:0|max:365',
            'methods.*.max_days' => 'required|integer|min:0|max:365',
        ]);

        foreach ($v['methods'] as $m) {
            if ((int) $m['max_days'] < (int) $m['min_days']) {
                return back()->withInput()->withErrors(["Max days cannot be less than min days for {$m['name']}."]);
            }
        }

        $methodIds = ShippingMethod::pluck('id')->map(fn($i) => (int) $i)->all();

        DB::transaction(function () use ($request, $v, $methodIds) {
            ShippingSetting::updateOrCreate(['id' => 1], [
                'default_class' => $v['default_class'],
                'free_delivery_threshold' => $v['free_delivery_threshold'] ?? null,
                'min_pcs' => $v['min_pcs'] ?? null,
                'min_weight' => $v['min_weight'] ?? null,
                'weight_step' => $v['weight_step'] ?? 500,
                'dim_divisor' => $v['dim_divisor'] ?? 5000,
                'dim_min_weight' => $v['dim_min_weight'] ?? null,
                'dim_step' => $v['dim_step'] ?? 500,
            ]);

            foreach ($v['methods'] as $id => $m) {
                if (!in_array((int) $id, $methodIds, true)) {
                    continue;
                }

                $isStandard = ShippingMethod::whereKey($id)->value('code') === ShippingMethod::STANDARD;

                ShippingMethod::whereKey($id)->update([
                    'name' => trim($m['name']),
                    'note' => $m['note'] ?? null,
                    'min_days' => $m['min_days'],
                    'max_days' => $m['max_days'],
                    'is_active' => $isStandard ? true : $request->boolean("methods.$id.is_active"),
                ]);
            }
        });

        return redirect()
            ->route('admin.admin-setting.index', ['tab' => 'shipping'])
            ->with('success', 'Shipping settings saved successfully.');
    }

}