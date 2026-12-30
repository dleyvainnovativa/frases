<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('philosophical_perspectives', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('ai_instructions');
            $table->json('objectives');
            $table->json('recommended_sources');
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('prompt_version')->default(1);
            $table->timestamps();
            $table->index(['enabled', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('philosophical_perspectives');
    }
};
