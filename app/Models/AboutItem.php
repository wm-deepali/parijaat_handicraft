<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AboutItem extends Model
{
    protected $fillable = [
        'section', 'icon', 'image', 'eyebrow', 'title', 'text',
        'number', 'suffix', 'sort_order', 'status',
    ];

    protected $casts = ['status' => 'boolean'];

    protected $appends = ['image_url'];

    /** column => [label, type, hint] */
    public const FIELDS = [
        'icon' => ['Icon', 'text', 'Font Awesome class, e.g. fa-solid fa-palette'],
        'image' => ['Image', 'image', 'JPG, PNG or WEBP, max 4 MB'],
        'eyebrow' => ['Small heading', 'text', null],
        'title' => ['Title', 'text', null],
        'text' => ['Description', 'textarea', null],
        'number' => ['Number', 'text', 'Digits only, e.g. 15'],
        'suffix' => ['Suffix', 'text', 'Shown after the number, e.g. +'],
    ];

    public function scopeActive($q)
    {
        return $q->where('status', true);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }
}