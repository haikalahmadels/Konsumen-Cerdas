<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD §7 (F5). Creating review_attempts also switches on the F3 simulation requirement for the post-test.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_cases', function (Blueprint $table) {
            $table->id();
            $table->string('reviewer_name', 50);
            $table->string('product_name', 100);
            $table->unsignedTinyInteger('rating');
            $table->text('review_text');
            $table->string('posted_label', 30)->nullable();
            $table->boolean('is_fake');
            $table->json('red_flags')->nullable();
            $table->text('explanation');
            $table->foreignId('edu_module_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('review_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('total_items')->default(10);
            $table->unsignedTinyInteger('correct_count')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('review_attempt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_case_id')->constrained();
            $table->unsignedTinyInteger('position');
            $table->boolean('answer_is_fake')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
            $table->unique(['review_attempt_id', 'review_case_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_attempt_items');
        Schema::dropIfExists('review_attempts');
        Schema::dropIfExists('review_cases');
    }
};
