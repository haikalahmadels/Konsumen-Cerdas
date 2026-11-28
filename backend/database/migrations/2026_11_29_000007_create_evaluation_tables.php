<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD §4.5 (+ test_attempts.question_order, F3 plan decision).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->enum('competency', ['toko_berisiko', 'ulasan_palsu', 'hak_konsumen', 'langkah_komplain']);
            $table->text('case_content')->nullable();
            $table->text('question_text');
            $table->text('explanation')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->char('label', 1); // display only; order is shuffled per attempt
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
        });

        Schema::create('test_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['pre', 'post']);
            // Served order [{question_id, option_ids}], so a resumed attempt keeps it and submissions match it.
            $table->json('question_order');
            $table->decimal('score', 5, 2)->nullable();
            $table->decimal('n_gain', 6, 4)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'type']);
        });

        Schema::create('test_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->foreignId('question_option_id')->constrained();
            $table->boolean('is_correct');
            $table->timestamps();

            $table->unique(['test_attempt_id', 'question_id']);
        });

        Schema::create('sus_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            foreach (range(1, 10) as $i) {
                $table->unsignedTinyInteger("q{$i}");
            }
            $table->decimal('sus_score', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sus_responses');
        Schema::dropIfExists('test_answers');
        Schema::dropIfExists('test_attempts');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
    }
};
