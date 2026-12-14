<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // null = use the default class from Settings -> Shipping Charges
        Schema::table('categories', function (Blueprint $t) {
            $t->string('shipping_class', 12)->nullable();   // pcs | weight | dimension
        });

        Schema::table('products', function (Blueprint $t) {
            if (!Schema::hasColumn('products', 'weight')) {
                $t->unsignedInteger('weight')->nullable();   // grams
            }
            $t->decimal('length', 8, 2)->nullable();         // cm
            $t->decimal('width', 8, 2)->nullable();          // cm
            $t->decimal('height', 8, 2)->nullable();         // cm
        });
    }

    public function down(): void
    {
        Schema::table('products', fn(Blueprint $t) => $t->dropColumn(['length', 'width', 'height']));
        Schema::table('categories', fn(Blueprint $t) => $t->dropColumn('shipping_class'));
        // `weight` is left as is: it may have existed before this migration
    }
};