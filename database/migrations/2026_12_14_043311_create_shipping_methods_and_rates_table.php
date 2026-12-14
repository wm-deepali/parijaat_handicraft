<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Master: Standard / Expedited (name, delivery days, note are editable from admin)
        Schema::create('shipping_methods', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();            // standard | expedited (fixed, used in code)
            $t->string('name', 60);
            $t->string('note', 120)->nullable();         // e.g. "Tracked"
            $t->unsignedSmallInteger('min_days')->default(0);
            $t->unsignedSmallInteger('max_days')->default(0);
            $t->boolean('is_active')->default(true);
            $t->unsignedTinyInteger('sort_order')->default(0);
            $t->timestamps();
        });

        // India: class x method x zone
        Schema::create('shipping_zone_rates', function (Blueprint $t) {
            $t->id();
            $t->string('shipping_class', 12);            // pcs | weight | dimension
            $t->foreignId('shipping_method_id')->constrained('shipping_methods')->cascadeOnDelete();
            $t->string('zone', 8);                       // local | state | inter
            $t->decimal('base_charge', 10, 2)->default(0);   // charge for the minimum unit
            $t->decimal('extra_charge', 10, 2)->default(0);  // per extra pc / per extra weight step
            $t->timestamps();
            $t->unique(['shipping_class', 'shipping_method_id', 'zone'], 'szr_unique');
        });

        // International: one flat price per country per method (default currency)
        Schema::create('country_shipping_rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            $t->foreignId('shipping_method_id')->constrained('shipping_methods')->cascadeOnDelete();
            $t->decimal('charge', 10, 2);
            $t->timestamps();
            $t->unique(['country_id', 'shipping_method_id'], 'csr_unique');
        });

        Schema::table('shipping_settings', function (Blueprint $t) {
            $t->string('default_class', 12)->default('weight')->after('shipping_type');
            $t->unsignedInteger('dim_divisor')->default(5000);
            $t->unsignedInteger('dim_min_weight')->nullable();   // grams
            $t->unsignedInteger('dim_step')->default(500);       // grams
        });

        Schema::table('carts', function (Blueprint $t) {
            $t->string('shipping_method', 20)->default('standard')->after('shipping_charge');
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->string('shipping_method', 20)->nullable()->after('shipping_charge');
            $t->string('shipping_method_name', 60)->nullable()->after('shipping_method');
            $t->unsignedSmallInteger('shipping_min_days')->nullable()->after('shipping_method_name');
            $t->unsignedSmallInteger('shipping_max_days')->nullable()->after('shipping_min_days');
        });

        // ── seed + carry over existing data ──
        $now = now();
        DB::table('shipping_methods')->insert([
            ['code' => 'standard', 'name' => 'Standard Delivery', 'note' => 'Tracked', 'min_days' => 10, 'max_days' => 15, 'is_active' => 1, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'expedited', 'name' => 'Expedited Delivery', 'note' => 'Tracked', 'min_days' => 4, 'max_days' => 7, 'is_active' => 1, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $std = DB::table('shipping_methods')->where('code', 'standard')->value('id');

        if ($s = DB::table('shipping_settings')->first()) {
            DB::table('shipping_settings')->where('id', $s->id)->update([
                // old "order_value" has no equivalent in the new classes: set rates after migrating
                'default_class' => $s->shipping_type === 'pcs' ? 'pcs' : 'weight',
                'dim_min_weight' => $s->min_weight,
            ]);

            foreach (['weight', 'pcs'] as $class) {
                foreach (['local', 'state', 'inter'] as $zone) {
                    DB::table('shipping_zone_rates')->insert([
                        'shipping_class' => $class,
                        'shipping_method_id' => $std,
                        'zone' => $zone,
                        'base_charge' => $s->{"{$class}_{$zone}_charge"} ?? 0,
                        'extra_charge' => $s->{"{$class}_{$zone}_extra"} ?? 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if (Schema::hasColumn('countries', 'shipping_charge')) {
            foreach (DB::table('countries')->whereNotNull('shipping_charge')->get() as $c) {
                DB::table('country_shipping_rates')->insert([
                    'country_id' => $c->id,
                    'shipping_method_id' => $std,
                    'charge' => $c->shipping_charge,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn(Blueprint $t) => $t->dropColumn(['shipping_method', 'shipping_method_name', 'shipping_min_days', 'shipping_max_days']));
        Schema::table('carts', fn(Blueprint $t) => $t->dropColumn('shipping_method'));
        Schema::table('shipping_settings', fn(Blueprint $t) => $t->dropColumn(['default_class', 'dim_divisor', 'dim_min_weight', 'dim_step']));
        Schema::dropIfExists('country_shipping_rates');
        Schema::dropIfExists('shipping_zone_rates');
        Schema::dropIfExists('shipping_methods');
    }
};