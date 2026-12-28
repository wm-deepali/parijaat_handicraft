<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    public const CASHFREE = 'cashfree';
    public const RAZORPAY = 'razorpay';

    protected $fillable = [
        'active_gateway',
        'live_mode',

        // Cashfree
        'cf_test_app_id',
        'cf_test_secret',
        'cf_live_app_id',
        'cf_live_secret',

        // Razorpay
        'test_key_id',
        'test_key_secret',
        'live_key_id',
        'live_key_secret',
        'test_webhook_secret',
        'live_webhook_secret',
    ];

    protected $casts = [
        'live_mode' => 'boolean',
    ];

    public static function activeGateway(): string
    {
        return static::first()?->active_gateway ?: self::CASHFREE;
    }

    /** Razorpay key id + secret for the current mode */
    public function razorpayKeys(): array
    {
        $mode = $this->live_mode ? 'live' : 'test';

        return [$this->{$mode . '_key_id'}, $this->{$mode . '_key_secret'}];
    }
}