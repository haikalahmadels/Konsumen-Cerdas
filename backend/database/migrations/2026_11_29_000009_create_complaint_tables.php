<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ERD §4.7 (F6). Letters that are not saved as drafts never reach the database.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('target', ['penjual', 'platform', 'lembaga']);
            $table->text('body');
            $table->text('legal_basis')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('complaint_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('complaint_template_id')->constrained();
            $table->string('title', 150);
            $table->json('form_data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_drafts');
        Schema::dropIfExists('complaint_templates');
    }
};
