<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certification extends Model
{
    protected $fillable = ['title', 'image', 'sort_order', 'status'];

    protected $casts = ['status' => 'boolean'];

    protected $appends = ['image_url'];

    public function scopeActive($q)
    {
        return $q->where('status', true);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }
}