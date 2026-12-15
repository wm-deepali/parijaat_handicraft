<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->boolean('cod_enabled')->default(false)->after('vat_rate');
        });

        // COD sirf India ke liye active
        DB::table('countries')->where('iso2', 'IN')->update(['cod_enabled' => true]);
    }

    public function down(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->dropColumn('cod_enabled');
        });
    }
};