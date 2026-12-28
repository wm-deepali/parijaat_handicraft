<?php
// database/migrations/2026_12_28_000000_add_active_gateway_to_payment_settings.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            // one column = only one gateway can ever be active
            $table->string('active_gateway', 20)->default('cashfree')->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropColumn('active_gateway');
        });
    }
};