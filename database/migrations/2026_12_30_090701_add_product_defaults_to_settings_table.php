<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedBigInteger('default_brand_id')->nullable();
            $table->longText('shipping_delivery')->nullable();
            $table->longText('returns_exchange')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['default_brand_id', 'shipping_delivery', 'returns_exchange']);
        });
    }
};