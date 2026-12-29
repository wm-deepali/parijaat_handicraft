<?php

namespace App\Services;

use App\Models\RefundTransaction;

class CreditNoteService
{
    public static function relations(): array
    {
        return [
            'ndr.order.items.product',
            'ndr.order.items.addons',
            'ndr.order.items.skuVariant',
            'ndr.order.invoice',
            'order.items.product',
            'order.items.addons',
            'order.items.skuVariant',
            'order.invoice',
            'orderReturn.order.invoice',
            'orderReturn.order.items',
            'orderReturn.orderItem.product',
            'orderReturn.orderItem.addons',
            'orderReturn.orderItem.skuVariant',
        ];
    }

    /**
     * Single source of truth for a credit note.
     * Used by the GST report rows AND the PDF/preview.
     */
    public function build(RefundTransaction $refund): array
    {
        if ($refund->ndr_id) {
            // NDR -> RTO / cancelled: entire order tax reversed
            $order = $refund->ndr->order;
            $items = $order->items;

            $taxable = max((float) $order->subtotal - (float) $order->discount, 0);
            $cgst = (float) $order->cgst_amount;
            $sgst = (float) $order->sgst_amount;
            $igst = (float) $order->igst_amount;
            $tax = (float) $order->tax_amount;
            $reason = $refund->ndr->status === 'rto' ? 'RTO' : 'Cancelled (Failed Delivery)';

        } elseif ($refund->order_return_id) {
            // Single returned item: tax in proportion to its line total
            $orderReturn = $refund->orderReturn;
            $order = $orderReturn->order;
            $item = $orderReturn->orderItem;
            $items = collect([$item]);

            // order_items.total already includes add-ons and any quantity deal
            $itemsSum = (float) $order->items->sum('total');
            $proportion = $itemsSum > 0 ? (float) $item->total / $itemsSum : 0;

            $tax = round((float) $order->tax_amount * $proportion, 2);
            $taxable = max((float) $refund->amount - $tax, 0); // taxable + tax = refund
            $cgst = (float) $order->cgst_amount * $proportion;
            $sgst = (float) $order->sgst_amount * $proportion;
            $igst = (float) $order->igst_amount * $proportion;
            $reason = 'Returned';

        } else {
            // Cancelled order refund (CancelledRefundController)
            $order = $refund->order;
            $items = $order->items;

            $goodsTotal = (float) $order->grand_total - (float) $order->shipping_charge;
            $proportion = $goodsTotal > 0
                ? min(1, (float) $refund->amount / $goodsTotal)
                : 1;

            $taxable = max((float) $order->subtotal - (float) $order->discount, 0) * $proportion;
            $cgst = (float) $order->cgst_amount * $proportion;
            $sgst = (float) $order->sgst_amount * $proportion;
            $igst = (float) $order->igst_amount * $proportion;
            $tax = (float) $order->tax_amount * $proportion;
            $reason = 'Cancelled';
        }

        return [
            'refund_id' => $refund->id,
            'credit_note_no' => 'CN-' . str_pad($refund->id, 4, '0', STR_PAD_LEFT),
            'order' => $order,
            'items' => $items,
            'order_number' => $order->order_number,
            'order_id' => $order->id,
            'product' => $items->map(fn($i) => $i->product->name ?? $i->product_name)->filter()->implode(', ') ?: '—',
            'reason' => $reason,
            'refund_date' => $refund->created_at,
            'taxable' => $taxable,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => $igst,
            'tax' => $tax,
            'refund_amount' => (float) $refund->amount,
            'utr_id' => $refund->utr_id,
        ];
    }
}