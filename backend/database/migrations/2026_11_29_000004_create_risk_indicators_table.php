<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('code', 5)->unique();
            $table->string('question', 255);
            $table->text('description')->nullable();
            $table->decimal('weight', 5, 4); // active weights must sum to 1 (RiskScoringService)
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('edu_module_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('indicator_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_indicator_id')->constrained()->cascadeOnDelete();
            $table->string('label', 255);
            $table->unsignedTinyInteger('risk_value'); // 0–100, checked in the admin request
            $table->text('explanation')->nullable();
            $table->string('red_flag_key', 30)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicator_options');
        Schema::dropIfExists('risk_indicators');
    }
};
