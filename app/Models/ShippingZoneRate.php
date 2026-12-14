<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZoneRate extends Model
{
    protected $fillable = ['shipping_class', 'shipping_method_id', 'zone', 'base_charge', 'extra_charge'];

    protected $casts = ['base_charge' => 'decimal:2', 'extra_charge' => 'decimal:2'];

    public function method()
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }
}