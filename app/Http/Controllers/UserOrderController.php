<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\SmtpSetting;
use App\Services\StockService;
use App\Support\OrderMoney;
use App\Support\OrderRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserOrderController extends Controller
{
    public function __construct(protected StockService $stockService)
    {
    }

    /**
     * Customer cancels an order (new / pending / processing only).
     *
     * COD     -> cancelled, stock credited back, no refund.
     * Prepaid -> cancelled, stock credited back. Because status = cancelled and
     *            payment_status = paid, it automatically shows up in admin
     *            "Pending Cancel Refunds"; admin refunds manually (UTR) as before.
     */
    public function cancel(Request $request, $id)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:255',
            'note' => 'nullable|string|max:500',
        ]);

        $customer = auth('customer')->user();
        $reason = trim($data['reason'] . (filled($data['note'] ?? null) ? ' — ' . $data['note'] : ''));

        $order = DB::transaction(function () use ($customer, $id, $reason) {
            // lock so a double click / admin update can't race us
            $order = Order::where('customer_id', $customer->id)->lockForUpdate()->findOrFail($id);

            abort_unless(OrderRules::canCancel($order), 422, 'This order can no longer be cancelled.');

            $previous = $order->status;

            $order->update([
                'status' => 'cancelled',
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            $order->statusHistory()->create([
                'status' => 'cancelled',
                'previous_status' => $previous,
                'remarks' => 'Cancelled by customer. Reason: ' . $reason,
                'triggered_by' => 'Customer (' . $customer->name . ')',
            ]);

            // Stock goes back, same as NdrController::markRto()
            $order->loadMissing(['items.product', 'items.stockVariant']);

            foreach ($order->items as $item) {
                if (!$item->product) {
                    continue;
                }

                try {
                    $this->stockService->credit(
                        $item->product,
                        $item->quantity,
                        'cancel',
                        $order,
                        null, // no admin user: customer action
                        'Stock restored — order ' . $order->order_number . ' cancelled by customer',
                        $item->stockVariant
                    );
                } catch (\Exception $e) {
                    \Log::warning("Stock credit failed for product {$item->product->id} on cancelled order {$order->id}: " . $e->getMessage());
                }
            }

            $isPaid = $order->payment_status === 'paid';

            Notification::create([
                'customer_id' => $order->customer_id,
                'title' => 'Order Cancelled',
                'message' => 'Your order ' . $order->order_number . ' has been cancelled.'
                    . ($isPaid ? ' Your refund will be processed shortly.' : ''),
                'icon' => 'fa-solid fa-circle-xmark',
                'color' => 'danger',
                'url' => route('dashboard') . '#tab-3',
            ]);

            AdminNotification::notify([
                'type' => 'cancel',
                'title' => 'Order cancelled by customer',
                'message' => "Order #{$order->order_number} by {$order->customer_name} ("
                    . OrderMoney::stored($order, $order->grand_total) . ') was cancelled. Reason: ' . $reason . '.'
                    . ($isPaid ? ' Refund pending.' : ''),
                'reference' => '#' . $order->order_number,
                'icon' => 'fa-times-circle',
                'url' => $isPaid ? route('admin.cancelled-refunds.index') : route('admin.orders.show', $order->id),
                'link_text' => $isPaid ? 'Process Refund' : 'View Order',
            ]);

            return $order;
        });

        $this->sendCancelEmail($order, $reason);

        return response()->json([
            'success' => true,
            'message' => $order->payment_status === 'paid'
                ? 'Order cancelled. Your refund will be processed shortly.'
                : 'Order cancelled.',
        ]);
    }

    /**
     * Customer requests a return for ONE item of a delivered order.
     * Customer's refund details are stored on order_returns (audit trail);
     * admin's approve / reject / refund flow takes over from here.
     */
    public function submitReturn(Request $request, $id)
    {
        $v = $request->validate([
            'order_item_id' => 'required|integer',
            'return_reason_id' => ['required', Rule::exists('return_reasons', 'id')->where('is_active', 1)],
            'details' => 'nullable|string|max:1000',

            'refund_method' => 'required|in:upi,qr,bank',
            'upi_id' => 'required_if:refund_method,upi|nullable|string|max:100',
            'qr_image' => 'required_if:refund_method,qr|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',

            'bank_name' => 'required_if:refund_method,bank|nullable|string|max:100',
            'account_name' => 'required_if:refund_method,bank|nullable|string|max:100',
            'account_number' => 'required_if:refund_method,bank|nullable|string|max:30',
            'ifsc_code' => 'required_if:refund_method,bank|nullable|string|max:20',
            'bank_branch' => 'nullable|string|max:100',
            'account_type' => 'nullable|in:savings,current,salary',
        ], [
            'upi_id.required_if' => 'Please enter your UPI ID.',
            'qr_image.required_if' => 'Please upload your UPI QR code.',
            'bank_name.required_if' => 'Please enter the bank name.',
            'account_name.required_if' => 'Please enter the account holder name.',
            'account_number.required_if' => 'Please enter the account number.',
            'ifsc_code.required_if' => 'Please enter the IFSC code.',
        ]);

        $customer = auth('customer')->user();

        $qrPath = null;
        if ($v['refund_method'] === 'qr' && $request->hasFile('qr_image')) {
            $qrPath = $request->file('qr_image')->store('order-returns/qr', 'public');
        }

        $isUpi = $v['refund_method'] === 'upi';
        $isBank = $v['refund_method'] === 'bank';

        $return = DB::transaction(function () use ($customer, $id, $v, $qrPath, $isUpi, $isBank) {
            $order = Order::where('customer_id', $customer->id)
                ->with('statusHistory')
                ->lockForUpdate()
                ->findOrFail($id);

            abort_unless($order->status === 'delivered', 422, 'Only delivered orders can be returned.');
            abort_unless(
                OrderRules::canReturn($order),
                422,
                'The return window for this order (' . OrderRules::RETURN_WINDOW_DAYS . ' days after delivery) has closed.'
            );

            $item = OrderItem::where('order_id', $order->id)->findOrFail($v['order_item_id']);

            abort_if(
                OrderReturn::where('order_item_id', $item->id)
                    ->whereIn('status', ['pending', 'approved', 'completed'])
                    ->exists(),
                422,
                'A return has already been requested for this item.'
            );

            $return = OrderReturn::create([
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'customer_id' => $customer->id,
                'return_reason_id' => $v['return_reason_id'],
                'details' => $v['details'] ?? null,
                'type' => 'return',
                'status' => 'pending',

                'refund_method' => $v['refund_method'],
                'upi_id' => $isUpi ? $v['upi_id'] : null,
                'qr_image' => $qrPath,
                'bank_name' => $isBank ? $v['bank_name'] : null,
                'account_name' => $isBank ? $v['account_name'] : null,
                'account_number' => $isBank ? $v['account_number'] : null,
                'ifsc_code' => $isBank ? $v['ifsc_code'] : null,
                'bank_branch' => $isBank ? ($v['bank_branch'] ?? null) : null,
                'account_type' => $isBank ? ($v['account_type'] ?? null) : null,
            ]);

            $code = 'RET-' . str_pad($return->id, 4, '0', STR_PAD_LEFT);

            $order->statusHistory()->create([
                'status' => $order->status,
                'previous_status' => $order->status,
                'remarks' => "Return {$code} requested by customer for {$item->product_name}.",
                'triggered_by' => 'Customer (' . $customer->name . ')',
            ]);

            Notification::create([
                'customer_id' => $customer->id,
                'title' => 'Return Request Submitted',
                'message' => "Your return request {$code} for Order #{$order->order_number} has been submitted. We'll review it shortly.",
                'icon' => 'fa-solid fa-rotate-left',
                'color' => 'success',
                'url' => route('dashboard') . '#tab-3',
            ]);

            AdminNotification::notify([
                'type' => 'return',
                'title' => 'New return request',
                'message' => "Return {$code} requested for order #{$order->order_number} by {$customer->name}.",
                'reference' => '#' . $code,
                'icon' => 'fa-undo',
                'url' => route('admin.order-returns.show', $return->id),
                'link_text' => 'Review Return',
            ]);

            return $return;
        });

        return response()->json([
            'success' => true,
            'message' => 'Return request RET-' . str_pad($return->id, 4, '0', STR_PAD_LEFT) . ' submitted.',
        ]);
    }

    /** Same "order-cancelled" template the admin status update uses. Never breaks the cancel. */
    private function sendCancelEmail(Order $order, string $reason): void
    {
        try {
            if (!SmtpSetting::first() || !$order->customer_email) {
                return;
            }

            $order->loadMissing(['city', 'state']);
            $money = OrderMoney::formatter($order);

            $shippingAddress = "<div><strong>{$order->customer_name}</strong><br>{$order->address_line_1}"
                . (!empty($order->address_line_2) ? "<br>{$order->address_line_2}" : '')
                . "<br>{$order->city?->name}, {$order->state?->name} - {$order->pincode}"
                . "<br>📞 {$order->customer_phone}</div>";

            \App\Services\Email\EmailDispatcher::send(
                'order-cancelled',
                $order->customer_email,
                [
                    '{customer_name}' => $order->customer_name,
                    '{order_number}' => $order->order_number,
                    '{cancel_reason}' => $reason,
                    '{refund_amount}' => $order->payment_status === 'paid'
                        ? $money($order->grand_total - $order->shipping_charge)
                        : $money(0),
                    '{refund_days}' => '5-7',
                    '{shipping_address}' => $shippingAddress,
                ],
                $order->customer_name
            );
        } catch (\Throwable $e) {
            \Log::warning('Customer cancel email failed for order ' . $order->id . ': ' . $e->getMessage());
        }
    }
}