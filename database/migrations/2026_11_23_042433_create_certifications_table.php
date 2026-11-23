<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('certifications', function (Blueprint $t) {
            $t->id();
            $t->string('title', 255);
            $t->string('image')->nullable();   // the pages show a placeholder until one is uploaded
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('status')->default(true);
            $t->timestamps();
        });

        // certificates now live here (shared by the About and Certifications pages):
        // carry over whatever was added as About items, then drop those rows
        if (Schema::hasTable('about_items')) {
            $old = DB::table('about_items')->where('section', 'certificates')->orderBy('sort_order')->get();

            foreach ($old as $row) {
                DB::table('certifications')->insert([
                    'title' => $row->title,
                    'image' => $row->image,
                    'sort_order' => $row->sort_order,
                    'status' => $row->status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('about_items')->where('section', 'certificates')->delete();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('certifications');
    }
};