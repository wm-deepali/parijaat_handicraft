<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('about_sections', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40)->unique();
            $t->string('eyebrow', 150)->nullable();
            $t->string('title', 255)->nullable();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->string('button_text', 100)->nullable();
            $t->string('button_link', 255)->nullable();
            $t->string('extra_title', 150)->nullable();
            $t->text('extra_text')->nullable();
            $t->boolean('status')->default(true);
            $t->timestamps();
        });

        Schema::create('about_items', function (Blueprint $t) {
            $t->id();
            $t->string('section', 40)->index();
            $t->string('icon', 100)->nullable();
            $t->string('image')->nullable();
            $t->string('eyebrow', 100)->nullable();
            $t->string('title', 255);
            $t->text('text')->nullable();
            $t->string('number', 20)->nullable();
            $t->string('suffix', 10)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('status')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('about_items');
        Schema::dropIfExists('about_sections');
    }
};