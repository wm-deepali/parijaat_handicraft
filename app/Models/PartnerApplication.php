<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerApplication extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'profile', 'reason', 'ip_address', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];
}