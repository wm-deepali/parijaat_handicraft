<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Other countries now work like India's "Local" column: Base + Per extra pc/step,
 * per shipping class. The old single `charge` becomes base_charge for the default class.
 */
return new class extends Migration {
    public function up(): void
    {
        $class = DB::table('shipping_settings')->value('default_class') ?: 'weight';

        Schema::table('country_shipping_rates', function (Blueprint $t) use ($class) {
            $t->string('shipping_class', 12)->default($class)->after('shipping_method_id');
            $t->decimal('base_charge', 10, 2)->default(0)->after('shipping_class');
            $t->decimal('extra_charge', 10, 2)->default(0)->after('base_charge');
        });

        DB::table('country_shipping_rates')->update(['base_charge' => DB::raw('charge')]);

        // new unique first (it also covers the country_id foreign key), then drop the old one
        Schema::table('country_shipping_rates', function (Blueprint $t) {
            $t->unique(['country_id', 'shipping_method_id', 'shipping_class'], 'csr_class_unique');
        });

        Schema::table('country_shipping_rates', function (Blueprint $t) {
            $t->dropUnique('csr_unique');
        });

        Schema::table('country_shipping_rates', function (Blueprint $t) {
            $t->dropColumn('charge');
        });
    }

    public function down(): void
    {
        Schema::table('country_shipping_rates', function (Blueprint $t) {
            $t->decimal('charge', 10, 2)->default(0);
        });

        DB::table('country_shipping_rates')->update(['charge' => DB::raw('base_charge')]);

        Schema::table('country_shipping_rates', function (Blueprint $t) {
            $t->unique(['country_id', 'shipping_method_id'], 'csr_unique');
        });

        Schema::table('country_shipping_rates', function (Blueprint $t) {
            $t->dropUnique('csr_class_unique');
            $t->dropColumn(['shipping_class', 'base_charge', 'extra_charge']);
        });
    }
};