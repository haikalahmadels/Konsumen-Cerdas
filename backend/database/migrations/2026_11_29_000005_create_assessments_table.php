<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('platform_id')->constrained();
            $table->foreignId('product_category_id')->constrained();
            $table->string('store_name', 150)->nullable();
            $table->decimal('total_score', 5, 2);
            $table->enum('risk_level', ['rendah', 'sedang', 'tinggi']);
            $table->boolean('is_overridden')->default(false);
            $table->boolean('is_seed')->default(false);
            $table->timestamps();

            $table->index('risk_level');
            $table->index('created_at');
        });

        // Snapshots keep old results stable when admins change weights or option values (ERD §6).
        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('risk_indicator_id')->constrained();
            $table->foreignId('indicator_option_id')->constrained();
            $table->decimal('weight_snapshot', 5, 4);
            $table->unsignedTinyInteger('risk_value_snapshot');
            $table->decimal('weighted_score', 5, 2);
            $table->timestamps();

            $table->unique(['assessment_id', 'risk_indicator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_answers');
        Schema::dropIfExists('assessments');
    }
};
