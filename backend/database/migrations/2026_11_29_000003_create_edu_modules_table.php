<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Columns per ERD §4.4. Created here only because risk_indicators references it; F2 owns content and endpoints.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edu_modules', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug', 160)->unique();
            $table->enum('category', ['hak_konsumen', 'toko_berisiko', 'ulasan_palsu', 'cara_komplain']);
            $table->string('summary', 255);
            $table->longText('content');
            $table->unsignedTinyInteger('reading_minutes')->default(5);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edu_modules');
    }
};
