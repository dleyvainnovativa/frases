<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_section_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('revision');
            $table->string('title');
            $table->json('content');
            $table->string('reason', 30);
            $table->timestamp('created_at');
            $table->index(['document_section_id', 'created_at']);
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('number');
            $table->json('snapshot');
            $table->string('reason', 30);
            $table->timestamp('created_at');
            $table->unique(['document_id', 'number']);
        });

        Schema::create('document_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk', 30);
            $table->string('path');
            $table->string('mime_type', 50);
            $table->unsignedInteger('size');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_assets');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('document_section_versions');
    }
};
