<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\City;
use App\Models\Order;
use Razorpay\Api\Api;
use App\Models\State;
use App\Models\Setting;
use App\Models\OrderItem;
use App\Support\Region;
use Illuminate\Http\Request;
use App\Models\PaymentSetting;
use App\Models\CustomerAddress;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Services\StockAlertService;
use App\Services\ShippingCalculator;
use Illuminate\Support\Facades\Log;
use App\Services\Tracking\CartTracker;
// use Razorpay\Api\Api;   // Razorpay disabled for now
use App\Services\CashfreeService;
use App\Models\Country;
use Illuminate\Support\Facades\Cookie;

use App\Traits\FinalizesOrderPayment;

class CheckoutController extends Controller
{
    use FinalizesOrderPayment;

    // Inject in constructor
    public function __construct(protected StockAlertService $alertService)
    {
    }

    /** COD sirf tab jab admin ne enable kiya ho AUR customer default country me ho. */
    /** COD tab jab global switch on ho AUR selected country me COD enabled ho. */
    private function codAllowed(): bool
    {
        if (!optional(Setting::first())->cod_enabled) {
            return false;                       // master switch off
        }

        $country = app(Region::class)->current() ?? Country::default();

        return (bool) $country?->allowsCod();
    }

    public function checkout()
    {
        $customer = auth('customer')->user(); // null for guests

        $cartQuery = Cart::query();

        $cart = $customer
            ? $cartQuery->where('customer_id', $customer->id)->first()
            : $cartQuery->where('session_id', session()->getId())->whereNull('customer_id')->first();

        if (!$cart || !$cart->items()->exists()) {
            $paid = $customer
                ? Order::where('customer_id', $customer->id)
                    ->where('id', session('pending_order_id'))
                    ->where('payment_status', 'paid')
                    ->first()
                : null;

            if ($paid) {
                return redirect()->route('order.success', $paid->id);
            }

            return redirect()->route('cart')->with('error', 'Your cart is empty.');
        }

        // Totals use the current default address (GST + shipping zone) and the selected country
        $cart->recalculateTotals();
        $cart->refresh();

        // Load relations AFTER refresh(), because refresh() drops loaded relations
        $cart->load([
            'items.product.images',
            'items.product.category',
            'items.priceVariant',
            'items.stockVariant',
            'items.imageVariant.images',
            'items.addons',
        ]);

        CartTracker::track('checkout_viewed', $cart, [], 30); // no duplicate on refresh

        $country = app(Region::class)->current();

        $addresses = $customer
            ? $customer->addresses()->with(['state', 'city'])->orderByDesc('is_default')->get()
            : collect();

        // sirf selected country ke addresses
        if ($country) {
            $addresses = $addresses
                ->filter(fn($a) => strcasecmp(trim((string) $a->country), $country->name) === 0)
                ->values();
        }

        $defaultAddress = $addresses->firstWhere('is_default', true);

        $states = State::when($country, fn($q) => $q->where('country_id', $country->id))
            ->orderBy('name')
            ->get();

        $beginCheckoutScript = \App\Services\Tracking\PixelTracker::beginCheckoutScript($cart);

        $summary = \App\Services\CartSummary::for($cart);
        $payable = max(0, (float) $cart->items()->sum('total') - (float) $cart->discount);
        $shippingOptions = ShippingCalculator::options($cart, $payable);
        $shipSelected = ShippingCalculator::forCart($cart, $payable)['method'] ?? null;

        $codEnabled = $this->codAllowed();

        return view(
            'front-pages.checkout',
            compact('cart', 'customer', 'addresses', 'defaultAddress', 'states', 'beginCheckoutScript', 'summary', 'codEnabled', 'country', 'shippingOptions', 'shipSelected')
        );
    }

    public function setShippingMethod(Request $request)
    {
        $request->validate(['method' => 'required|string|exists:shipping_methods,code']);

        $customer = auth('customer')->user();

        $cart = $customer
            ? Cart::where('customer_id', $customer->id)->first()
            : Cart::where('session_id', session()->getId())->whereNull('customer_id')->first();

        if (!$cart) {
            return response()->json(['success' => false, 'message' => 'Your cart is empty.'], 422);
        }

        $allowed = ShippingCalculator::methods(app(Region::class)->current())->pluck('code');

        if (!$allowed->contains($request->method)) {
            return response()->json(['success' => false, 'message' => 'This delivery option is not available.'], 422);
        }

        $cart->update(['shipping_method' => $request->method]);
        $cart->recalculateTotals();

        return response()->json(['success' => true]);
    }

    public function cities(State $state)
    {
        return response()->json(
            City::where('state_id', $state->id)->orderBy('name')->get(['id', 'name'])
        );
    }

    public function countryStates(string $iso)
    {
        $country = app(Region::class)->options()->firstWhere('iso2', strtoupper($iso));

        abort_unless($country, 404);

        return response()->json(
            State::where('country_id', $country->id)->orderBy('name')->get(['id', 'name'])
        );
    }

    /** Form me chuna hua country (sirf enabled), warna header wala current country. */
    private function addressCountry(?Request $request = null): ?Country
    {
        $region = app(Region::class);
        $iso = strtoupper((string) $request?->input('country'));

        return ($iso !== '' ? $region->options()->firstWhere('iso2', $iso) : null)
            ?? $region->current();
    }

    /** Address ka country header wale country se alag ho to header (cookie) bhi usi par shift ho. */
    private function rememberCountry(?Country $country): void
    {
        if ($country && $country->iso2 !== app(Region::class)->current()?->iso2) {
            Cookie::queue('country', $country->iso2, 60 * 24 * 365);
        }
    }

    private function addressRules(Request $request): array
    {
        $country = $this->addressCountry($request);
        $isIndia = !$country || $country->iso2 === 'IN';

        $stateExists = Rule::exists('states', 'id');
        if ($country) {
            $stateExists = $stateExists->where('country_id', $country->id);
        }

        return [
            'country' => ['nullable', 'string', 'size:2', Rule::in(app(Region::class)->options()->pluck('iso2')->all())],
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => ['required', $isIndia ? 'regex:/^([6-9]\d{9}|\+(?!91)\d{7,15})$/' : 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'address_line_1' => 'required|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'state_id' => ['required', $stateExists],
            'city_id' => ['required', Rule::exists('cities', 'id')->where('state_id', $request->state_id)],
            'pincode' => ['required', $isIndia ? 'regex:/^\d{6}$/' : 'regex:/^[A-Za-z0-9\- ]{3,12}$/'],
            'address_type' => 'nullable|in:home,office,other',
        ];
    }

    private function addressMessages(?Request $request = null): array
    {
        $country = $this->addressCountry($request);
        $isIndia = !$country || $country->iso2 === 'IN';

        return [
            'country.in' => 'Please select an available country.',
            'email.required' => 'Please enter your email in the Contact section.',
            'email.email' => 'Please enter a valid email in the Contact section.',
            'phone.regex' => $isIndia ? 'Enter a valid 10 digit mobile number.' : 'Enter a valid phone number.',
            'pincode.regex' => $isIndia ? 'Enter a valid 6 digit pincode.' : 'Enter a valid postal code.',
            'state_id.required' => 'Please select a state.',
            'state_id.exists' => 'Please select a state from the chosen country.',
            'city_id.required' => 'Please select a city.',
            'city_id.exists' => 'Please select a city from the chosen state.',
            'address_line_1.required' => 'Please enter your house / flat number.',
        ];
    }

    private function countryName(?Request $request = null): string
    {
        return $this->addressCountry($request)?->name ?? 'India';
    }

    /**
     * Some callers (payment page, saved guest address) post the country NAME ("India")
     * but the validation rules expect the ISO2 code ("IN"). Convert the name to its code;
     * an unknown name becomes null so the header country is used instead.
     */
    private function normalizeCountryInput(Request $request): void
    {
        $value = trim((string) $request->input('country'));

        if ($value === '' || strlen($value) === 2) {
            return;
        }

        $match = app(Region::class)->options()->first(
            fn($c) => strcasecmp($c->name, $value) === 0
        );

        $request->merge(['country' => $match?->iso2]);
    }


    public function storeAddress(Request $request)
    {
        $customer = auth('customer')->user();

        $this->normalizeCountryInput($request);

        $v = $request->validate($this->addressRules($request), $this->addressMessages($request));
        $country = $this->addressCountry($request);

        DB::transaction(function () use ($customer, $v, $country) {
            // a new address becomes the default, because GST and shipping use the default address
            CustomerAddress::where('customer_id', $customer->id)->update(['is_default' => 0]);

            CustomerAddress::create([
                'customer_id' => $customer->id,
                'name' => $v['name'],
                'email' => $v['email'],
                'phone' => $v['phone'],
                'address_line_1' => $v['address_line_1'],
                'address_line_2' => $v['address_line_2'] ?? null,
                'country' => $country?->name ?? 'India',
                'state_id' => $v['state_id'],
                'city_id' => $v['city_id'],
                'pincode' => $v['pincode'],
                'address_type' => $v['address_type'] ?? 'home',
                'is_default' => 1,
            ]);
        });

        $this->rememberCountry($country);

        Cart::where('customer_id', $customer->id)->first()?->recalculateTotals();

        return response()->json(['success' => true]);
    }

    public function updateAddress(Request $request, $id)
    {
        $customer = auth('customer')->user();

        $address = CustomerAddress::where('customer_id', $customer->id)->findOrFail($id);

        $this->normalizeCountryInput($request);

        $v = $request->validate($this->addressRules($request), $this->addressMessages($request));
        $country = $this->addressCountry($request);

        DB::transaction(function () use ($customer, $address, $v, $request, $country) {
            $address->update([
                'name' => $v['name'],
                'email' => $v['email'],
                'phone' => $v['phone'],
                'address_line_1' => $v['address_line_1'],
                'address_line_2' => $v['address_line_2'] ?? null,
                'country' => $country?->name ?? $address->country,
                'state_id' => $v['state_id'],
                'city_id' => $v['city_id'],
                'pincode' => $v['pincode'],
                'address_type' => $v['address_type'] ?? 'home',
            ]);

            if ($request->boolean('is_default')) {
                CustomerAddress::where('customer_id', $customer->id)->update(['is_default' => 0]);
                $address->update(['is_default' => 1]);
            }
        });

        $this->rememberCountry($country);

        Cart::where('customer_id', $customer->id)->first()?->recalculateTotals();

        return response()->json(['success' => true]);
    }

    public function guestAddress(Request $request)
    {
        if (auth('customer')->check()) {
            return response()->json(['success' => false, 'message' => 'You are already signed in. Please refresh the page.'], 422);
        }

        $this->normalizeCountryInput($request);

        $v = $request->validate($this->addressRules($request), $this->addressMessages($request));
        $country = $this->addressCountry($request);

        // session me country ka NAAM (guestAddressModel isi ko 'country' ki tarah padhta hai)
        $v['country'] = $country?->name ?? 'India';

        session(['guest_checkout_address' => $v]);

        $this->rememberCountry($country);

        return response()->json(['success' => true]);
    }

    public function changeDefaultAddress(Request $request)
    {
        $request->validate([
            'address_id' => 'required|integer',
        ]);

        $customer = auth('customer')->user();

        // Pehle ownership check, tabhi baaki addresses reset honge
        $address = CustomerAddress::where('customer_id', $customer->id)
            ->findOrFail($request->address_id);

        DB::transaction(function () use ($customer, $address) {
            CustomerAddress::where('customer_id', $customer->id)
                ->update(['is_default' => 0]);

            $address->update(['is_default' => 1]);
        });

        $cart = Cart::where('customer_id', $customer->id)->first();

        if ($cart) {
            $cart->recalculateTotals();
        }

        return response()->json(['success' => true]);
    }


    public function placeOrder(Request $request)
    {
        $customer = auth('customer')->user();
        $region = app(Region::class);
        $country = $region->current();

        // payment page posts the country NAME; validation wants the ISO2 code
        $this->normalizeCountryInput($request);

        $request->validate([
            'payment_method' => ['required', Rule::in(['cod', PaymentSetting::activeGateway()])],
        ]);

        // admin ne enable kiya ho aur country me COD on ho
        if ($request->payment_method === 'cod' && !$this->codAllowed()) {
            return response()->json([
                'success' => false,
                'message' => 'Cash on Delivery is not available.',
            ]);
        }

        $billingSame = $request->boolean('billing_same', true);

        if (!$billingSame) {
            $request->validate([
                'bill_name' => 'required|string|max:255',
                'bill_address_line_1' => 'required|string|max:255',
                'bill_address_line_2' => 'nullable|string|max:255',
                'bill_state_id' => 'required|exists:states,id',
                'bill_city_id' => ['required', Rule::exists('cities', 'id')->where('state_id', $request->bill_state_id)],
                'bill_pincode' => ['required', 'regex:/^[A-Za-z0-9\- ]{3,12}$/'],
            ], [
                'bill_name.required' => 'Please enter the billing name.',
                'bill_address_line_1.required' => 'Please enter the billing house / flat number.',
                'bill_state_id.required' => 'Please select the billing state.',
                'bill_city_id.required' => 'Please select the billing city.',
                'bill_pincode.regex' => 'Enter a valid billing pincode.',
            ]);
        }

        $address = null;

        /* Existing Address */
        if ($request->filled('address_id')) {
            $address = CustomerAddress::where('customer_id', $customer->id)
                ->find($request->address_id);
        }

        /* Payment page se aaye (address_id nahi, address fields nahi): default address use karo */
        if (!$address && !$request->filled('address_line_1')) {
            $address = CustomerAddress::where('customer_id', $customer->id)
                ->where('is_default', 1)
                ->first();
        }

        /* Create Address If Not Exists */
        if (!$address) {

            $request->validate($this->addressRules($request), $this->addressMessages($request));

            CustomerAddress::where('customer_id', $customer->id)
                ->update(['is_default' => 0]);

            $address = CustomerAddress::create([
                'customer_id' => $customer->id,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address_line_1' => $request->address_line_1,
                'address_line_2' => $request->address_line_2,
                'country' => $this->countryName($request),
                'state_id' => $request->state_id,
                'city_id' => $request->city_id,
                'pincode' => $request->pincode,
                'address_type' => $request->address_type ?? 'home',
                'is_default' => 1,
            ]);
        }

        /* Address selected country ka hona chahiye (price, tax aur currency usi country ke hain) */
        if ($country && strcasecmp(trim((string) $address->country), $country->name) !== 0) {
            return response()->json([
                'success' => false,
                'message' => "This address is not in {$country->name}. Change the country from the top bar or choose another address.",
            ]);
        }

        $billing = $billingSame
            ? [
                'billing_name' => $address->name,
                'billing_address_line_1' => $address->address_line_1,
                'billing_address_line_2' => $address->address_line_2,
                'billing_state_id' => $address->state_id,
                'billing_city_id' => $address->city_id,
                'billing_pincode' => $address->pincode,
            ]
            : [
                'billing_name' => $request->bill_name,
                'billing_address_line_1' => $request->bill_address_line_1,
                'billing_address_line_2' => $request->bill_address_line_2,
                'billing_state_id' => $request->bill_state_id,
                'billing_city_id' => $request->bill_city_id,
                'billing_pincode' => $request->bill_pincode,
            ];

        /* Hamesha latest address ke hisaab se GST recalc */
        $cart = Cart::where('customer_id', $customer->id)->first();

        if ($cart) {
            $cart->recalculateTotals();

            if (abs((float) $request->input('seen_total') - (float) $cart->items()->sum('total')) > 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'Prices in your cart have changed. Please refresh and check the total.',
                ]);
            }
        }

        $cart = Cart::with([
            'items.product',
            'items.addons',
        ])
            ->where('customer_id', $customer->id)
            ->first();

        if (!$cart || $cart->items->count() == 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cart is empty.'
            ]);
        }

        $taxable = max(0, (float) $cart->items->sum('total') - (float) $cart->discount);
        $ship = ShippingCalculator::forCart($cart, $taxable);

        if ($country && !$country->is_default && empty($ship['known'])) {
            return response()->json([
                'success' => false,
                'message' => "Shipping to {$country->name} is not available yet. Please contact us.",
            ]);
        }

        DB::beginTransaction();

        try {

            $order = Order::create([
                'customer_id' => $customer->id,
                'address_id' => $address->id,

                'order_number' => 'ORD-' . strtoupper(uniqid()),

                'customer_name' => $address->name,
                'customer_email' => $address->email,
                'customer_phone' => $address->phone,

                'address_line_1' => $address->address_line_1,
                'address_line_2' => $address->address_line_2,

                'state_id' => $address->state_id,
                'city_id' => $address->city_id,
                'pincode' => $address->pincode,

                'coupon_code' => $cart->coupon_code,

                'subtotal' => $cart->subtotal,
                'discount' => $cart->discount,
                'tax_amount' => $cart->tax_amount,
                'grand_total' => $cart->grand_total,

                'shipping_charge' => $cart->shipping_charge,
                ...$billing,
                'shipping_method' => $ship['method'],
                'shipping_method_name' => $ship['name'],
                'shipping_min_days' => $ship['min_days'],
                'shipping_max_days' => $ship['max_days'],

                'gst_type' => $cart->gst_type,

                'cgst_rate' => $cart->cgst_rate,
                'sgst_rate' => $cart->sgst_rate,
                'igst_rate' => $cart->igst_rate,

                'cgst_amount' => $cart->cgst_amount,
                'sgst_amount' => $cart->sgst_amount,
                'igst_amount' => $cart->igst_amount,

                'payment_method' => $request->payment_method,
                'payment_status' => 'pending',
                'status' => 'pending',
            ]);

            // country, currency, us din ka rate, extra %, teeno amounts: ab freeze (forceFill, $fillable par nirbhar nahi)
            $snapshot = $region->snapshot((float) $cart->grand_total);

            if ($snapshot) {
                $order->forceFill($snapshot)->save();
            }

            $order->statusHistory()->create([
                'status' => 'pending',
                'remarks' => 'Order placed successfully',
            ]);

            \App\Models\Notification::create([
                'customer_id' => $customer->id,
                'title' => 'Order Placed',
                'message' => 'Your order ' . $order->order_number . ' has been placed successfully.',
                'icon' => 'fa-cart-shopping',
                'color' => 'order-icon',
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => 'pending',
                ],
            ]);

            foreach ($cart->items as $item) {

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,

                    'price_variant_id' => $item->price_variant_id,
                    'image_variant_id' => $item->image_variant_id,
                    'stock_variant_id' => $item->stock_variant_id,
                    'sku_variant_id' => $item->sku_variant_id,

                    'selected_attributes' => $item->selected_attributes,

                    'product_name' => $item->product->name ?? 'Product',
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'total' => $item->total,

                    'quantity_deal_id' => $item->product?->quantityDeal?->isUsedBy($customer->id) === false
                        ? $item->product->quantityDeal->id
                        : null,
                ]);

                foreach ($item->addons as $addon) {
                    $orderItem->addons()->create([
                        'addon_id' => $addon->addon_id,
                        'detail' => $addon->detail,
                        'price' => $addon->price,
                    ]);
                }
            }

            /* COD Order */
            if ($request->payment_method == 'cod') {

                app(\App\Services\InvoiceService::class)->createIfAuto($order);

                $cart->items()->delete();
                $cart->delete();

                $this->deductOrderStock($order);

                DB::commit();

                session()->forget('guest_checkout_address');

                CartTracker::track('order_placed', $cart, [
                    'order_number' => $order->order_number,
                    'method' => 'cod',
                    'amount' => (float) $order->grand_total,
                ]);

                \App\Jobs\SendMetaCapiPurchase::dispatchAfterResponse(
                    $order->id,
                    $request->ip(),
                    $request->userAgent(),
                    $request->cookie('_fbp'),
                    $request->cookie('_fbc'),
                );

                app()->terminating(function () use ($order) {
                    try {
                        $this->sendOrderEmails($order);
                    } catch (\Throwable $e) {
                        \Log::warning("Order emails failed for order {$order->id}: " . $e->getMessage());
                    }
                });

                return response()->json([
                    'address_id' => $address->id,
                    'success' => true,
                    'type' => 'cod',
                    'message' => 'Order placed successfully.',
                    'redirect_url' => route('order.success', $order->id)
                ]);
            }


            if ($request->payment_method === 'razorpay') {
                [$keyId, $keySecret] = PaymentSetting::first()->razorpayKeys();

                [$currency, $units] = $this->razorpayCharge($order);

                $rzp = (new Api($keyId, $keySecret))->order->create([
                    'receipt' => $order->order_number,
                    'amount' => $units,
                    'currency' => $currency,
                ]);

                $order->update(['razorpay_order_id' => $rzp['id']]);
                session(['pending_order_id' => $order->id]);
                DB::commit();
                session()->forget('guest_checkout_address');

                CartTracker::track('payment_started', $cart, [
                    'order_number' => $order->order_number,
                    'method' => 'razorpay',
                    'amount' => (float) $order->grand_total,
                ]);

                return response()->json([
                    'success' => true,
                    'order_id' => $order->id,
                    'razorpay_order_id' => $rzp['id'],
                    'key_id' => $keyId,
                    'amount' => $rzp['amount'],
                    'currency' => $rzp['currency'],
                    'address_id' => $address->id,
                    'prefill' => [
                        'name' => $order->customer_name,
                        'email' => $order->customer_email,
                        'contact' => $order->customer_phone,
                    ],
                ]);
            }

            /* Cashfree order (Cashfree order_id = our order_number) */
            $cf = app(CashfreeService::class);
            $cfOrder = $cf->createOrder($order);
            session(['pending_order_id' => $order->id]);
            DB::commit();

            session()->forget('guest_checkout_address');

            CartTracker::track('payment_started', $cart, [
                'order_number' => $order->order_number,
                'method' => 'cashfree',
                'amount' => (float) $order->grand_total,
            ]);

            return response()->json([
                'success' => true,
                'type' => 'cashfree',
                'order_id' => $order->id,
                'payment_session_id' => $cfOrder['payment_session_id'],
                'mode' => $cf->mode(),
                'address_id' => $address->id,
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            Log::error('placeOrder failed: ' . $e->getMessage(), [
                'customer_id' => $customer->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to place order right now. Please try again.'
            ]);
        }
    }

    public function razorpaySuccess(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'razorpay_payment_id' => 'required',
            'razorpay_order_id' => 'required',
            'razorpay_signature' => 'required',
        ]);

        try {
            // Sirf is customer ka order
            $order = Order::where('customer_id', auth('customer')->id())
                ->findOrFail($request->order_id);

            // Payment isi order ka hona chahiye
            if ($order->razorpay_order_id !== $request->razorpay_order_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid payment details.'
                ], 422);
            }

            /* Verify Signature */
            $paymentSetting = PaymentSetting::first();

            $keyId = $paymentSetting->live_mode
                ? $paymentSetting->live_key_id
                : $paymentSetting->test_key_id;

            $keySecret = $paymentSetting->live_mode
                ? $paymentSetting->live_key_secret
                : $paymentSetting->test_key_secret;

            $api = new Api($keyId, $keySecret);

            $api->utility->verifyPaymentSignature([
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature' => $request->razorpay_signature,
            ]);

            // Row lock + already-paid check inside (webhook may have won the race)
            $this->finalizeRazorpayPayment(
                $order->id,
                $request->razorpay_payment_id,
                $request->razorpay_signature,
                'Customer Callback',
                $order->customer_id,
                $request
            );

            return response()->json([
                'success' => true,
                'redirect_url' => route('order.success', $order->id),
            ]);

        } catch (\Razorpay\Api\Errors\SignatureVerificationError $e) {

            Log::warning('Razorpay signature failed: ' . $e->getMessage(), [
                'order_id' => $request->order_id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed.'
            ], 422);

        } catch (\Exception $e) {

            Log::error('razorpaySuccess failed: ' . $e->getMessage(), [
                'order_id' => $request->order_id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to confirm payment. If money was deducted, please contact support.'
            ], 422);
        }
    }


    // Browser callback after the Cashfree popup closes: ask Cashfree if it is really paid
    public function cashfreeVerify(Request $request, CashfreeService $cf)
    {
        $request->validate(['order_id' => 'required|integer']);

        $order = Order::where('customer_id', auth('customer')->id())
            ->findOrFail($request->order_id);

        try {
            if ($this->confirmCashfree($order, $cf, 'Customer Callback', $request)) {
                return response()->json([
                    'success' => true,
                    'redirect_url' => route('order.success', $order->id),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('cashfreeVerify failed: ' . $e->getMessage(), ['order_id' => $order->id]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to confirm payment. If money was deducted, please contact support.',
            ], 422);
        }

        return response()->json([
            'success' => false,
            'message' => 'Payment was not completed. Please try again.',
        ], 422);
    }

    // Cashfree redirects here when the payment page leaves the site (e.g. UPI app on mobile)
    public function cashfreeReturn(Request $request, CashfreeService $cf)
    {
        $order = Order::where('customer_id', auth('customer')->id())
            ->where('order_number', (string) $request->query('order_id'))
            ->first();

        if (!$order) {
            return redirect()->route('payment')->with('error', 'Order not found.');
        }

        try {
            if ($this->confirmCashfree($order, $cf, 'Customer Return', $request)) {
                return redirect()->route('order.success', $order->id);
            }
        } catch (\Throwable $e) {
            Log::error('cashfreeReturn failed: ' . $e->getMessage(), ['order_id' => $order->id]);
        }

        return redirect()->route('payment')->with('error', 'Payment is not confirmed yet. If money was deducted, do not pay again. Check My Orders or contact us.');
    }

    private function confirmCashfree(Order $order, CashfreeService $cf, string $by, ?Request $request = null): bool
    {
        if ($order->payment_status === 'paid') {
            return true;
        }

        $paymentId = $cf->confirmPaid($order);

        if (!$paymentId) {
            return false;
        }

        $this->finalizeOnlinePayment($order->id, $paymentId, 'cashfree', $by, $order->customer_id, $request);

        return true;
    }

    public function orderSuccess($id)
    {
        $order = Order::with(['items.product', 'items.imageVariant', 'items.addons', 'state', 'city'])
            ->where('customer_id', auth('customer')->id())
            ->findOrFail($id);

        session()->forget('pending_order_id');

        // Refresh par Purchase event dobara fire na ho
        $purchaseScript = null;
        $sessionKey = 'purchase_tracked_' . $order->id;

        if (!session()->has($sessionKey)) {
            $purchaseScript = \App\Services\Tracking\PixelTracker::purchaseScript($order);
            session()->put($sessionKey, true);
        }

        return view(
            'front-pages.order-success',
            compact('order', 'purchaseScript')
        );
    }


    public function trackStep(Request $request)
    {
        $request->validate(['step' => 'required|in:login_prompt']);

        $customer = auth('customer')->user();

        $cart = $customer
            ? Cart::where('customer_id', $customer->id)->first()
            : Cart::where('session_id', session()->getId())->whereNull('customer_id')->first();

        CartTracker::track($request->step, $cart, [], 30);

        return response()->json(['success' => true]);
    }

    // Unsaved CustomerAddress, only so the blade can read the same fields
    private function guestAddressModel(array $d): CustomerAddress
    {
        $a = (new CustomerAddress())->forceFill($d + ['country' => $this->countryName()]);
        $a->setRelation('state', State::find($d['state_id']));
        $a->setRelation('city', City::find($d['city_id']));

        return $a;
    }

    public function payment()
    {
        session()->reflash();

        return redirect()->route('checkout');
    }

    public function paymentStatus(Request $request, CashfreeService $cf, $id)
    {
        $order = Order::where('customer_id', auth('customer')->id())->findOrFail($id);

        try {
            if ($order->payment_method === 'cashfree') {
                $this->confirmCashfree($order, $cf, 'Status Check', $request);
            }
        } catch (\Throwable $e) {
            Log::warning('paymentStatus: ' . $e->getMessage(), ['order_id' => $order->id]);
        }

        $paid = $order->refresh()->payment_status === 'paid';

        return response()->json([
            'paid' => $paid,
            'redirect_url' => $paid ? route('order.success', $order->id) : null,
        ]);
    }

}