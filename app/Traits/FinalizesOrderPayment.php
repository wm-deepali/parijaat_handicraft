<?php

namespace App\Traits;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Tracking\CartTracker;

trait FinalizesOrderPayment
{
    protected function sendOrderEmails(Order $order): void
    {
        $order->loadMissing([
            'items.product',
            'items.addons',
            'items.imageVariant',
            'items.skuVariant',
            'state',
            'city',
        ]);

        $money = \App\Support\OrderMoney::formatter($order);
        $orderTotal = \App\Support\OrderMoney::total($order);

        /*
         |--------------------------------------------------------------------------
         | Order Items HTML
         |--------------------------------------------------------------------------
         */
        $orderItems = '';

        foreach ($order->items as $item) {

            // Thumbnail: image variant > product default image > null
            $thumb = null;
            if ($item->imageVariant && $item->imageVariant->image) {
                $thumb = asset('storage/' . $item->imageVariant->image);
            } elseif ($item->product) {
                $thumb = $item->product->display_image;
            }

            $imageHtml = $thumb
                ? "<img src='{$thumb}' alt='{$item->product_name}' style='width:56px;height:56px;object-fit:cover;border-radius:4px;border:1px solid #d0d8d7;display:block;'>"
                : "<span style='display:block;width:56px;height:56px;background:#e8efee;border-radius:4px;border:1px solid #d0d8d7;'></span>";

            // Variant label from selected_attributes snapshot
            $variantLabel = null;
            if (!empty($item->selected_attributes)) {
                $variantLabel = collect($item->selected_attributes)
                    ->map(function ($value, $key) {
                        if (is_array($value)) {
                            $attrName = $value['attribute'] ?? $value['name'] ?? $key;
                            $attrVal = $value['value'] ?? $value['label'] ?? reset($value);
                            return $attrName . ': ' . $attrVal;
                        }
                        return $key . ': ' . $value;
                    })
                    ->join(' · ');
            }

            $variantHtml = $variantLabel
                ? "<div style='font-size:11px;color:#7a9e9c;'>{$variantLabel}</div>"
                : '';

            // SKU: sku variant > snapshot sku > product sku
            $sku = optional($item->skuVariant)->sku ?? ($item->sku ?? optional($item->product)->sku);
            $skuHtml = $sku
                ? "<div style='font-size:11px;color:#7a9e9c;'>SKU: {$sku}</div>"
                : '';

            // order_items.total already = qty × (price + addons)
            $lineTotal = $item->total;

            $addonsHtml = '';
            if ($item->addons->isNotEmpty()) {
                foreach ($item->addons as $addon) {
                    $addonsHtml .= "<div style='font-size:11px;color:#7a9e9c;'>+ {$addon->detail} (" . $money($addon->price) . ")</div>";
                }
            }

            $orderItems .= "
    <div style='display:table;width:100%;border-bottom:1px solid #e6eae9;padding:14px 0;'>
        <div style='display:table-cell;width:60px;vertical-align:middle;padding-right:14px;'>
            {$imageHtml}
        </div>
        <div style='display:table-cell;vertical-align:middle;'>
            <div style='font-size:13px;font-weight:600;color:#1a1a1a;margin-bottom:3px;'>{$item->product_name}</div>
            {$variantHtml}
            {$skuHtml}
            <div style='font-size:11px;color:#7a9e9c;'>Qty: {$item->quantity}</div>
            {$addonsHtml}
        </div>
        <div style='display:table-cell;vertical-align:middle;text-align:right;font-size:14px;font-weight:700;color:#1F5552;white-space:nowrap;'>
            " . $money($lineTotal) . "
        </div>
    </div>
";
        }

        /*
        |--------------------------------------------------------------------------
        | Order Summary HTML
        |--------------------------------------------------------------------------
        */
        $orderSummary = "
        <div style='margin-top:16px;'>
            <div style='display:table;width:100%;padding:5px 0;'>
                <span style='display:table-cell;font-size:13px;color:#666;'>Subtotal</span>
                <span style='display:table-cell;text-align:right;font-size:13px;color:#333;'>
                    " . $money($order->subtotal) . "
                </span>
            </div>
    ";

        if ($order->discount > 0) {
            $discountLabel = 'Discount' . ($order->coupon_code ? " ({$order->coupon_code})" : '');
            $orderSummary .= "
            <div style='display:table;width:100%;padding:5px 0;'>
                <span style='display:table-cell;font-size:13px;color:#2e7d32;font-weight:500;'>{$discountLabel}</span>
                <span style='display:table-cell;text-align:right;font-size:13px;color:#2e7d32;font-weight:500;'>
                    − " . $money($order->discount) . "
                </span>
            </div>
        ";
        }

        if ($order->shipping_charge > 0) {
            $orderSummary .= "
        <div style='display:table;width:100%;padding:5px 0;'>
            <span style='display:table-cell;font-size:13px;color:#666;'>Shipping</span>
            <span style='display:table-cell;text-align:right;font-size:13px;color:#333;'>
                " . $money($order->shipping_charge) . "
            </span>
        </div>
    ";
        }

        if ($order->tax_amount > 0) {

            if ($order->gst_type === 'igst' && $order->igst_amount > 0) {

                $orderSummary .= "
                <div style='display:table;width:100%;padding:5px 0;'>
                    <span style='display:table-cell;font-size:13px;color:#666;'>IGST ({$order->igst_rate}%)</span>
                    <span style='display:table-cell;text-align:right;font-size:13px;color:#333;'>
                        " . $money($order->igst_amount) . "
                    </span>
                </div>
            ";

            } else {

                if ($order->cgst_amount > 0) {
                    $orderSummary .= "
                    <div style='display:table;width:100%;padding:5px 0;'>
                        <span style='display:table-cell;font-size:13px;color:#666;'>CGST ({$order->cgst_rate}%)</span>
                        <span style='display:table-cell;text-align:right;font-size:13px;color:#333;'>
                            " . $money($order->cgst_amount) . "
                        </span>
                    </div>
                ";
                }

                if ($order->sgst_amount > 0) {
                    $orderSummary .= "
                    <div style='display:table;width:100%;padding:5px 0;'>
                        <span style='display:table-cell;font-size:13px;color:#666;'>SGST ({$order->sgst_rate}%)</span>
                        <span style='display:table-cell;text-align:right;font-size:13px;color:#333;'>
                            " . $money($order->sgst_amount) . "
                        </span>
                    </div>
                ";
                }
            }
        }

        $orderSummary .= "
            <hr style='border:none;border-top:1px solid #d4dbd9;margin:10px 0;'>
            <div style='display:table;width:100%;padding:5px 0;'>
                <span style='display:table-cell;font-size:15px;font-weight:600;color:#1a1a1a;'>Grand Total</span>
                <span style='display:table-cell;text-align:right;font-size:16px;font-weight:700;color:#1F5552;'>
                    " . $orderTotal . "
                </span>
            </div>
        </div>
    ";

        /*
        |--------------------------------------------------------------------------
        | Shipping Address HTML
        |--------------------------------------------------------------------------
        */
        $shippingAddress = "
        <div>
            <strong>{$order->customer_name}</strong><br>
            {$order->address_line_1}
    ";

        if (!empty($order->address_line_2)) {
            $shippingAddress .= "<br>{$order->address_line_2}";
        }

        $shippingAddress .= "
            <br>{$order->city?->name}, {$order->state?->name} - {$order->pincode}
            <br>📞 {$order->customer_phone}
        </div>
    ";

        /*
        |--------------------------------------------------------------------------
        | Common Variables
        |--------------------------------------------------------------------------
        */
        $variables = [
            '{customer_name}' => $order->customer_name,

            '{order_number}' => $order->order_number,
            '{order_date}' => $order->created_at->format('d M Y'),
            '{grand_total}' => $orderTotal,

            '{payment_method}' => ucfirst($order->payment_method),
            '{payment_status}' => ucfirst($order->payment_status),
            '{transaction_id}' => $order->transaction_id ?? 'N/A',

            '{order_url}' => route('order.success', $order->id),

            '{order_items}' => $orderItems,
            '{order_summary}' => $orderSummary,
            '{shipping_address}' => $shippingAddress,
        ];

        // Customer - Order Confirmed
        \App\Services\Email\EmailDispatcher::send(
            'order-confirmed',
            $order->customer_email,
            $variables,
            $order->customer_name
        );

        // Customer - Payment Received
        if ($order->payment_status === 'paid') {

            \App\Services\Email\EmailDispatcher::send(
                'payment-received',
                $order->customer_email,
                array_merge($variables, [
                    '{payment_amount}' => $orderTotal,
                    '{transaction_id}' => $order->transaction_id ?? 'N/A',
                    '{invoice_url}' => route('order.success', $order->id),
                ]),
                $order->customer_name
            );
        }

        // Admin - New Order Alert
        $adminEmail = Setting::first()?->admin_email;

        if ($adminEmail) {

            \App\Services\Email\EmailDispatcher::send(
                'new-order-alert',
                $adminEmail,
                array_merge($variables, [
                    '{admin_order_url}' => route('admin.orders.show', $order->id),
                ])
            );
        }
    }


    protected function deductOrderStock(Order $order): void
    {
        /** @var \App\Services\StockService $stockService */
        $stockService = app(\App\Services\StockService::class);

        $order->loadMissing(['items.product', 'items.stockVariant']);

        foreach ($order->items as $item) {
            $product = $item->product;

            if (!$product)
                continue;

            try {
                $stockService->debit(
                    $product,
                    $item->quantity,
                    'order',
                    $order,
                    null,
                    null,
                    true,                 // allowNegative: order should never fail due to stock race
                    $item->stockVariant
                );
            } catch (\Exception $e) {
                // Log but don't block the order — stock can be corrected manually
                \Log::warning("Stock debit failed for product {$product->id} on order {$order->id}: " . $e->getMessage());
            }
        }
    }

    protected function logPayment(array $data): void
    {
        try {
            \App\Models\PaymentLog::create($data);
        } catch (\Exception $e) {
            \Log::warning('Payment log write failed: ' . $e->getMessage());
        }
    }

    /**
     * Marks an online-paid order as paid. Safe to call from both the browser
     * callback and the webhook. Returns the Order if THIS call processed it,
     * or null if it was already paid.
     *
     * $gateway: 'cashfree' | 'razorpay'
     * $request is passed only from the browser callback (for Meta CAPI ip/UA/fbp/fbc).
     */
    protected function finalizeOnlinePayment(
        int $orderId,
        string $paymentId,
        string $gateway,
        string $triggeredBy,
        ?int $customerId = null,
        ?Request $request = null,
        ?string $signature = null
    ): ?Order {
        $cart = null;
        $label = ucfirst($gateway);

        DB::beginTransaction();

        try {
            $order = Order::with('items')
                ->when($customerId, fn($q) => $q->where('customer_id', $customerId))
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ($order->payment_status === 'paid') {
                DB::commit();
                return null;
            }

            $paid = [
                'payment_status' => 'paid',
                'paid_at' => now(),
                'transaction_id' => $paymentId,
                'status' => 'processing',
            ];

            if ($gateway === 'razorpay') {
                $paid['razorpay_payment_id'] = $paymentId;
                $paid['razorpay_signature'] = $signature;
            }

            $order->update($paid);

            $order->statusHistory()->create([
                'status' => 'processing',
                'previous_status' => 'pending',
                'remarks' => "Payment received successfully via {$label}",
                'triggered_by' => $triggeredBy,
            ]);

            \App\Models\Notification::create([
                'customer_id' => $order->customer_id,
                'title' => 'Payment Successful',
                'message' => 'Payment received for order ' . $order->order_number . '. Your order is now being processed.',
                'icon' => 'fa-credit-card',
                'color' => 'success-icon',
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => 'processing',
                ],
            ]);

            \App\Models\AdminNotification::notify([
                'type' => 'payment',
                'title' => 'Payment received',
                'message' => "Payment of " . \App\Support\OrderMoney::stored($order, $order->grand_total) . " for order #{$order->order_number} successfully received via {$label}.",
                'reference' => '#' . $order->order_number,
                'icon' => 'fa-credit-card',
                'url' => route('admin.orders.show', $order->id),
                'link_text' => 'View Order',
            ]);

            if (!$order->invoice) {
                app(\App\Services\InvoiceService::class)->createIfAuto($order);
            }

            // Clear cart (customer_id, same as CheckoutController)
            $cart = Cart::where('customer_id', $order->customer_id)->first();
            if ($cart) {
                $cart->items()->delete();
                $cart->delete();
            }

            $this->deductOrderStock($order);

            $this->logPayment([
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'gateway' => $gateway,
                'payment_id' => $paymentId,
                'amount' => $order->grand_total,
                'method' => $gateway,
                'status' => 'captured',
                'customer_name' => $order->customer_name,
                'customer_email' => $order->customer_email,
                'meta' => [$gateway . '_payment_id' => $paymentId, 'source' => $triggeredBy],
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        /* Post-commit side effects: none of these should fail the payment */

        try {
            CartTracker::track('order_placed', $cart, [
                'order_number' => $order->order_number,
                'method' => $gateway,
                'amount' => (float) $order->grand_total,
            ]);
        } catch (\Throwable $e) {
            \Log::warning("CartTracker failed for order {$order->id}: " . $e->getMessage());
        }

        try {
            \App\Jobs\SendMetaCapiPurchase::dispatchAfterResponse(
                $order->id,
                $request?->ip(),
                $request?->userAgent(),
                $request?->cookie('_fbp'),
                $request?->cookie('_fbc'),
            );
        } catch (\Throwable $e) {
            \Log::warning("Meta CAPI dispatch failed for order {$order->id}: " . $e->getMessage());
        }

        app()->terminating(function () use ($order) {
            try {
                $this->sendOrderEmails($order);
            } catch (\Throwable $e) {
                \Log::warning("Order emails failed for order {$order->id}: " . $e->getMessage());
            }
        });

        return $order;
    }

    // Razorpay (disabled for now): uncomment when Razorpay comes back
    protected function finalizeRazorpayPayment(
        int $orderId,
        string $paymentId,
        ?string $signature,
        string $triggeredBy,
        ?int $customerId = null,
        ?Request $request = null
    ): ?Order {
        return $this->finalizeOnlinePayment($orderId, $paymentId, 'razorpay', $triggeredBy, $customerId, $request, $signature);
    }

    protected function razorpayCharge(Order $order): array
    {
        [$currency, $amount] = app(\App\Services\CashfreeService::class)->expectedCharge($order);

        $zero = ['BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

        $units = match (true) {
            in_array($currency, $zero) => round($amount),
            in_array($currency, ['KWD', 'BHD', 'OMR']) => round($amount * 100) * 10, // last digit must be 0
            default => round($amount * 100),
        };

        return [$currency, (int) $units];
    }

}