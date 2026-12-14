<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingMethod extends Model
{
    public const STANDARD = 'standard';
    public const EXPEDITED = 'expedited';

    protected $fillable = ['code', 'name', 'note', 'min_days', 'max_days', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive($q)
    {
        return $q->where('is_active', 1);
    }

    /** "10-15 working days" / "7 working days" */
    public function daysLabel(): string
    {
        return $this->min_days === $this->max_days || !$this->min_days
            ? $this->max_days . ' working days'
            : $this->min_days . '-' . $this->max_days . ' working days';
    }
}