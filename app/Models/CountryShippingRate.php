<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CountryShippingRate extends Model
{
    protected $fillable = ['country_id', 'shipping_method_id', 'shipping_class', 'base_charge', 'extra_charge'];

    protected $casts = ['base_charge' => 'decimal:2', 'extra_charge' => 'decimal:2'];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function method()
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }
}