<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->nullable()->index();
            $table->text('description')->nullable();
            $table->string('analysis_mode', 20)->default('individual');
            $table->string('status', 20)->default('draft');
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'status', 'updated_at']);
        });

        Schema::create('document_phrases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->text('text');
            $table->string('author')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();
            $table->index(['document_id', 'position']);
        });

        Schema::create('document_perspective', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('philosophical_perspective_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['document_id', 'philosophical_perspective_id'], 'document_perspective_unique');
        });

        Schema::create('document_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('philosophical_perspective_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 40)->default('custom');
            $table->string('title');
            $table->unsignedInteger('position')->default(0);
            $table->json('content');
            $table->string('status', 20)->default('ready');
            $table->json('settings')->nullable();
            // Rises on every save. Autosave and AI results compare it before writing.
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['document_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sections');
        Schema::dropIfExists('document_perspective');
        Schema::dropIfExists('document_phrases');
        Schema::dropIfExists('documents');
    }
};
