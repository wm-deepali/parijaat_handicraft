<?php

namespace App\Support;

use App\Models\Order;
use Carbon\Carbon;

/**
 * Single place for customer-side cancel / return rules,
 * used by UserOrderController and UserDashboardController::presentOrder().
 */
class OrderRules
{
    /** Statuses in which the customer may cancel (before it is shipped). */
    public const CANCELLABLE = ['new', 'pending', 'processing'];

    /** Days after delivery during which a return can be requested. */
    public const RETURN_WINDOW_DAYS = 7;

    public static function canCancel(Order $order): bool
    {
        return in_array($order->status, self::CANCELLABLE, true);
    }

    /** When the order was delivered (latest 'delivered' history row, else updated_at). */
    public static function deliveredAt(Order $order): Carbon
    {
        $row = $order->statusHistory
            ->where('status', 'delivered')
            ->sortByDesc('created_at')
            ->first();

        return Carbon::parse($row?->created_at ?? $order->updated_at);
    }

    public static function returnDeadline(Order $order): Carbon
    {
        return self::deliveredAt($order)->copy()->addDays(self::RETURN_WINDOW_DAYS)->endOfDay();
    }

    public static function canReturn(Order $order): bool
    {
        return $order->status === 'delivered' && now()->lte(self::returnDeadline($order));
    }
}