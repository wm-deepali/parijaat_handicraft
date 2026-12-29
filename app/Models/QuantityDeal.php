<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuantityDeal extends Model
{
    protected $fillable = ['product_id', 'deal_price', 'max_qty', 'status'];

    protected $casts = ['status' => 'boolean', 'deal_price' => 'float'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function isUsedBy(?int $customerId): bool
    {
        if (!$customerId) {
            return false; // guest: checked again after login
        }

        return OrderItem::where('quantity_deal_id', $this->id)
            ->whereHas('order', fn($q) => $q
                ->where('customer_id', $customerId)
                ->where('status', '!=', 'cancelled')
                ->where(fn($w) => $w->where('payment_method', 'cod')
                    ->orWhereNotIn('payment_status', ['pending', 'failed'])))
            ->exists();
    }

    /** First max_qty units at deal price, the rest at standard price */
    public function lineAmount(int $qty, float $standardPrice): float
    {
        $dealQty = min($qty, $this->max_qty);

        return $dealQty * $this->deal_price + ($qty - $dealQty) * $standardPrice;
    }

    public static function offerFor(Product $product, ?int $customerId): ?self
    {
        $deal = $product->price_type !== 'range' ? $product->quantityDeal : null;

        return $deal && !$deal->isUsedBy($customerId) ? $deal : null;
    }

}